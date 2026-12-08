<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quotation #{{ $quotation->quotation_number }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #334155;
            font-size: 13px;
            line-height: 1.4;
            margin: 0;
            padding: 10px 0;
            width: 100% !important;
            background-color: #f8fafc;
        }
        .email-container {
            width: 100%;
            max-width: 750px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 8px;
            padding: 12px;
            box-sizing: border-box;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
            border: 1px solid #e2e8f0;
        }
        
        /* Sky Header Box */
        .card-header-sky {
            background-color: #e0f2fe;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            padding: 16px 20px;
            margin-bottom: 16px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .header-table td {
            vertical-align: middle;
        }
        .logo-circle {
            width: 56px;
            height: 56px;
            background-color: #ffffff;
            border-radius: 50%;
            text-align: center;
            border: 1px solid #bae6fd;
            display: inline-block;
        }
        .company-title {
            font-size: 20px;
            font-weight: 800;
            color: #0369a1;
            letter-spacing: 0.02em;
            margin-bottom: 2px;
            line-height: 1.2;
        }
        .company-info {
            font-size: 11px;
            color: #334155;
            line-height: 1.4;
            word-break: break-word;
            overflow-wrap: anywhere;
        }
        .report-badge {
            font-size: 16px;
            font-weight: 800;
            color: #0369a1;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            text-align: right;
        }
        .report-id-text {
            color: #0284c7;
            font-size: 12px;
            font-weight: 700;
            margin-top: 2px;
            text-align: right;
        }
        .status-pill {
            display: inline-block;
            padding: 3px 10px;
            font-size: 10px;
            font-weight: 800;
            border-radius: 4px;
            text-transform: uppercase;
            margin-top: 4px;
        }
        .status-paid { background-color: #d1fae5; color: #047857; }
        .status-draft { background-color: #f1f5f9; color: #475569; }
        .status-overdue { background-color: #fee2e2; color: #dc2626; }
        .status-active { background-color: #e0f2fe; color: #0369a1; }

        /* Card container */
        .card {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 14px 16px;
            margin-bottom: 16px;
        }
        .card-title {
            font-size: 11px;
            font-weight: 800;
            color: #0369a1;
            background-color: #f0f9ff;
            border: 1px solid #e0f2fe;
            padding: 6px 12px;
            margin-bottom: 12px;
            border-radius: 6px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            word-break: break-word;
            overflow-wrap: anywhere;
        }
        .meta-table td {
            padding: 8px 10px;
            border: 1px solid #f1f5f9;
            vertical-align: top;
        }
        .meta-label {
            font-weight: 800;
            color: #64748b;
            font-size: 10px;
            text-transform: uppercase;
            background-color: #f8fafc;
            width: 18%;
        }
        .meta-value {
            color: #0f172a;
            font-size: 12px;
            width: 100%;
        }
        .brand-table {
            width: 100%;
            border-collapse: collapse;
        }
        .brand-table td {
            vertical-align: middle;
            padding: 0;
        }
        .quotation-meta-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .quotation-meta-table td {
            padding: 7px 9px;
            border: 1px solid #f1f5f9;
            vertical-align: top;
            overflow-wrap: anywhere;
        }
        .quotation-meta-label {
            width: 38%;
            color: #64748b;
            background-color: #f8fafc;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
        }
        .quotation-meta-value {
            color: #0f172a;
            font-size: 12px;
        }
        @media only screen and (max-width: 600px) {
            body { padding: 0 !important; }
            .email-container {
                width: 100% !important;
                max-width: 100% !important;
                padding: 10px !important;
                border: 0 !important;
                border-radius: 0 !important;
            }
            .card { padding: 10px !important; }
            .card-header-sky { padding: 12px !important; }
            .header-table > tbody > tr > td {
                display: block !important;
                width: 100% !important;
                box-sizing: border-box;
                text-align: left !important;
            }
            .quotation-header-cell { padding-top: 10px !important; }
            .report-badge { font-size: 14px !important; text-align: left !important; }
            .report-id-text { text-align: left !important; }
            .meta-value { font-size: 12px !important; }
            .items-table th, .items-table td { padding: 5px 4px !important; font-size: 10px !important; }
            .totals-table > tbody > tr > td {
                display: block !important;
                width: 100% !important;
                box-sizing: border-box;
                padding: 0 !important;
            }
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
            table-layout: fixed;
            word-break: break-word;
            overflow-wrap: anywhere;
        }
        .items-table th {
            background-color: #0284c7;
            color: #ffffff;
            font-weight: 800;
            text-transform: uppercase;
            font-size: 10.5px;
            padding: 8px 10px;
            border: 1px solid #0284c7;
            text-align: left;
        }
        .items-table td {
            padding: 8px 10px;
            border: 1px solid #e2e8f0;
            font-size: 12px;
            color: #334155;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }

        .notes-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px 12px;
            font-size: 12px;
            color: #475569;
        }

        .footer {
            text-align: center;
            font-size: 11px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 12px;
            margin-top: 16px;
        }
    </style>
</head>
<body>
    <div class="email-container">
        <!-- Sky Blue Header Card -->
        <div class="card-header-sky">
            <table class="header-table" style="width:100%;table-layout:fixed;">
                <tr>
                    <td style="width:62%;">
                        <table class="brand-table" style="width:100%;"><tr>
                            <td style="width:52px;padding-right:9px;">
                                <img src="{{ $message->embed($companyProfile['logo_file']) }}" width="48" height="48" alt="{{ $companyProfile['name'] }} Logo" style="display:block;width:48px;height:48px;object-fit:contain;border-radius:50%;background:#fff;border:1px solid #bae6fd;">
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
                        </tr></table>
                    </td>
                    <td class="quotation-header-cell" style="width:38%;text-align:right;">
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
            <table class="meta-table" style="width:100%;table-layout:fixed;">
                <tr><td class="meta-label" colspan="2" style="width:100%;">Quoted By</td></tr>
                <tr><td class="meta-value" colspan="2" style="width:100%;">
                        <strong>{{ $companyProfile['name'] }}</strong><br>
                        @if($companyProfile['address']){{ $companyProfile['address'] }}<br>@endif
                        @if($companyProfile['phone'])Phone: {{ $companyProfile['phone'] }}<br>@endif
                        @if($companyProfile['email'])Email: {{ $companyProfile['email'] }}<br>@endif
                        @if($companyProfile['website']){{ $companyProfile['website'] }}@endif
                    </td></tr>
                <tr><td class="meta-label" colspan="2" style="width:100%;">Quoted To</td></tr>
                <tr><td class="meta-value" colspan="2" style="width:100%;">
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
                    </td></tr>
            </table>
        </div>

        <!-- Quotation Details Card -->
        <div class="card">
            <div class="card-title">Quotation Details</div>
            <table class="quotation-meta-table" style="width:100%;table-layout:fixed;">
                <tr>
                    <td class="quotation-meta-label">Quotation Date</td>
                    <td class="quotation-meta-value"><strong>{{ \Carbon\Carbon::parse($quotation->quotation_date)->format('M d, Y') }}</strong></td>
                </tr>
                <tr>
                    <td class="quotation-meta-label">Valid Until</td>
                    <td class="quotation-meta-value"><strong>{{ \Carbon\Carbon::parse($quotation->valid_until)->format('M d, Y') }}</strong></td>
                </tr>
                @if($quotation->summary)
                <tr>
                    <td class="quotation-meta-label">Subject</td>
                    <td class="quotation-meta-value">{{ $quotation->summary }}</td>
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
                        <th style="width: 26%;">Description</th>
                        <th style="width: 8%;" class="text-center">UOM</th>
                        <th style="width: 8%;" class="text-center">Qty</th>
                        <th style="width: 13%;" class="text-right">Unit Price CAD</th>
                        <th style="width: 14%;" class="text-right">Taxable Amt CAD</th>
                        <th style="width: 13%;" class="text-right">GST (5%) CAD</th>
                        <th style="width: 14%;" class="text-right">Gross Amt CAD</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($quotation->items as $index => $item)
                    @php $taxableAmt = (float)$item->quantity * (float)$item->rate; @endphp
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>
                            <strong>{{ $item->product_service }}</strong>
                            @if($item->description)
                                <div style="margin-top:2px;color:#64748b;font-size:10px;">{{ $item->description }}</div>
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
            <table class="totals-table" style="width: 100%; border-collapse: collapse;table-layout:fixed;">
                <tr>
                    <td style="width: 55%; vertical-align: top; padding-right: 15px; border: 0;">
                        @if($quotation->notes)
                            <div class="notes-box">
                                <strong style="color: #0369a1; display: block; margin-bottom: 4px;">Notes:</strong>
                                <div style="white-space: pre-wrap;">{{ $quotation->notes }}</div>
                            </div>
                        @else
                            &nbsp;
                        @endif
                    </td>
                    <td style="width: 45%; vertical-align: top; border: 0;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td style="color: #64748b; padding: 4px 0; font-size: 13px; border: 0;">Subtotal:</td>
                                <td style="text-align: right; padding: 4px 0; font-size: 13px; font-weight: bold; color: #0f172a; border: 0;">$ {{ number_format($quotation->subtotal, 2) }}</td>
                            </tr>
                            <tr>
                                <td style="color: #64748b; padding: 4px 0; font-size: 13px; border-bottom: 2px solid #0369a1;">Tax:</td>
                                <td style="text-align: right; padding: 4px 0; font-size: 13px; font-weight: bold; color: #0f172a; border-bottom: 2px solid #0369a1;">$ {{ number_format($quotation->tax_total, 2) }}</td>
                            </tr>
                            <tr>
                                <td style="color: #0369a1; padding: 8px 0 0 0; font-size: 16px; font-weight: bold; border: 0;">Total:</td>
                                <td style="text-align: right; color: #0369a1; padding: 8px 0 0 0; font-size: 16px; font-weight: bold; border: 0;">$ {{ number_format($quotation->total, 2) }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </div>

        <div class="footer">
            {{ $companyProfile['name'] }}@if($companyProfile['address']) &bull; {{ $companyProfile['address'] }}@endif @if($companyProfile['phone']) &bull; {{ $companyProfile['phone'] }}@endif
        </div>
    </div>
</body>
</html>
