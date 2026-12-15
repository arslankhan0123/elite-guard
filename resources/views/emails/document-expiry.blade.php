<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ $docLabel }} Expiry Report</title>
</head>
<body style="margin:0;padding:0;background:#f4f6f8;font-family:'Segoe UI',Arial,sans-serif;color:#182236;">
@php
    $colors = [7 => '#2563eb', 6 => '#2563eb', 5 => '#d97706', 4 => '#d97706', 3 => '#ea580c', 2 => '#ea580c', 1 => '#dc2626', 0 => '#dc2626'];
    $logo = $companyProfile['logo_url'] ?? asset('logo.png');
@endphp
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f8;padding:24px 0;">
  <tr><td align="center">
    <table width="680" cellpadding="0" cellspacing="0" style="max-width:680px;width:100%;background:#ffffff;border-radius:10px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,0.08);">

      <!-- Header (same look as the system report PDF) -->
      <tr>
        <td style="background:#201b59;padding:16px 22px;">
          <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
              <td width="64" valign="middle">
                <div style="width:56px;height:56px;background:#ffffff;border-radius:50%;text-align:center;">
                  <img src="{{ $logo }}" alt="Logo" width="44" height="44" style="width:44px;height:44px;margin-top:6px;object-fit:contain;">
                </div>
              </td>
              <td valign="middle" style="padding-left:12px;">
                <div style="font-size:17px;font-weight:bold;letter-spacing:0.5px;color:#ffffff;line-height:1.2;">{{ strtoupper($companyProfile['name'] ?? 'Elite Guard Inc.') }}</div>
                <div style="font-size:11px;color:#ffffff;margin-top:3px;line-height:1.4;">
                  @if(!empty($companyProfile['address'])){{ $companyProfile['address'] }}<br>@endif
                  @if(!empty($companyProfile['phone']))Phone: {{ $companyProfile['phone'] }}@endif
                  @if(!empty($companyProfile['phone']) && !empty($companyProfile['email'])) &bull; @endif
                  @if(!empty($companyProfile['email']))Email: {{ $companyProfile['email'] }}@endif
                </div>
              </td>
              <td valign="middle" align="right">
                <div style="font-size:15px;font-weight:bold;color:#ffffff;">{{ strtoupper($docLabel) }}<br>EXPIRY REPORT</div>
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
          <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-top:0;">
            <tr>
              <td style="padding:8px 10px;border:1px solid #e5e7eb;width:34%;">
                <div style="color:#7b8494;font-size:10px;text-transform:uppercase;">Report Date</div>
                <div style="font-weight:bold;font-size:13px;">{{ $reportDate }}</div>
              </td>
              <td style="padding:8px 10px;border:1px solid #e5e7eb;width:33%;">
                <div style="color:#7b8494;font-size:10px;text-transform:uppercase;">Employees Expiring</div>
                <div style="font-weight:bold;font-size:13px;">{{ $total }}</div>
              </td>
              <td style="padding:8px 10px;border:1px solid #e5e7eb;width:33%;">
                <div style="color:#7b8494;font-size:10px;text-transform:uppercase;">Checked For</div>
                <div style="font-weight:bold;font-size:13px;">Today to next 7 days</div>
              </td>
            </tr>
          </table>
        </td>
      </tr>

      <!-- Groups -->
      @foreach($groups as $g)
      @php $c = $colors[$g['days']] ?? '#2563eb'; @endphp
      <tr>
        <td style="padding:14px 22px 0;">
          <div style="background:{{ $c }};color:#fff;font-size:12px;font-weight:bold;padding:6px 10px;border-radius:4px;">
            {{ $g['label'] }} &mdash; {{ count($g['rows']) }} employee{{ count($g['rows']) > 1 ? 's' : '' }}
          </div>
          <p style="margin:8px 0;font-size:13px;color:#374151;line-height:1.5;">
            @if($g['days'] === 0)
              The {{ $docLabel }} of the employee(s) below <strong style="color:{{ $c }};">expires today</strong>.
            @else
              The {{ $docLabel }} of the employee(s) below <strong style="color:{{ $c }};">will expire in {{ $g['days'] }} {{ $g['days'] == 1 ? 'day' : 'days' }}</strong>.
            @endif
          </p>
          <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:12px;">
            <thead>
              <tr>
                <th align="left" style="background:#ede9fe;color:#312e81;padding:6px 6px;border:1px solid #ddd6fe;font-size:10px;text-transform:uppercase;">#</th>
                <th align="left" style="background:#ede9fe;color:#312e81;padding:6px 6px;border:1px solid #ddd6fe;font-size:10px;text-transform:uppercase;">Employee</th>
                <th align="left" style="background:#ede9fe;color:#312e81;padding:6px 6px;border:1px solid #ddd6fe;font-size:10px;text-transform:uppercase;">{{ $numberLabel }}</th>
                <th align="left" style="background:#ede9fe;color:#312e81;padding:6px 6px;border:1px solid #ddd6fe;font-size:10px;text-transform:uppercase;">Expiry</th>
                <th align="center" style="background:#ede9fe;color:#312e81;padding:6px 6px;border:1px solid #ddd6fe;font-size:10px;text-transform:uppercase;">Status</th>
              </tr>
            </thead>
            <tbody>
              @foreach($g['rows'] as $i => $r)
              <tr>
                <td style="padding:6px;border:1px solid #e5e7eb;background:{{ $i % 2 ? '#fafafa' : '#ffffff' }};">{{ $i + 1 }}</td>
                <td style="padding:6px;border:1px solid #e5e7eb;background:{{ $i % 2 ? '#fafafa' : '#ffffff' }};">
                  <strong style="color:#201b59;">{{ $r['name'] }}</strong><br>
                  <span style="color:#7b8494;font-size:11px;">{{ $r['email'] }}</span>
                </td>
                <td style="padding:6px;border:1px solid #e5e7eb;background:{{ $i % 2 ? '#fafafa' : '#ffffff' }};">{{ $r['permit'] ?: '-' }}</td>
                <td style="padding:6px;border:1px solid #e5e7eb;background:{{ $i % 2 ? '#fafafa' : '#ffffff' }};font-weight:bold;color:{{ $c }};">{{ $r['expiry'] }}</td>
                <td align="center" style="padding:6px;border:1px solid #e5e7eb;background:{{ $i % 2 ? '#fafafa' : '#ffffff' }};">
                  <span style="color:#fff;background:{{ $r['is_active'] ? '#059669' : '#6b7280' }};padding:2px 8px;border-radius:4px;font-weight:bold;font-size:10px;">{{ $r['is_active'] ? 'Active' : 'Inactive' }}</span>
                </td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </td>
      </tr>
      @endforeach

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
