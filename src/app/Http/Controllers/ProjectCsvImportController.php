<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Project;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectCsvImportController extends Controller
{
    public function create(): View
    {
        return view('projects.import');
    }

    /**
     * 1. 事前チェック（ドライラン）
     */
    public function check(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $result = $this->parseAndValidateCsv($request->file('csv_file'));

        Log::info('Project CSV dry-run check executed', [
            'user_id'       => Auth::id(),
            'valid_count'   => count($result['records']),
            'warning_count' => count($result['warnings']),
            'error_count'   => count($result['errors']),
        ]);

        if (empty($result['errors']) && !empty($result['records'])) {
            session([
                'project_csv_preview'  => $result['records'],
                'project_csv_filename' => $request->file('csv_file')->getClientOriginalName(),
                'project_csv_warnings' => $result['warnings'],
            ]);
        } else {
            session()->forget(['project_csv_preview', 'project_csv_filename', 'project_csv_warnings']);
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
        $records  = session('project_csv_preview');
        $filename = session('project_csv_filename', 'projects.csv');
        $warnings = session('project_csv_warnings', []);

        if (empty($records)) {
            return redirect()->route('projects.import.create')
                ->withErrors(['csv_file' => 'チェック済みデータの有効期限が切れたか、エラーが含まれています。再度ファイルを選択してください。']);
        }

        $createdCount = 0;
        $updatedCount = 0;

        DB::transaction(function () use ($records, &$createdCount, &$updatedCount) {
            foreach ($records as $record) {
                $id = $record['id'];
                unset($record['id'], $record['customer_name']);

                if ($id) {
                    Project::where('id', $id)->update($record);
                    $updatedCount++;
                } else {
                    Project::create($record);
                    $createdCount++;
                }
            }
        });

        session()->forget(['project_csv_preview', 'project_csv_filename', 'project_csv_warnings']);

        Log::info('Project CSV direct import succeeded', [
            'user_id'       => Auth::id(),
            'filename'      => $filename,
            'created_count' => $createdCount,
            'updated_count' => $updatedCount,
            'warnings'      => $warnings,
        ]);

        $message = "「{$filename}」の案件インポートが完了しました（新規登録: {$createdCount}件 / 更新: {$updatedCount}件）。";
        if (!empty($warnings)) {
            $message .= ' ※自動補正が ' . count($warnings) . '件 適用されました。';
        }

        return redirect()->route('projects.index')->with('status', $message);
    }

    /**
     * 2. サニタイズ済みCSVのダウンロード
     */
    public function downloadSanitized(): StreamedResponse|RedirectResponse
    {
        $records = session('project_csv_preview');
        if (empty($records)) {
            return redirect()->route('projects.import.create')
                ->withErrors(['csv_file' => '先に「事前チェックを実行」を行ってください。']);
        }

        $usersEmailById = User::pluck('email', 'id')->toArray();
        $statuses = ProjectController::STATUS_LABELS;
        $filename = 'projects_sanitized_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($records, $usersEmailById, $statuses) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID(新規は空欄)', '取引先会社名(必須)', '案件名(必須)', '進捗ステータス(商談中/進行中/完了/失注)',
                '開始予定日', '納期・完了予定日', '予定予算(円)', '案件担当者メール', '案件概要・要件メモ'
            ]);

            foreach ($records as $r) {
                fputcsv($handle, [
                    $r['id'] ?? '',
                    $r['customer_name'] ?? '',
                    $r['title'] ?? '',
                    $statuses[$r['status']] ?? $r['status'],
                    $r['start_date'] ?? '',
                    $r['due_date'] ?? '',
                    $r['budget'] ?? '',
                    $r['user_id'] ? ($usersEmailById[$r['user_id']] ?? '') : '',
                    $r['description'] ?? '',
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * 3. ファイルアップロードからの直接本登録（再サニタイズ＆再チェック付き）
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $result = $this->parseAndValidateCsv($request->file('csv_file'));

        if (!empty($result['errors'])) {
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
                unset($record['id'], $record['customer_name']);

                if ($id) {
                    Project::where('id', $id)->update($record);
                    $updatedCount++;
                } else {
                    Project::create($record);
                    $createdCount++;
                }
            }
        });

        session()->forget(['project_csv_preview', 'project_csv_filename', 'project_csv_warnings']);

        $message = "案件CSVインポートが完了しました（新規登録: {$createdCount}件 / 更新: {$updatedCount}件）。";
        if (!empty($result['warnings'])) {
            $message .= ' ※自動補正が ' . count($result['warnings']) . '件 適用されました。';
        }

        return redirect()->route('projects.index')->with('status', $message);
    }

    public function template(): StreamedResponse
    {
        $filename = 'projects_import_template.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID(新規は空欄)', '取引先会社名(必須)', '案件名(必須)', '進捗ステータス(商談中/進行中/完了/失注)',
                '開始予定日', '納期・完了予定日', '予定予算(円)', '案件担当者メール', '案件概要・要件メモ'
            ]);

            fputcsv($handle, [
                '', '株式会社クリーン商事', 'ECサイト構築プロジェクト', '商談中',
                '2027-01-10', '2027-03-31', '1500000', 'demo-admin@systemhousewise.jp', '決済機能および在庫管理連携を含む'
            ]);

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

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

        $customersByName = Customer::pluck('id', 'company_name')->toArray();
        $usersByEmail    = User::pluck('id', 'email')->toArray();
        $statusMap = [
            '商談中' => 'negotiating', 'negotiating' => 'negotiating',
            '進行中' => 'in_progress', 'in_progress' => 'in_progress',
            '完了'   => 'completed',   'completed'   => 'completed',
            '失注'   => 'lost',        'lost'        => 'lost',
        ];

        $errors = [];
        $warnings = [];
        $records = [];

        foreach ($rows as $line => $cols) {
            $id           = isset($cols[0]) && trim($cols[0]) !== '' ? trim($cols[0]) : null;
            $customerName = isset($cols[1]) ? trim($cols[1]) : '';
            $title        = isset($cols[2]) ? trim($cols[2]) : null;

            // 顧客名からcustomer_idを解決
            $customerId = $customerName !== '' ? ($customersByName[$customerName] ?? null) : null;
            if ($customerName !== '' && !$customerId) {
                $errors[] = "{$line}行目：取引先会社名「{$customerName}」が顧客マスタに見つかりません（先に顧客を登録してください）。";
                continue;
            }

            // ステータス解決＆自動補正
            $rawStatus = isset($cols[3]) ? trim($cols[3]) : '';
            if ($rawStatus === '') {
                $status = 'negotiating';
                $warnings[] = "{$line}行目 [ステータス]: 空欄のため「商談中」を自動設定しました。";
            } elseif (isset($statusMap[$rawStatus])) {
                $status = $statusMap[$rawStatus];
            } else {
                $status = $rawStatus; // バリデーションでエラー検出させる
            }

            // 日付サニタイズ（スラッシュ区切り等を YYYY-MM-DD へ統一）
            $startDate = $this->normalizeDate($cols[4] ?? '', $line, '開始予定日', $warnings);
            $dueDate   = $this->normalizeDate($cols[5] ?? '', $line, '納期', $warnings);

            // 予定予算サニタイズ（全角・カンマ・円記号除去）
            $rawBudget = isset($cols[6]) ? trim($cols[6]) : '';
            $budget = null;
            if ($rawBudget !== '') {
                $cleanedBudget = preg_replace('/[^0-9]/', '', mb_convert_kana($rawBudget, 'n'));
                $budget = $cleanedBudget !== '' ? (int) $cleanedBudget : null;
                if ($rawBudget !== (string)$budget) {
                    $warnings[] = "{$line}行目 [予定予算]: 「{$rawBudget}」→「{$budget}」に数値正規化しました。";
                }
            }

            // 担当者メール解決
            $rawUserEmail = isset($cols[7]) ? strtolower(trim(mb_convert_kana($cols[7], 'as'))) : '';
            if ($rawUserEmail !== '') {
                if (isset($usersByEmail[$rawUserEmail])) {
                    $userId = $usersByEmail[$rawUserEmail];
                } else {
                    $userId = Auth::id();
                    $warnings[] = "{$line}行目 [案件担当者]: 「{$rawUserEmail}」に一致する担当者がいないため、ログイン中の担当者を仮割り当てしました。";
                }
            } else {
                $userId = Auth::id();
            }

            $description = isset($cols[8]) && trim($cols[8]) !== '' ? trim($cols[8]) : null;

            $data = [
                'id'            => $id,
                'customer_id'   => $customerId,
                'customer_name' => $customerName,
                'user_id'       => $userId,
                'title'         => $title,
                'status'        => $status,
                'start_date'    => $startDate,
                'due_date'      => $dueDate,
                'budget'        => $budget,
                'description'   => $description,
            ];

            $validator = Validator::make($data, [
                'id'          => ['nullable', 'integer', 'exists:projects,id'],
                'customer_id' => ['required', 'exists:customers,id'],
                'user_id'     => ['nullable', 'exists:users,id'],
                'title'       => ['required', 'string', 'max:255'],
                'status'      => ['required', 'in:negotiating,in_progress,completed,lost'],
                'start_date'  => ['nullable', 'date_format:Y-m-d'],
                'due_date'    => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
                'budget'      => ['nullable', 'integer', 'min:0', 'max:2000000000'],
                'description' => ['nullable', 'string', 'max:3000'],
            ], [], [
                'id'          => 'ID',
                'customer_id' => '取引先顧客',
                'title'       => '案件名',
                'status'      => '進捗ステータス',
                'start_date'  => '開始予定日',
                'due_date'    => '納期・完了予定日',
                'budget'      => '予定予算',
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

    private function normalizeDate(string $raw, int $line, string $label, array &$warnings): ?string
    {
        $val = trim(mb_convert_kana($raw, 'as'));
        if ($val === '') {
            return null;
        }
        $normalized = str_replace('/', '-', $val);
        try {
            $parsed = Carbon::parse($normalized)->format('Y-m-d');
            if ($val !== $parsed) {
                $warnings[] = "{$line}行目 [{$label}]: 「{$val}」→「{$parsed}」に日付正規化しました。";
            }
            return $parsed;
        } catch (\Throwable $e) {
            return $val; // バリデーションで日付形式エラーにさせる
        }
    }
}
