<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Quotation #{{ $quotation->quotation_number }}</title>
    <style>
        @page {
            margin: 14px 18px 24px 18px;
        }
        body {
            font-family: 'Helvetica Neue', 'Helvetica', Helvetica, Arial, sans-serif;
            color: #334155;
            font-size: 10px;
            line-height: 1.35;
            margin: 0;
            padding: 0;
            background-color: #ffffff;
        }
        .card-header-sky {
            background-color: #e0f2fe;
            border: 1px solid #bae6fd;
            border-radius: 6px;
            padding: 10px 14px;
            margin-bottom: 8px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            padding: 0;
            vertical-align: middle;
        }
        .company-title {
            font-size: 18px;
            font-weight: bold;
            color: #0369a1;
            letter-spacing: 0.02em;
            margin-bottom: 2px;
            line-height: 1.1;
        }
        .company-info {
            font-size: 9.5px;
            color: #334155;
            line-height: 1.35;
        }
        .report-title-cell {
            text-align: right;
        }
        .report-badge {
            font-size: 14px;
            font-weight: bold;
            color: #0369a1;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .report-id-text {
            color: #0284c7;
            font-size: 10px;
            font-weight: bold;
            margin-top: 2px;
        }
        .status-pill {
            display: inline-block;
            padding: 2px 8px;
            font-size: 8.5px;
            font-weight: bold;
            border-radius: 4px;
            text-transform: uppercase;
            margin-top: 4px;
        }
        .status-paid { background-color: #d1fae5; color: #047857; }
        .status-draft { background-color: #f1f5f9; color: #475569; }
        .status-overdue { background-color: #fee2e2; color: #b91c1c; }
        .status-active { background-color: #e0f2fe; color: #0369a1; }

        .card {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px 12px;
            margin-bottom: 8px;
        }
        .card-title {
            font-size: 9.5px;
            font-weight: bold;
            color: #0369a1;
            background-color: #f0f9ff;
            border: 1px solid #e0f2fe;
            padding: 4px 8px;
            margin-bottom: 8px;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 6px 8px;
            border: 1px solid #f1f5f9;
            vertical-align: top;
        }
        .meta-label {
            font-weight: bold;
            color: #64748b;
            font-size: 8px;
            text-transform: uppercase;
            background-color: #f8fafc;
            width: 15%;
        }
        .meta-value {
            color: #0f172a;
            font-size: 9.5px;
            width: 35%;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }
        .items-table th {
            background-color: #0369a1;
            color: #ffffff;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8.5px;
            padding: 6px 8px;
            border: 1px solid #0284c7;
            text-align: left;
        }
        .items-table td {
            padding: 6px 8px;
            border: 1px solid #e2e8f0;
            font-size: 9.5px;
            color: #334155;
        }
        .items-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }

        .notes-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 8px 10px;
            font-size: 9px;
            color: #475569;
        }

        .footer {
            position: fixed;
            bottom: -10px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 8px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 4px;
        }
    </style>
</head>
<body>

    <!-- Sky Blue Header Card -->
    <div class="card-header-sky">
        <table class="header-table">
            <tr>
                <td style="width: 65px;">
                    <div style="display: inline-block; width: 56px; height: 56px; background-color: #ffffff; border-radius: 50%; text-align: center; vertical-align: middle; border: 1px solid #bae6fd;">
                        <img src="{{ $companyProfile['logo_file'] }}" alt="{{ $companyProfile['name'] }} Logo" style="width: 45px; height: 45px; margin-top: 5.5px; object-fit: contain; vertical-align: middle;">
                    </div>
                </td>
                <td>
                    <div class="company-title">{{ $companyProfile['name'] }}</div>
                    <div class="company-info">
                        @if($companyProfile['address']){{ $companyProfile['address'] }}<br>@endif
                        @if($companyProfile['phone'])Phone: {{ $companyProfile['phone'] }}@endif
                        @if($companyProfile['phone'] && $companyProfile['email']) &bull; @endif
                        @if($companyProfile['email'])Email: {{ $companyProfile['email'] }}@endif
                        @if($companyProfile['website'])<br>{{ $companyProfile['website'] }}@endif
                    </div>
                </td>
                <td class="report-title-cell">
                    <div class="report-badge">{{ strtoupper($quotation->title) }}</div>
                    <div class="report-id-text">QUOTATION #{{ $quotation->quotation_number }}</div>
                    @php $st = strtolower($quotation->calculated_status); @endphp
                    <span class="status-pill {{ $st === 'accepted' ? 'status-paid' : ($st === 'draft' ? 'status-draft' : (in_array($st, ['rejected','expired']) ? 'status-overdue' : 'status-active')) }}">
                        {{ ucfirst($st) }}
                    </span>
                </td>
            </tr>
        </table>
    </div>

    <!-- Quotation Information Card -->
    <div class="card">
        <div class="card-title">Quotation Information</div>
        <table class="meta-table">
            <tr>
                <td class="meta-label">Quoted By</td>
                <td class="meta-value">
                    <strong>{{ $companyProfile['name'] }}</strong><br>
                    @if($companyProfile['address']){{ $companyProfile['address'] }}<br>@endif
                    @if($companyProfile['phone'])Phone: {{ $companyProfile['phone'] }}<br>@endif
                    @if($companyProfile['email'])Email: {{ $companyProfile['email'] }}<br>@endif
                    @if($companyProfile['website']){{ $companyProfile['website'] }}@endif
                </td>
                <td class="meta-label">Quoted To</td>
                <td class="meta-value">
                    <strong>{{ $quotation->display_customer_name }}</strong><br>
                    @if($quotation->display_customer_company){{ $quotation->display_customer_company }}<br>@endif
                    @if($quotation->display_customer_email){{ $quotation->display_customer_email }}<br>@endif
                    @if($quotation->display_customer_phone){{ $quotation->display_customer_phone }}<br>@endif
                    @if($quotation->site)
                        Site: {{ $quotation->site->name }}<br>
                        {{ $quotation->site->address }}<br>
                    @elseif($quotation->display_customer_address)
                        {{ $quotation->display_customer_address }}<br>
                    @elseif($quotation->company)
                        {{ $quotation->company->address }}<br>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <!-- Quotation Details Card -->
    <div class="card">
        <div class="card-title">Quotation Details</div>
        <table class="meta-table">
            <tr>
                <td class="meta-label">Quotation Date</td>
                <td class="meta-value"><strong>{{ \Carbon\Carbon::parse($quotation->quotation_date)->format('M d, Y') }}</strong></td>
                <td class="meta-label">Valid Until</td>
                <td class="meta-value"><strong>{{ \Carbon\Carbon::parse($quotation->valid_until)->format('M d, Y') }}</strong></td>
            </tr>
            @if($quotation->summary)
            <tr>
                <td class="meta-label">Subject</td>
                <td class="meta-value" colspan="3">{{ $quotation->summary }}</td>
            </tr>
            @endif
        </table>
    </div>

    <!-- Products & Services Card -->
    <div class="card">
        <div class="card-title">Products & Services</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 4%;" class="text-center">S/N</th>
                    <th style="width: 28%;">Description</th>
                    <th style="width: 9%;" class="text-center">UOM</th>
                    <th style="width: 9%;" class="text-center">Qty</th>
                    <th style="width: 13%;" class="text-right">Unit Price CAD</th>
                    <th style="width: 13%;" class="text-right">Taxable Amt CAD</th>
                    <th style="width: 12%;" class="text-right">GST (5%) CAD</th>
                    <th style="width: 12%;" class="text-right">Gross Amt CAD</th>
                </tr>
            </thead>
            <tbody>
                @foreach($quotation->items as $index => $item)
                @php
                    $taxableAmt = (float)$item->quantity * (float)$item->rate;
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>
                        <strong>{{ $item->product_service }}</strong>
                        @if($item->description)
                            <div style="margin-top: 2px; color: #64748b; font-size: 8px;">{{ $item->description }}</div>
                        @endif
                    </td>
                    <td class="text-center">{{ $item->uom ?: '—' }}</td>
                    <td class="text-center">{{ number_format($item->quantity, 2) }}</td>
                    <td class="text-right">$ {{ number_format($item->rate, 2) }}</td>
                    <td class="text-right">$ {{ number_format($taxableAmt, 2) }}</td>
                    <td class="text-right">$ {{ number_format($item->tax, 2) }}</td>
                    <td class="text-right"><strong>$ {{ number_format($item->amount, 2) }}</strong></td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Summary & Totals Section -->
    <div class="card">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 55%; vertical-align: top; padding-right: 15px; border: 0;">
                    @if($quotation->notes)
                        <div class="notes-box">
                            <strong style="color: #0369a1; display: block; margin-bottom: 3px;">Notes:</strong>
                            <div style="white-space: pre-wrap;">{{ $quotation->notes }}</div>
                        </div>
                    @else
                        &nbsp;
                    @endif
                </td>
                <td style="width: 45%; vertical-align: top; border: 0;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="color: #64748b; padding: 4px 0; font-size: 10px; border: 0;">Subtotal:</td>
                            <td style="text-align: right; padding: 4px 0; font-size: 10px; font-weight: bold; color: #0f172a; border: 0;">$ {{ number_format($quotation->subtotal, 2) }}</td>
                        </tr>
                        <tr>
                            <td style="color: #64748b; padding: 4px 0; font-size: 10px; border-bottom: 2px solid #0369a1;">Tax:</td>
                            <td style="text-align: right; padding: 4px 0; font-size: 10px; font-weight: bold; color: #0f172a; border-bottom: 2px solid #0369a1;">$ {{ number_format($quotation->tax_total, 2) }}</td>
                        </tr>
                        <tr>
                            <td style="color: #0369a1; padding: 6px 0 0 0; font-size: 13px; font-weight: bold; border: 0;">Total:</td>
                            <td style="text-align: right; color: #0369a1; padding: 6px 0 0 0; font-size: 13px; font-weight: bold; border: 0;">$ {{ number_format($quotation->total, 2) }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <div class="footer">
        {{ $companyProfile['name'] }} &bull; Confidential Quotation &bull; Generated Automatically
    </div>

</body>
</html>
