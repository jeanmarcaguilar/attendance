@extends('layouts.app')
@section('title', 'My QR Code')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">My QR Code</span>@endsection
@section('content')
<div class="max-w-md mx-auto bg-white rounded-xl border border-slate-200 p-8 text-center">
    <h2 class="font-bold text-lg">{{ $employee->full_name }}</h2>
    <div class="text-sm text-slate-500">{{ $employee->employee_no }} · {{ $employee->department?->name }}</div>
    @if($employee->activeQrCode)
        <div class="my-6 inline-block bg-white p-4 rounded-xl border border-slate-200">
            <img src="{{ route('qr.image', $employee) }}" class="w-64 h-64" alt="QR Code">
        </div>
        <p class="text-xs text-slate-400 mb-4">Present this code at the office scanner. Do not share — scans are logged.</p>
        <div class="flex justify-center gap-2">
            <button type="button" id="downloadQrPng" data-src="{{ route('qr.image', $employee) }}" data-filename="qr-{{ $employee->employee_no }}.png" class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm px-4 py-2 rounded-lg">Download QR (PNG)</button>
            <a href="{{ route('admin.employees.idcard', $employee) }}" class="border border-slate-300 text-sm px-4 py-2 rounded-lg">ID Card (HR)</a>
        </div>
    @else
        <p class="text-amber-600 my-6">No active QR code. Contact HR to generate one.</p>
    @endif
</div>
@endsection

@section('scripts')
<script>
// Downloads the QR as a PNG image (converted in the browser, no server extension needed)
document.getElementById('downloadQrPng')?.addEventListener('click', async function () {
    const btn = this, label = btn.textContent, SIZE = 1000, PAD = 60;
    btn.disabled = true; btn.textContent = 'Preparing…';
    try {
        const res = await fetch(btn.dataset.src, { credentials: 'same-origin' });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const svgText = await res.text();
        const url = URL.createObjectURL(new Blob([svgText], { type: 'image/svg+xml;charset=utf-8' }));

        const img = new Image();
        await new Promise((ok, fail) => { img.onload = ok; img.onerror = fail; img.src = url; });

        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = SIZE;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, SIZE, SIZE);
        ctx.imageSmoothingEnabled = false;
        ctx.drawImage(img, PAD, PAD, SIZE - PAD * 2, SIZE - PAD * 2);
        URL.revokeObjectURL(url);

        canvas.toBlob(function (blob) {
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = btn.dataset.filename;
            document.body.appendChild(a); a.click(); a.remove();
            setTimeout(() => URL.revokeObjectURL(a.href), 1000);
        }, 'image/png');
    } catch (e) {
        alert('Could not create the PNG. Please try again.');
        console.error(e);
    } finally {
        btn.disabled = false; btn.textContent = label;
    }
});
</script>
@endsection