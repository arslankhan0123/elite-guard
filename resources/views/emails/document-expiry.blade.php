<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Employee Document Expiry Report</title>
</head>
<body style="margin:0;padding:0;background:#f4f6f8;font-family:'Segoe UI',Arial,sans-serif;color:#182236;">
@php
    // days left => colour (negative = already expired)
    $color = function ($d) {
        return $d < 0 ? '#991b1b' : ($d <= 1 ? '#dc2626' : ($d <= 3 ? '#ea580c' : ($d <= 5 ? '#d97706' : '#2563eb')));
    };
    $th = 'background:#ede9fe;color:#312e81;padding:7px 6px;border:1px solid #ddd6fe;font-size:10px;text-transform:uppercase;';
@endphp
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f8;padding:24px 0;">
  <tr><td align="center">
    <table width="720" cellpadding="0" cellspacing="0" style="max-width:720px;width:100%;background:#ffffff;border-radius:10px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,0.08);">

      <!-- Header (same look as the system report PDF) -->
      <tr>
        <td style="background:#201b59;padding:16px 22px;">
          <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
              <td width="64" valign="middle">
                <div style="width:56px;height:56px;background:#ffffff;border-radius:50%;text-align:center;">
                  <img src="{{ $logoSrc }}" alt="" width="44" height="44" style="width:44px;height:44px;margin-top:6px;object-fit:contain;">
                </div>
              </td>
              <td valign="middle" style="padding-left:12px;">
                <div style="font-size:17px;font-weight:bold;letter-spacing:0.5px;color:#ffffff;line-height:1.2;">{{ strtoupper($companyProfile['name'] ?? 'Elite Guard Inc.') }}</div>
                <div style="font-size:11px;color:#ffffff;margin-top:3px;line-height:1.4;">
                  @if(!empty($companyProfile['address'])){{ $companyProfile['address'] }}<br>@endif
                  @if(!empty($companyProfile['phone']))Phone: {{ $companyProfile['phone'] }}@endif
                  @if(!empty($companyProfile['phone']) && !empty($companyProfile['email'])) &bull; @endif
                  @if(!empty($companyProfile['email']))Email: <span style="color:#ffffff;">{{ $companyProfile['email'] }}</span>@endif
                </div>
              </td>
              <td valign="middle" align="right">
                <div style="font-size:15px;font-weight:bold;color:#ffffff;">EMPLOYEE DOCUMENT<br>EXPIRY REPORT</div>
                <div style="font-size:10px;color:#c9c5ff;margin-top:3px;">Generated {{ $generatedAt }}</div>
              </td>
            </tr>
          </table>
        </td>
      </tr>

      <!-- Summary -->
      <tr>
        <td style="padding:18px 22px 6px;">
          <div style="background:#312e81;color:#fff;font-size:12px;font-weight:bold;padding:6px 10px;border-radius:4px;">Report Scope &amp; Summary</div>
          <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
            <tr>
              <td style="padding:8px 10px;border:1px solid #e5e7eb;width:20%;">
                <div style="color:#7b8494;font-size:10px;text-transform:uppercase;">Report Date</div>
                <div style="font-weight:bold;font-size:13px;">{{ $reportDate }}</div>
              </td>
              <td style="padding:8px 10px;border:1px solid #e5e7eb;width:20%;">
                <div style="color:#7b8494;font-size:10px;text-transform:uppercase;">Already Expired</div>
                <div style="font-weight:bold;font-size:13px;color:{{ $expiredCount ? '#991b1b' : '#182236' }};">{{ $expiredCount }}</div>
              </td>
              <td style="padding:8px 10px;border:1px solid #e5e7eb;width:20%;">
                <div style="color:#7b8494;font-size:10px;text-transform:uppercase;">Expiring Soon</div>
                <div style="font-weight:bold;font-size:13px;">{{ $expiringCount }}</div>
              </td>
              <td style="padding:8px 10px;border:1px solid #e5e7eb;width:20%;">
                <div style="color:#7b8494;font-size:10px;text-transform:uppercase;">Employees</div>
                <div style="font-weight:bold;font-size:13px;">{{ $employeeCount }}</div>
              </td>
              <td style="padding:8px 10px;border:1px solid #e5e7eb;width:20%;">
                <div style="color:#7b8494;font-size:10px;text-transform:uppercase;">Checked For</div>
                <div style="font-weight:bold;font-size:12px;">Last {{ $daysAfter }} to next {{ $daysBefore }} days</div>
              </td>
            </tr>
          </table>
        </td>
      </tr>

      <!-- Table -->
      <tr>
        <td style="padding:14px 22px 0;">
          <p style="margin:0 0 10px;font-size:13px;color:#374151;line-height:1.5;">
            @if($expiredCount && $expiringCount)
            <strong style="color:#991b1b;">{{ $expiredCount }} {{ $expiredCount === 1 ? 'document has' : 'documents have' }} already expired</strong> and {{ $expiringCount }} {{ $expiringCount === 1 ? 'is' : 'are' }} about to expire. Please take action.
            @elseif($expiredCount)
            <strong style="color:#991b1b;">{{ $expiredCount }} {{ $expiredCount === 1 ? 'document has' : 'documents have' }} already expired.</strong> Please take action.
            @else
            The following employee documents are about to expire. Please take action in time.
            @endif
            @if($expiredCount)
            <br>Expired documents stay in this daily email for {{ $daysAfter }} days, or until the expiry date is updated.
            @endif
          </p>
          <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:12px;">
            <thead>
              <tr>
                <th align="left" style="{{ $th }}">#</th>
                <th align="left" style="{{ $th }}">Employee</th>
                <th align="left" style="{{ $th }}">Document</th>
                <th align="left" style="{{ $th }}">Number</th>
                <th align="left" style="{{ $th }}">Expiry Date</th>
                <th align="center" style="{{ $th }}">Expiry Status</th>
                <th align="center" style="{{ $th }}">Status</th>
              </tr>
            </thead>
            <tbody>
              @foreach($rows as $i => $r)
              @php $bg = $i % 2 ? '#fafafa' : '#ffffff'; $c = $color($r['days']); @endphp
              <tr>
                <td style="padding:7px 6px;border:1px solid #e5e7eb;background:{{ $bg }};">{{ $i + 1 }}</td>
                <td style="padding:7px 6px;border:1px solid #e5e7eb;background:{{ $bg }};">
                  <strong style="color:#201b59;">{{ $r['name'] }}</strong><br>
                  <span style="color:#7b8494;font-size:11px;">{{ $r['email'] }}</span>
                </td>
                <td style="padding:7px 6px;border:1px solid #e5e7eb;background:{{ $bg }};font-weight:bold;">{{ $r['document'] }}</td>
                <td style="padding:7px 6px;border:1px solid #e5e7eb;background:{{ $bg }};">{{ $r['number'] ?: '-' }}</td>
                <td style="padding:7px 6px;border:1px solid #e5e7eb;background:{{ $bg }};font-weight:bold;color:{{ $c }};">{{ $r['expiry'] }}</td>
                <td align="center" style="padding:7px 6px;border:1px solid #e5e7eb;background:{{ $bg }};">
                  <span style="color:#fff;background:{{ $c }};padding:2px 8px;border-radius:4px;font-weight:bold;font-size:10px;white-space:nowrap;">
                    {{ $r['days'] < 0 ? 'Expired ' . abs($r['days']) . ($r['days'] === -1 ? ' day' : ' days') . ' ago' : ($r['days'] === 0 ? 'Expires today' : $r['days'] . ($r['days'] === 1 ? ' day' : ' days') . ' left') }}
                  </span>
                </td>
                <td align="center" style="padding:7px 6px;border:1px solid #e5e7eb;background:{{ $bg }};">
                  <span style="color:#fff;background:{{ $r['is_active'] ? '#059669' : '#6b7280' }};padding:2px 8px;border-radius:4px;font-weight:bold;font-size:10px;">{{ $r['is_active'] ? 'Active' : 'Inactive' }}</span>
                </td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </td>
      </tr>

      <!-- Footer -->
      <tr>
        <td style="padding:20px 22px;">
          <div style="border-top:1px solid #e5e7eb;padding-top:8px;color:#7b8494;font-size:11px;">
            Confidential report - {{ $companyProfile['name'] ?? 'Elite Guard Inc.' }}
            <span style="float:right;">Generated on {{ now()->format('Y-m-d') }}</span>
          </div>
        </td>
      </tr>
    </table>
  </td></tr>
</table>
</body>
</html>
