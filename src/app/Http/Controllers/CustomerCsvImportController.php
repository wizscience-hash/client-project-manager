<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerCsvImportController extends Controller
{
    public function create(): View
    {
        return view('customers.import');
    }

    /**
     * 1. 事前チェック（ドライラン：DB更新なしでサニタイズ結果と警告・エラーを確認）
     */
    public function check(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $result = $this->parseAndValidateCsv($request->file('csv_file'));

        Log::info('Customer CSV dry-run check executed', [
            'user_id'       => Auth::id(),
            'valid_count'   => count($result['records']),
            'warning_count' => count($result['warnings']),
            'error_count'   => count($result['errors']),
        ]);

        // // サニタイズ済みデータをセッションに一時保持（ダウンロード確認用）
        // session(['sanitized_csv_preview' => $result['records']]);

        // return back()->with([
        //     'check_done'      => true,
        //     'preview_records' => $result['records'],
        //     'import_warnings' => $result['warnings'],
        //     'import_errors'   => $result['errors'],
        // ]);

        // エラーが0件で正常データが1件以上ある場合のみ、そのまま本登録できるようセッションに保持
        if (empty($result['errors']) && !empty($result['records'])) {
            session([
                'sanitized_csv_preview'  => $result['records'],
                'checked_csv_filename'   => $request->file('csv_file')->getClientOriginalName(),
                'checked_csv_warnings'   => $result['warnings'],
            ]);
        } else {
            session()->forget(['sanitized_csv_preview', 'checked_csv_filename', 'checked_csv_warnings']);
        }

        return back()->with([
            'check_done'      => true,
            'preview_records' => $result['records'],
            'import_warnings' => $result['warnings'],
            'import_errors'   => $result['errors'],
        ]);
    }

    /**
     * 1-2. 事前チェック済み（エラー0件）のデータをファイル再選択なしでそのまま本登録
     */
    public function storeChecked(): RedirectResponse
    {
        $records = session('sanitized_csv_preview');
        $filename = session('checked_csv_filename', 'checked.csv');
        $warnings = session('checked_csv_warnings', []);

        if (empty($records)) {
            return redirect()->route('customers.import.create')
                ->withErrors(['csv_file' => 'チェック済みデータの有効期限が切れたか、エラーが含まれています。再度ファイルを選択してください。']);
        }

        $createdCount = 0;
        $updatedCount = 0;

        DB::transaction(function () use ($records, &$createdCount, &$updatedCount) {
            foreach ($records as $record) {
                $id = $record['id'];
                unset($record['id']);

                if ($id) {
                    Customer::where('id', $id)->update($record);
                    $updatedCount++;
                } else {
                    Customer::create($record);
                    $createdCount++;
                }
            }
        });

        session()->forget(['sanitized_csv_preview', 'checked_csv_filename', 'checked_csv_warnings']);

        Log::info('Customer CSV direct import from checked session succeeded', [
            'user_id'       => Auth::id(),
            'filename'      => $filename,
            'created_count' => $createdCount,
            'updated_count' => $updatedCount,
            'warnings'      => $warnings,
        ]);

        $message = "「{$filename}」のインポートが完了しました（新規登録: {$createdCount}件 / 更新: {$updatedCount}件）。";
        if (!empty($warnings)) {
            $message .= ' ※自動補正が ' . count($warnings) . '件 適用されました。';
        }

        return redirect()->route('customers.index')->with('status', $message);
    }


    /**
     * 2. サニタイズ済みCSVのダウンロード（事前チェック後の目視・Excel修正用）
     */
    public function downloadSanitized(): StreamedResponse|RedirectResponse
    {
        $records = session('sanitized_csv_preview');
        if (empty($records)) {
            return redirect()->route('customers.import.create')
                ->withErrors(['csv_file' => '先に「事前チェックを実行」を行ってください。']);
        }

        $usersEmailById = User::pluck('email', 'id')->toArray();
        $filename = 'customers_sanitized_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($records, $usersEmailById) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID(新規は空欄)', '会社名(必須)', '先方部署', '先方担当者', '敬称(御中/様)',
                '郵便番号', '住所1', '住所2', '電話番号', 'メールアドレス', '自社主担当者メール', '社内共有メモ'
            ]);

            foreach ($records as $r) {
                fputcsv($handle, [
                    $r['id'] ?? '',
                    $r['company_name'] ?? '',
                    $r['department'] ?? '',
                    $r['contact_name'] ?? '',
                    $r['honorific'] ?? '御中',
                    $r['postal_code'] ?? '',
                    $r['address1'] ?? '',
                    $r['address2'] ?? '',
                    $r['phone'] ?? '',
                    $r['email'] ?? '',
                    $r['user_id'] ? ($usersEmailById[$r['user_id']] ?? '') : '',
                    $r['notes'] ?? '',
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * 3. 本登録（再サニタイズ＆再バリデーション後にDB一括反映＋監査ログ記録）
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        // ダウンロード後にユーザーが手修正している可能性を考慮し、再度全行チェックを実施
        $result = $this->parseAndValidateCsv($request->file('csv_file'));

        if (!empty($result['errors'])) {
            Log::warning('Customer CSV import failed due to validation errors', [
                'user_id' => Auth::id(),
                'errors'  => $result['errors'],
            ]);

            return back()->with([
                'import_warnings' => $result['warnings'],
                'import_errors'   => $result['errors'],
            ]);
        }

        $createdCount = 0;
        $updatedCount = 0;

        DB::transaction(function () use ($result, &$createdCount, &$updatedCount) {
            foreach ($result['records'] as $record) {
                $id = $record['id'];
                unset($record['id']);

                if ($id) {
                    Customer::where('id', $id)->update($record);
                    $updatedCount++;
                } else {
                    Customer::create($record);
                    $createdCount++;
                }
            }
        });

        session()->forget('sanitized_csv_preview');

        Log::info('Customer CSV import succeeded', [
            'user_id'       => Auth::id(),
            'created_count' => $createdCount,
            'updated_count' => $updatedCount,
            'warnings'      => $result['warnings'],
        ]);

        $message = "CSVインポートが完了しました（新規登録: {$createdCount}件 / 更新: {$updatedCount}件）。";
        if (!empty($result['warnings'])) {
            $message .= ' ※自動補正が ' . count($result['warnings']) . '件 適用されました。';
        }

        return redirect()->route('customers.index')->with('status', $message);
    }

    public function template(): StreamedResponse
    {
        $filename = 'customers_import_template.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID(新規は空欄)', '会社名(必須)', '先方部署', '先方担当者', '敬称(御中/様)',
                '郵便番号', '住所1', '住所2', '電話番号', 'メールアドレス', '自社主担当者メール', '社内共有メモ'
            ]);

            fputcsv($handle, [
                '', '株式会社サンプル取引先', '営業部', '田中 健一', '様',
                '830-0001', '福岡県久留米市中央町1-1', 'サンプルビル 3F', '0942-00-1234',
                'tanaka@example.com', 'admin@example.com', '月末締め翌月末払い'
            ]);

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
    /**
     * CSV解析・サニタイズ（差分警告記録）・バリデーション共通処理
     */
    private function parseAndValidateCsv(UploadedFile $file): array
    {
        $rawContent = file_get_contents($file->getRealPath());
        $rawContent = preg_replace('/^\xEF\xBB\xBF/', '', $rawContent);
        $encoding = mb_detect_encoding($rawContent, ['UTF-8', 'SJIS-win', 'CP932', 'EUC-JP'], true);
        if ($encoding && $encoding !== 'UTF-8') {
            $rawContent = mb_convert_encoding($rawContent, 'UTF-8', $encoding);
        }

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $rawContent);
        rewind($stream);

        $rows = [];
        $lineNumber = 0;
        while (($row = fgetcsv($stream)) !== false) {
            $lineNumber++;
            if ($lineNumber === 1) {
                continue;
            }
            if (count(array_filter($row, fn($v) => trim((string)$v) !== '')) === 0) {
                continue;
            }
            $rows[$lineNumber] = $row;
        }
        fclose($stream);

        if (empty($rows)) {
            return [
                'records'  => [],
                'warnings' => [],
                'errors'   => ['取り込み対象のデータ行が見つかりませんでした。'],
            ];
        }

        $usersByEmail = User::pluck('id', 'email')->toArray();
        $emailRule = app()->environment('local') ? 'email:rfc' : 'email:rfc,dns';
        $errors = [];
        $warnings = [];
        $records = [];

        foreach ($rows as $line => $cols) {
            $id          = isset($cols[0]) && trim($cols[0]) !== '' ? trim($cols[0]) : null;
            $companyName = isset($cols[1]) ? trim($cols[1]) : null;
            $department  = isset($cols[2]) && trim($cols[2]) !== '' ? trim($cols[2]) : null;
            $contactName = isset($cols[3]) && trim($cols[3]) !== '' ? trim($cols[3]) : null;

            $rawHonorific = isset($cols[4]) ? trim($cols[4]) : '';
            $honorific = $rawHonorific !== '' ? $rawHonorific : '御中';
            if ($rawHonorific === '') {
                $warnings[] = "{$line}行目 [敬称]: 空欄のため「御中」を自動設定しました。";
            }

            // 郵便番号サニタイズ＆変更検知
            $rawPostal = isset($cols[5]) ? trim($cols[5]) : '';
            $postalCode = $rawPostal !== ''
                ? preg_replace('/[^0-9]/', '', mb_convert_kana($rawPostal, 'n'))
                : null;
            if ($rawPostal !== '' && $rawPostal !== $postalCode) {
                $warnings[] = "{$line}行目 [郵便番号]: 「{$rawPostal}」→「{$postalCode}」に自動正規化しました。";
            }

            $address1 = isset($cols[6]) && trim($cols[6]) !== '' ? trim($cols[6]) : null;
            $address2 = isset($cols[7]) && trim($cols[7]) !== '' ? trim($cols[7]) : null;

            // 電話番号サニタイズ＆変更検知
            $rawPhone = isset($cols[8]) ? trim($cols[8]) : '';
            $phone = $rawPhone !== ''
                ? str_replace(['ー', '－', '―', '‐'], '-', trim(mb_convert_kana($rawPhone, 'as')))
                : null;
            if ($rawPhone !== '' && $rawPhone !== $phone) {
                $warnings[] = "{$line}行目 [電話番号]: 「{$rawPhone}」→「{$phone}」に半角正規化しました。";
            }

            // メールサニタイズ＆変更検知
            $rawEmail = isset($cols[9]) ? trim($cols[9]) : '';
            $email = $rawEmail !== ''
                ? strtolower(trim(mb_convert_kana($rawEmail, 'as')))
                : null;
            if ($rawEmail !== '' && $rawEmail !== $email) {
                $warnings[] = "{$line}行目 [メール]: 「{$rawEmail}」→「{$email}」に小文字・半角正規化しました。";
            }

            // 主担当者メール解決＆未一致警告
            $rawUserEmail = isset($cols[10]) ? strtolower(trim(mb_convert_kana($cols[10], 'as'))) : '';
            if ($rawUserEmail !== '') {
                if (isset($usersByEmail[$rawUserEmail])) {
                    $userId = $usersByEmail[$rawUserEmail];
                } else {
                    $userId = Auth::id();
                    $warnings[] = "{$line}行目 [主担当者]: 「{$rawUserEmail}」に一致する担当者がいないため、ログイン中の担当者を仮割り当てしました。";
                }
            } else {
                $userId = Auth::id();
            }

            $notes = isset($cols[11]) && trim($cols[11]) !== '' ? trim($cols[11]) : null;

            $data = [
                'id'           => $id,
                'user_id'      => $userId,
                'company_name' => $companyName,
                'department'   => $department,
                'contact_name' => $contactName,
                'honorific'    => $honorific,
                'postal_code'  => $postalCode ?: null,
                'address1'     => $address1,
                'address2'     => $address2,
                'phone'        => $phone ?: null,
                'email'        => $email ?: null,
                'notes'        => $notes,
            ];

            $validator = Validator::make($data, [
                'id'           => ['nullable', 'integer', 'exists:customers,id'],
                'user_id'      => ['nullable', 'exists:users,id'],
                'company_name' => ['required', 'string', 'max:255'],
                'department'   => ['nullable', 'string', 'max:100'],
                'contact_name' => ['nullable', 'string', 'max:100'],
                'honorific'    => ['required', 'in:御中,様'],
                'postal_code'  => ['nullable', 'digits:7'],
                'address1'     => ['nullable', 'string', 'max:255'],
                'address2'     => ['nullable', 'string', 'max:255'],
                'phone'        => ['nullable', 'string', 'max:20', 'regex:/^[0-9\-]+$/'],
                'email'        => ['nullable', 'string', 'max:255', $emailRule],
                'notes'        => ['nullable', 'string', 'max:2000'],
            ], [], [
                'id'           => 'ID',
                'company_name' => '会社名',
                'honorific'    => '敬称',
                'postal_code'  => '郵便番号',
                'phone'        => '電話番号',
                'email'        => 'メールアドレス',
            ]);

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $msg) {
                    $errors[] = "{$line}行目：{$msg}";
                }
            } else {
                array_push($records, $data);
            }
        }

        return [
            'records'  => $records,
            'warnings' => $warnings,
            'errors'   => $errors,
        ];
    }
}
