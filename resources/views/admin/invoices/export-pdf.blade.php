<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice Listing Report</title>
    <style>
        @page { size: A4 landscape; margin: 12px 16px 24px }
        * { box-sizing: border-box }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #182236; font-size: 9px }
        .header { background: #201b59; color: #fff; padding: 7px 14px; border-radius: 5px }
        .header-table, .info-table { width: 100%; border-collapse: collapse }
        .brand-cell { white-space: nowrap }
        .brand-block { display: inline-block; vertical-align: middle }
        .report-title { font-size: 16px; font-weight: bold; text-align: right }
        .report-subtitle { color: #c9c5ff; text-align: right; margin-top: 2px; font-size: 8px }
        .section-title { margin: 7px 0 4px; padding: 4px 7px; color: #fff; background: #312e81; font-size: 10px; font-weight: bold; border-radius: 3px }
        .info-table td { padding: 4px 6px; border: 1px solid #e5e7eb; vertical-align: top }
        .label { display: block; color: #7b8494; font-size: 7.5px; text-transform: uppercase; margin-bottom: 1px }
        .value { font-weight: bold; color: #172033 }
        .items { width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 10px }
        .items th { background: #ede9fe; color: #312e81; padding: 5px 3px; font-size: 8px; text-transform: uppercase; border: 1px solid #ddd6fe }
        .items td { padding: 5px 3px; border: 1px solid #e5e7eb; vertical-align: middle; word-wrap: break-word }
        .items tr:nth-child(even) td { background: #fafafa }
        .center { text-align: center }
        .num { text-align: right; white-space: nowrap }
        .footer { position: fixed; bottom: -17px; left: 0; right: 0; color: #7b8494; font-size: 8px; border-top: 1px solid #e5e7eb; padding-top: 4px }
        .footer-right { float: right }
    </style>
</head>
<body>
    @php
        $statusColors = ['Paid' => '#059669', 'Overdue' => '#dc2626', 'Draft' => '#6b7280', 'Waiting For PO' => '#d97706', 'Active' => '#2563eb'];
        $totalSum = $rows->sum('Total');
        $dueSum = $rows->sum('Amount Due');
        $logo = $companyProfile['logo_file'] ?? public_path('logo.png');
    @endphp

    <div class="header">
        <table class="header-table">
            <tr>
                <td class="brand-cell">
                    <div style="display: inline-block; width: 56px; height: 56px; background-color: #ffffff; border-radius: 50%; text-align: center; vertical-align: middle; margin-right: 12px;">
                        <img src="{{ $logo }}" alt="Logo" style="width: 45px; height: 45px; margin-top: 5.5px; object-fit: contain; vertical-align: middle;">
                    </div>
                    <div class="brand-block">
                        <div style="font-size: 18px; font-weight: bold; letter-spacing: 0.5px; color: #ffffff; line-height: 1.1;">{{ strtoupper($companyProfile['name'] ?? 'Elite Guard Inc.') }}</div>
                        <div style="font-size: 9.5px; color: #ffffff; margin-top: 3px; line-height: 1.35;">
                            @if(!empty($companyProfile['address'])){{ $companyProfile['address'] }}<br>@endif
                            @if(!empty($companyProfile['phone']))Phone: {{ $companyProfile['phone'] }}@endif
                            @if(!empty($companyProfile['phone']) && !empty($companyProfile['email'])) &bull; @endif
                            @if(!empty($companyProfile['email']))Email: {{ $companyProfile['email'] }}@endif
                        </div>
                    </div>
                </td>
                <td>
                    <div class="report-title">INVOICE LISTING REPORT</div>
                    <div class="report-subtitle">Generated {{ $generatedAt }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="section-title">Report Scope &amp; Summary</div>
    <table class="info-table">
        <tr>
            <td style="width: 20%;"><span class="label">Total Records</span><span class="value">{{ $rows->count() }}</span></td>
            <td style="width: 20%;"><span class="label">Total Amount</span><span class="value">$ {{ number_format($totalSum, 2) }}</span></td>
            <td style="width: 20%;"><span class="label">Total Amount Due</span><span class="value">$ {{ number_format($dueSum, 2) }}</span></td>
            <td style="width: 40%;"><span class="label">Filters Applied</span><span class="value">
                @if(count($filters))
                    @foreach($filters as $label => $val){{ $label }}: {{ $val }}@if(!$loop->last) &nbsp;|&nbsp; @endif @endforeach
                @else
                    None (all invoices)
                @endif
            </span></td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 3%">#</th>
                <th style="width: 9%">Date</th>
                <th style="width: 10%">Invoice</th>
                <th style="width: 15%">Customer</th>
                <th style="width: 13%">Site</th>
                <th style="width: 9%">PO/SO No.</th>
                <th style="width: 9%" class="num">Total</th>
                <th style="width: 9%" class="num">Amount Due</th>
                <th style="width: 9%">Due Date</th>
                <th style="width: 8%" class="center">Status</th>
                <th style="width: 10%">Last Email</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $i => $r)
            <tr>
                <td class="center">{{ $i + 1 }}</td>
                <td class="center">{{ $r['Date'] }}</td>
                <td style="font-weight: bold; color: #201b59;">{{ $r['Invoice'] }}</td>
                <td>{{ $r['Customer'] }}</td>
                <td>{{ $r['Site'] ?: '-' }}</td>
                <td>{{ $r['PO/SO Number'] ?: '-' }}</td>
                <td class="num">$ {{ number_format($r['Total'], 2) }}</td>
                <td class="num" style="font-weight: bold; color: #dc2626;">$ {{ number_format($r['Amount Due'], 2) }}</td>
                <td class="center">{{ $r['Due Date'] }}</td>
                <td class="center"><span style="color: #fff; background: {{ $statusColors[$r['Status']] ?? '#2563eb' }}; padding: 2px 5px; border-radius: 4px; font-weight: bold; font-size: 7.5px;">{{ $r['Status'] }}</span></td>
                <td style="font-size: 7.5px;">{{ $r['Last Email'] }}</td>
            </tr>
            @empty
            <tr><td colspan="11" class="center" style="padding: 12px;">No invoices found.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Confidential report - {{ $companyProfile['name'] ?? 'Elite Guard Inc.' }}<span class="footer-right">Generated on {{ now()->format('Y-m-d') }}</span></div>
    <script type="text/php">if(isset($pdf)){$pdf->page_text(735,570,"Page {PAGE_NUM} of {PAGE_COUNT}",null,7,array(.45,.49,.58));}</script>
</body>
</html>
