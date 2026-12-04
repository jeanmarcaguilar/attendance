@extends('layouts.app')
@section('title', 'QR Scanner')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">QR Attendance Scanner</span>@endsection
@section('content')
<div class="max-w-3xl mx-auto space-y-6" x-data="scanner()">
    <div class="bg-white rounded-xl border border-slate-200 p-4 flex items-center justify-between">
        <div>
            <h2 class="font-semibold text-slate-900">Office Attendance Scanner</h2>
            <p class="text-xs text-slate-500">Scan an employee QR code to record time-in / time-out.</p>
        </div>
        <button @click="toggleCamera" :class="running ? 'bg-red-600' : 'bg-emerald-600'" class="text-white text-sm px-4 py-2 rounded-lg">
            <span x-text="running ? 'Stop Camera' : 'Start Camera'"></span>
        </button>
    </div>

    <div class="bg-slate-900 rounded-2xl overflow-hidden relative" style="min-height:320px">
        <video id="qr-video" class="w-full h-full" style="min-height:320px;object-fit:cover;display:block;background:#020617" muted playsinline webkit-playsinline x-ref="cameraVideo"></video>
        <canvas id="qr-canvas" x-ref="canvas" class="hidden"></canvas>
        <div x-show="!running" x-cloak class="absolute inset-0 flex items-center justify-center text-slate-400 text-sm bg-slate-900">
            <div class="text-center px-6">
                <i data-lucide="camera" class="w-10 h-10 mx-auto mb-2"></i>
                <div x-text="cameraMessage">Camera is off. Click "Start Camera" and allow permission.</div>
                <div class="mt-2 text-xs">Camera access requires HTTPS or localhost. Use manual entry below if permission is unavailable.</div>
            </div>
        </div>
        <div x-show="running" x-cloak class="absolute inset-0 pointer-events-none flex items-center justify-center">
            <div class="w-56 h-56 border-2 border-indigo-400/80 rounded-xl shadow-[0_0_0_9999px_rgba(2,6,23,.35)]"></div>
        </div>
        <div x-show="cameraError" x-cloak class="absolute bottom-3 left-3 right-3 rounded-lg bg-red-950/90 text-red-100 text-xs px-3 py-2" x-text="cameraError"></div>
    </div>

    {{-- Manual fallback --}}
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs font-medium text-slate-500 mb-2">Or enter QR token manually</div>
        <div class="flex gap-2">
            <input x-model="manualToken" @keydown.enter="submit(manualToken)" placeholder="ATTENDFLOW:xxxx or raw token" class="flex-1 rounded-lg border-slate-300 border text-sm px-3 py-2">
            <button @click="submit(manualToken)" :disabled="busy" class="bg-indigo-600 disabled:opacity-50 text-white text-sm px-4 py-2 rounded-lg">Record</button>
        </div>
    </div>

    {{-- Result card --}}
    <div x-show="result" x-cloak class="bg-white rounded-xl border-2 p-6 text-center"
         :class="result && result.success ? 'border-emerald-400' : 'border-red-400'">
        <template x-if="result && result.success">
            <div>
                <div class="w-16 h-16 rounded-full mx-auto mb-3 flex items-center justify-center" :class="result.event==='time_in' ? 'bg-emerald-100' : 'bg-blue-100'">
                    <i :data-lucide="result.event==='time_in' ? 'log-in' : 'log-out'" class="w-8 h-8" :class="result.event==='time_in' ? 'text-emerald-600' : 'text-blue-600'"></i>
                </div>
                <div class="text-lg font-bold" :class="result.event==='time_in' ? 'text-emerald-700' : 'text-blue-700'" x-text="result.event==='time_in' ? 'TIME IN' : 'TIME OUT'"></div>
                <div class="font-semibold text-slate-900" x-text="result.employee?.name"></div>
                <div class="text-sm text-slate-500" x-text="result.employee?.employee_no + ' · ' + (result.employee?.department || '')"></div>
                <div class="text-2xl font-bold text-slate-900 mt-2" x-text="result.time"></div>
                <div class="text-sm mt-1" :class="result.late_minutes > 0 ? 'text-amber-600 font-semibold' : 'text-slate-500'" x-text="result.message"></div>
                <div x-show="result.late_minutes > 0" class="text-xs text-amber-500 mt-1">Late by <span x-text="result.late_minutes"></span> minutes</div>
            </div>
        </template>
        <template x-if="result && !result.success">
            <div>
                <div class="w-16 h-16 rounded-full bg-red-100 mx-auto mb-3 flex items-center justify-center"><i data-lucide="x-circle" class="w-8 h-8 text-red-600"></i></div>
                <div class="font-semibold text-red-700">Scan Rejected</div>
                <div class="text-sm text-slate-600 mt-1" x-text="result.message"></div>
            </div>
        </template>
    </div>

    {{-- Recent scans --}}
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <h3 class="font-semibold text-sm mb-2">Recent Scans</h3>
        <div class="space-y-1 max-h-48 overflow-y-auto">
            <template x-for="s in history" :key="s.id">
                <div class="flex justify-between text-sm border-b border-slate-50 py-1.5">
                    <span :class="s.success ? 'text-emerald-700' : 'text-red-600'" x-text="s.success ? (s.event==='time_in'?'IN':'OUT') : 'ERR'"></span>
                    <span class="font-medium" x-text="s.employee"></span>
                    <span class="text-slate-400" x-text="s.time"></span>
                </div>
            </template>
        </div>
    </div>
</div>
@endsection

@section('scripts')
{{-- jsQR decodes QR codes from camera frames in every browser (BarcodeDetector is used first when available) --}}
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
<script>
function scanner() {
    const IDLE_MSG = 'Camera is off. Click "Start Camera" and allow permission.';
    // Kiosk mode: /scanner?device_token=TOKEN (no login needed); token can also be saved in this browser
    const params = new URLSearchParams(location.search);
    const kioskToken = params.get('device_token') || localStorage.getItem('af_kiosk_token') || '';
    if (params.get('device_token')) localStorage.setItem('af_kiosk_token', params.get('device_token'));

    return {
        running: false, busy: false, result: null, manualToken: '', history: [], seq: 0,
        kioskToken, showKioskToken: !kioskToken,
        stream: null, timer: null, detector: null, resultTimer: null,
        lastText: '', lastScan: 0,
        cameraError: '', cameraMessage: IDLE_MSG,

        init() {
            if ('BarcodeDetector' in window) {
                try { this.detector = new BarcodeDetector({ formats: ['qr_code'] }); } catch (e) { this.detector = null; }
            }
        },

        stopCamera() {
            clearTimeout(this.timer);
            this.timer = null;
            this.stream?.getTracks().forEach(t => t.stop());
            this.stream = null;
            const v = this.$refs.cameraVideo;
            if (v) { v.pause(); v.srcObject = null; }
            this.running = false;
            this.cameraMessage = IDLE_MSG;
        },

        async toggleCamera() {
            if (this.running) { this.stopCamera(); return; }

            this.cameraError = '';
            this.cameraMessage = 'Requesting camera permission…';

            if (!navigator.mediaDevices?.getUserMedia) {
                this.cameraError = 'This browser does not support camera access. Use manual entry below.';
                this.cameraMessage = 'Camera unavailable.';
                return;
            }
            if (window.isSecureContext === false && !['localhost', '127.0.0.1'].includes(location.hostname)) {
                this.cameraError = 'Camera access requires HTTPS or localhost. Open this app using http://localhost/... or an HTTPS address.';
                this.cameraMessage = 'Camera blocked by browser security.';
                return;
            }
            if (typeof jsQR === 'undefined' && !this.detector) {
                this.cameraError = 'QR decoder failed to load (jsQR). Check your internet connection or host jsQR locally.';
                this.cameraMessage = 'Scanner library missing.';
                return;
            }

            try {
                try {
                    this.stream = await navigator.mediaDevices.getUserMedia({
                        video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } },
                        audio: false,
                    });
                } catch (firstErr) {
                    if (['NotAllowedError', 'PermissionDeniedError', 'NotReadableError'].includes(firstErr?.name)) throw firstErr;
                    // Fall back to any available camera (e.g. laptop webcam)
                    this.stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
                }

                const video = this.$refs.cameraVideo;
                video.srcObject = this.stream;
                video.setAttribute('playsinline', 'true');
                await video.play();

                this.running = true;
                this.cameraMessage = 'Point the camera at an employee QR code.';
                if (window.lucide) lucide.createIcons();
                this.tick();
            } catch (e) {
                this.stopCamera();
                const name = e?.name || '';
                if (name === 'NotAllowedError' || name === 'PermissionDeniedError') {
                    this.cameraError = 'Camera permission was denied. Allow camera access in your browser, then try again.';
                } else if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
                    this.cameraError = 'No camera was found on this device. Use manual entry below.';
                } else if (name === 'NotReadableError' || name === 'TrackStartError') {
                    this.cameraError = 'The camera is already in use by another application. Close it and try again.';
                } else {
                    this.cameraError = 'Camera error: ' + (e?.message || 'Unable to start the camera.');
                }
                this.cameraMessage = 'Camera could not be started.';
            }
        },

        // Grab a frame ~7x/second and try to decode a QR code from it
        async tick() {
            if (!this.running) return;
            const video = this.$refs.cameraVideo;

            if (video && video.readyState >= 2 && video.videoWidth > 0 && !this.busy) {
                let text = null;

                if (this.detector) {
                    try {
                        const codes = await this.detector.detect(video);
                        if (codes.length) text = codes[0].rawValue;
                    } catch (e) { /* fall through to jsQR */ }
                }

                if (!text && typeof jsQR !== 'undefined') {
                    const canvas = this.$refs.canvas;
                    const scale = Math.min(1, 960 / video.videoWidth);
                    canvas.width = Math.round(video.videoWidth * scale);
                    canvas.height = Math.round(video.videoHeight * scale);
                    const ctx = canvas.getContext('2d', { willReadFrequently: true });
                    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                    const img = ctx.getImageData(0, 0, canvas.width, canvas.height);
                    const code = jsQR(img.data, img.width, img.height, { inversionAttempts: 'attemptBoth' });
                    if (code && code.data) text = code.data;
                }

                if (text) this.onScan(text);
            }

            if (this.running) this.timer = setTimeout(() => this.tick(), 140);
        },

        saveKioskToken() {
            this.kioskToken = (this.kioskToken || '').trim();
            if (!this.kioskToken) return;
            localStorage.setItem('af_kiosk_token', this.kioskToken);
            this.showKioskToken = false;
            if (window.lucide) lucide.createIcons();
        },

        onScan(text) {
            text = (text || '').trim();
            if (!text) return;
            const now = Date.now();
            // ignore the same code held in front of the camera
            if (text === this.lastText && now - this.lastScan < 4000) return;
            this.lastText = text;
            this.lastScan = now;
            this.submit(text);
        },

        async submit(token) {
            token = (token || '').trim();
            if (!token || this.busy) return;
            this.busy = true;

            let data;
            try {
                const headers = {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                };
                if (this.kioskToken) headers['X-Kiosk-Token'] = this.kioskToken;

                const res = await fetch('{{ route('scanner.kiosk.scan') }}', {
                    method: 'POST',
                    headers,
                    body: JSON.stringify({ token, device_token: this.kioskToken || null }),
                });

                try { data = await res.json(); } catch (e) { data = null; }
                if (!data) {
                    data = { success: false, message: res.status === 419
                        ? 'Session expired. Refresh the page and try again.'
                        : 'Server error (' + res.status + '). Check storage/logs/laravel.log.' };
                } else if (!res.ok && !data.message) {
                    data.success = false;
                    data.message = 'Request failed (' + res.status + ').';
                }
            } catch (e) {
                data = { success: false, message: 'Network error. Check your connection.' };
            }

            this.result = data;
            this.manualToken = data.success ? '' : this.manualToken;
            this.history.unshift({
                id: ++this.seq,
                time: new Date().toLocaleTimeString(),
                success: !!data.success,
                event: data.event,
                employee: data.success ? data.employee.name : (data.message || 'Rejected'),
            });
            if (this.history.length > 10) this.history.pop();
            if (window.lucide) this.$nextTick(() => lucide.createIcons());

            clearTimeout(this.resultTimer);
            this.resultTimer = setTimeout(() => { this.result = null; }, 8000);
            this.busy = false;
        },
    }
}
</script>
@endsection