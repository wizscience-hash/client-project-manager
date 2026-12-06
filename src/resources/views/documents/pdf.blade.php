<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>{{ $document->isEstimate() ? '御見積書' : '御請求書' }} - {{ $document->document_number }}</title>
    <style>
        @font-face {
            font-family: 'YuMincho';
            font-style: normal;
            font-weight: normal;
            src: url("{{ storage_path('fonts/yumin.ttf') }}") format('truetype');
        }
        @font-face {
            font-family: 'YuMincho';
            font-style: normal;
            font-weight: bold;
            src: url("{{ storage_path('fonts/yumindb.ttf') }}") format('truetype');
        }
        @page { margin: 14mm 15mm; }
        body {
            font-family: 'YuMincho', serif;
            font-size: 9.5pt;
            color: #222;
            line-height: 1.45;
        }
        .doc-title {
            text-align: center;
            font-size: 20pt;
            font-weight: bold;
            letter-spacing: 0.4em;
            border-bottom: 2px solid #333;
            padding-bottom: 6px;
            margin-bottom: 18px;
        }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .header-table td { vertical-align: top; }
        .client-box { width: 54%; padding-right: 12px; }
        .client-name { font-size: 13pt; font-weight: bold; border-bottom: 1px solid #444; padding-bottom: 4px; margin-bottom: 6px; }
        .company-box { width: 46%; text-align: right; font-size: 8.8pt; position: relative; }
        .company-name { font-size: 11pt; font-weight: bold; margin-bottom: 3px; }
        .logo-img { max-height: 55px; margin-top: 4px; }
        .summary-box {
            width: 55%;
            border-bottom: 2px solid #222;
            padding: 6px 4px;
            margin: 12px 0 18px 0;
        }
        .summary-label { font-size: 10.5pt; font-weight: bold; }
        .summary-amount { font-size: 15pt; font-weight: bold; float: right; }
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .items-table th {
            background-color: #f0f2f5;
            border: 1px solid #888;
            padding: 6px 8px;
            font-size: 8.8pt;
            font-weight: bold;
        }
        .items-table td {
            border: 1px solid #888;
            padding: 6px 8px;
            font-size: 9pt;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .totals-table { width: 42%; border-collapse: collapse; float: right; margin-bottom: 18px; }
        .totals-table th, .totals-table td { border: 1px solid #888; padding: 5px 8px; font-size: 9pt; }
        .totals-table th { background-color: #f0f2f5; text-align: left; width: 45%; }
        .totals-table td { text-align: right; font-weight: bold; }
        .clear { clear: both; }
        .notes-box {
            border: 1px solid #888;
            padding: 8px 10px;
            margin-top: 10px;
            font-size: 8.8pt;
            min-height: 55px;
        }
        .notes-title { font-weight: bold; margin-bottom: 4px; border-bottom: 1px dashed #ccc; padding-bottom: 2px; }
    </style>
</head>
<body>

    <div class="doc-title">
        {{ $document->isEstimate() ? '御 見 積 書' : '御 請 求 書' }}
    </div>

    <table class="header-table">
        <tr>
            {{-- 左側：宛先顧客情報 --}}
            <td class="client-box">
                @if ($document->customer?->formatted_postal_code)
                    <div>〒{{ $document->customer->formatted_postal_code }}</div>
                @endif
                @if ($document->customer?->address1)
                    <div>{{ $document->customer->address1 }}</div>
                @endif
                @if ($document->customer?->address2)
                    <div>{{ $document->customer->address2 }}</div>
                @endif

                <div class="client-name" style="margin-top: 6px;">
                    {{ $document->customer?->company_name ?? '（削除済み顧客）' }}
                    @if (!$document->customer?->contact_name)
                        {{ $document->customer?->honorific ?? '御中' }}
                    @endif
                </div>

                @if ($document->customer?->department || $document->customer?->contact_name)
                    <div style="font-size: 10.5pt; margin-bottom: 8px;">
                        {{ $document->customer->department ? $document->customer->department . ' ' : '' }}
                        {{ $document->customer->contact_name ? $document->customer->contact_name . ' ' . $document->customer->honorific : '' }}
                    </div>
                @endif

                <div style="margin-top: 10px;">
                    下記の通り{{ $document->isEstimate() ? '御見積り申し上げます。' : '御請求申し上げます。' }}
                </div>
                <div style="margin-top: 6px;">
                    <strong>件名：</strong>{{ $document->title }}
                </div>
                @if ($document->due_date)
                    <div>
                        <strong>{{ $document->isEstimate() ? '有効期限：' : 'お支払期限：' }}</strong>{{ $document->due_date->format('Y年m月d日') }}
                    </div>
                @endif
            </td>

            {{-- 右側：帳票番号・発行日・自社情報 --}}
            <td class="company-box">
                <div>帳票番号：{{ $document->document_number }}</div>
                <div style="margin-bottom: 10px;">発行日：{{ $document->issue_date->format('Y年m月d日') }}</div>

                @if ($company)
                    <div class="company-name">{{ $company->company_name }}</div>
                    @if ($company->formatted_postal_code)
                        <div>〒{{ $company->formatted_postal_code }}</div>
                    @endif
                    @if ($company->address1)
                        <div>{{ $company->address1 }}</div>
                    @endif
                    @if ($company->address2)
                        <div>{{ $company->address2 }}</div>
                    @endif
                    @if ($company->phone)
                        <div>TEL：{{ $company->phone }}</div>
                    @endif
                    @if ($company->email)
                        <div>Email：{{ $company->email }}</div>
                    @endif
                    @if ($company->invoice_number)
                        <div>登録番号：{{ $company->invoice_number }}</div>
                    @endif
                    @if ($document->user)
                        <div>担当：{{ $document->user->name }}</div>
                    @endif
                    @if ($company->logo_path && file_exists(public_path($company->logo_path)))
                        <div>
                            <img src="{{ public_path($company->logo_path) }}" alt="社判" class="logo-img">
                        </div>
                    @endif
                @endif
            </td>
        </tr>
    </table>
    {{-- 税込合計金額バー --}}
    <div class="summary-box">
        <span class="summary-label">{{ $document->isEstimate() ? '御見積金額（税込）' : '御請求金額（税込）' }}</span>
        <span class="summary-amount">¥{{ number_format($document->total_amount) }}-</span>
        <div class="clear"></div>
    </div>

    {{-- 明細テーブル --}}
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 6%;">No</th>
                <th style="width: 44%;">品目・作業内容</th>
                <th style="width: 10%;">数量</th>
                <th style="width: 8%;">単位</th>
                <th style="width: 14%;">単価</th>
                <th style="width: 6%;">税率</th>
                <th style="width: 12%;">金額（税抜）</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($document->items as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $item->item_name }}</td>
                    <td class="text-right">{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }}</td>
                    <td class="text-center">{{ $item->unit ?? '' }}</td>
                    <td class="text-right">¥{{ number_format($item->unit_price) }}</td>
                    <td class="text-center">{{ $item->tax_rate }}%</td>
                    <td class="text-right">¥{{ number_format($item->amount) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- 小計・消費税・合計テーブル --}}
    <table class="totals-table">
        <tr>
            <th>小計（税抜）</th>
            <td>¥{{ number_format($document->subtotal) }}</td>
        </tr>
        <tr>
            <th>消費税合計</th>
            <td>¥{{ number_format($document->tax_amount) }}</td>
        </tr>
        <tr>
            <th style="font-size: 10pt;">合計（税込）</th>
            <td style="font-size: 10.5pt;">¥{{ number_format($document->total_amount) }}</td>
        </tr>
    </table>
    <div class="clear"></div>

    {{-- 請求書の場合の振込先口座欄 --}}
    @if ($document->isInvoice() && $company?->bank_info)
        <div class="notes-box" style="margin-bottom: 10px;">
            <div class="notes-title">お振込先口座</div>
            <div>{!! nl2br(e($company->bank_info)) !!}</div>
        </div>
    @endif

    {{-- 備考欄 --}}
    <div class="notes-box">
        <div class="notes-title">備考</div>
        <div>{!! $document->notes ? nl2br(e($document->notes)) : '特記事項なし' !!}</div>
    </div>

</body>
</html>
