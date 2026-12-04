<!DOCTYPE html>
<html><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif}
.card{width:340px;border:1px solid #cbd5e1;border-radius:12px;overflow:hidden}
.hd{background:#1e3a8a;color:#fff;padding:14px 16px;text-align:center}
.hd b{font-size:15px}.hd span{font-size:10px;opacity:.8;display:block}
.bd{padding:14px 16px}.name{font-size:14px;font-weight:bold}.meta{font-size:10px;color:#64748b;margin:2px 0 8px}
table{width:100%;font-size:9px;color:#475569;border-collapse:collapse}
td{padding:1px 0}.qr{text-align:center;margin:10px 0}
.ft{background:#f1f5f9;padding:6px 16px;font-size:8px;color:#94a3b8;text-align:center}
</style></head>
@php $qr = $employee->activeQrCode ? \App\Services\QRCodeService::svgDataUri($employee->activeQrCode->payload()) : null; @endphp
<body>
<div class="card">
    <div class="hd"><b>{{ config('app.name') }}</b><span>{{ config('app.name') }} Employee ID</span></div>
    <div class="bd">
        <div class="name">{{ $employee->full_name }}</div>
        <div class="meta">{{ $employee->employee_no }} · {{ $employee->department?->name }} · {{ $employee->position?->title }}</div>
        <table>
            <tr><td>Email</td><td>{{ $employee->email }}</td></tr>
            <tr><td>Hire Date</td><td>{{ $employee->hire_date?->format('M d, Y') }}</td></tr>
            <tr><td>Status</td><td>{{ ucfirst($employee->employment_status) }}</td></tr>
        </table>
        @if($employee->activeQrCode)
        <div class="qr"><img src="{{ $qr }}" style="width:110px;height:110px"></div>
        @endif
    </div>
    <div class="ft">If found, please return to {{ config('app.name') }} HR. · Generated {{ now()->format('M d, Y') }}</div>
</div>
</body></html>