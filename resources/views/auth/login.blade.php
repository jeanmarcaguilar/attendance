<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login - {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Self-contained styles: this page does not depend on layouts.app or your Tailwind build --}}
    <style>
        :root {
            --indigo-600: #4f3df0;
            --indigo-700: #3f2fd1;
            --indigo-500: #6d5cf6;
            --violet-400: #8b7cf8;
            --ink: #0f1030;
            --muted: #6b6a9a;
            --line: #d9dcf0;
            --navy-900: #0b0e3a;
            --navy-800: #141a63;
            --danger: #c2263b;
        }
        *, *::before, *::after { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; }
        body {
            font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            color: var(--ink);
            background: linear-gradient(135deg, #eef0ff 0%, #e4e8fb 45%, #dfe4fa 100%);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }
        .af-page {
            position: relative; z-index: 2;
            width: 100%; min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
            padding: 32px 20px;
        }

        /* ---------- Background decoration ---------- */
        .bg-shape { position: fixed; pointer-events: none; z-index: 0; }
        .bg-arc-tl {
            top: -260px; left: -220px; width: 620px; height: 620px; border-radius: 50%;
            background: radial-gradient(circle at 60% 60%, #f6f7ff 0%, #e9ebff 60%, transparent 70%);
        }
        .bg-band-l {
            top: 150px; left: -120px; width: 420px; height: 190px;
            background: linear-gradient(100deg, #5b49ee 0%, #8a7cf8 100%);
            border-radius: 0 200px 200px 0 / 0 120px 120px 0;
            transform: rotate(-14deg);
            opacity: .95;
        }
        .bg-corner-br {
            bottom: -240px; right: -160px; width: 560px; height: 560px; border-radius: 50%;
            background: linear-gradient(135deg, #5b49ee 0%, #7d6df7 100%);
            opacity: .9;
        }
        .bg-corner-br::after {
            content: ''; position: absolute; inset: -60px; border-radius: 50%;
            border: 40px solid rgba(255,255,255,.55);
        }
        .bg-building {
            top: 0; right: 0; bottom: 0; width: 34vw; min-width: 280px;
            background:
                repeating-linear-gradient(0deg, rgba(255,255,255,.35) 0 2px, transparent 2px 120px),
                repeating-linear-gradient(90deg, rgba(255,255,255,.35) 0 2px, transparent 2px 110px),
                linear-gradient(160deg, rgba(150,165,235,.55) 0%, rgba(190,200,245,.35) 100%);
            -webkit-mask-image: linear-gradient(to left, #000 25%, transparent 100%);
                    mask-image: linear-gradient(to left, #000 25%, transparent 100%);
            filter: blur(1.5px);
        }
        .bg-plant {
            bottom: -40px; left: -60px; width: 260px; height: 320px;
            background:
                radial-gradient(ellipse 40% 70% at 55% 80%, rgba(84,120,96,.75) 0%, transparent 70%),
                radial-gradient(ellipse 30% 55% at 30% 90%, rgba(60,100,80,.65) 0%, transparent 70%);
            filter: blur(10px);
        }
        .dots { position: fixed; top: 48px; right: 56px; display: flex; gap: 10px; z-index: 1; }
        .dots span { width: 14px; height: 14px; border-radius: 50%; background: #c3c6ee; }
        .dots span:first-child { background: #7d7fd1; }

        /* ---------- Card ---------- */
        .af-page .af-card {
            position: relative; z-index: 2;
            flex: 0 0 auto;
            width: min(860px, calc(100vw - 40px));
            min-width: 0;
            display: grid; grid-template-columns: minmax(0, 42fr) minmax(0, 58fr);
            border-radius: 24px; overflow: hidden;
            background: rgba(255,255,255,.72);
            -webkit-backdrop-filter: blur(18px); backdrop-filter: blur(18px);
            border: 2px solid rgba(255,255,255,.85);
            box-shadow: 0 30px 80px -20px rgba(79,61,240,.35), 0 8px 24px rgba(79,61,240,.12);
        }

        /* ---------- Left brand panel ---------- */
        .brand {
            position: relative; overflow: hidden;
            padding: 40px 30px 34px 30px;
            color: #fff;
            display: flex; flex-direction: column;
            background:
                radial-gradient(circle at 70% 45%, rgba(110,100,255,.35) 0%, transparent 55%),
                linear-gradient(170deg, var(--navy-800) 0%, var(--navy-900) 70%, #0a0c33 100%);
        }
        .brand-head { display: flex; align-items: center; gap: 12px; }
        .logo {
            width: 52px; height: 52px; border-radius: 15px; flex: none;
            display: grid; place-items: center;
            font-weight: 800; font-size: 22px; letter-spacing: -.02em; color: #fff;
            background: linear-gradient(145deg, #7b6cf9 0%, #4a37e8 100%);
            box-shadow: 0 10px 28px rgba(91,73,238,.55), inset 0 1px 0 rgba(255,255,255,.35);
        }
        .brand-name { font-size: 24px; white-space: nowrap; font-weight: 700; letter-spacing: -.02em; line-height: 1.1; }
        .brand-name b { color: #8b7cf8; font-weight: 700; }
        .brand-sub { font-size: 11.5px; color: #d6d8f5; margin-top: 6px; white-space: nowrap; }
        .brand-title { margin: 0; }
        .brand-illustration { flex: 1; display: grid; place-items: center; padding: 8px 0; }
        .brand-illustration svg { width: 100%; max-width: 230px; height: auto; filter: drop-shadow(0 20px 40px rgba(80,70,255,.45)); }
        .tagline { font-size: 21px; font-weight: 600; letter-spacing: -.01em; margin: 0; }
        .tagline b { color: #8b7cf8; font-weight: 600; }
        .tagline-sub { margin: 8px 0 0; font-size: 13px; line-height: 1.5; color: #d9dbf6; max-width: 240px; }
        .brand > *:not(.brand-wave) { position: relative; z-index: 1; }
        .brand-wave { z-index: 0; position: absolute; left: 0; right: 0; bottom: 0; height: 90px; opacity: .6; pointer-events: none; }

        /* ---------- Right form panel ---------- */
        .panel { padding: 44px 48px 32px 40px; display: flex; flex-direction: column; justify-content: center; }
        .mobile-brand { display: none; align-items: center; gap: 12px; margin-bottom: 28px; }
        .mobile-brand .logo { width: 48px; height: 48px; border-radius: 14px; font-size: 20px; }
        .mobile-brand span { font-size: 22px; font-weight: 700; letter-spacing: -.02em; }
        .mobile-brand span b { color: var(--indigo-500); font-weight: 700; }

        h1 { margin: 0; font-size: 32px; font-weight: 800; letter-spacing: -.03em; line-height: 1.1; color: #0e0f2e; }
        .subtitle { margin: 6px 0 0; font-size: 15px; color: var(--muted); }
        .accent-line { width: 64px; height: 3px; border-radius: 3px; margin: 16px 0 26px; background: linear-gradient(90deg, var(--indigo-600), #a49af9); }

        .field { margin-bottom: 14px; }
        .field label { display: flex; align-items: center; gap: 8px; font-size: 13.5px; font-weight: 500; color: var(--ink); margin-bottom: 7px; }
        .field label svg { width: 17px; height: 17px; color: #1c1d44; }
        .input-wrap { position: relative; }
        .input {
            width: 100%; height: 44px; padding: 0 16px;
            font: inherit; font-size: 14px; color: var(--ink);
            background: rgba(255,255,255,.85);
            border: 1.5px solid var(--line); border-radius: 11px;
            transition: border-color .15s, box-shadow .15s;
        }
        .input::placeholder { color: #8f90bb; }
        .input:focus { outline: none; border-color: var(--indigo-500); box-shadow: 0 0 0 4px rgba(109,92,246,.18); }
        .input.is-invalid { border-color: var(--danger); }
        .input.has-toggle { padding-right: 46px; }
        .toggle-pw {
            position: absolute; top: 50%; right: 8px; transform: translateY(-50%);
            width: 32px; height: 32px; border: 0; background: transparent; border-radius: 10px;
            display: grid; place-items: center; color: #5e5f8f; cursor: pointer;
        }
        .toggle-pw:hover { color: var(--indigo-600); }
        .toggle-pw:focus-visible { outline: 2px solid var(--indigo-500); outline-offset: 2px; }
        .toggle-pw svg { width: 19px; height: 19px; }
        .toggle-pw .eye-open { display: none; }
        .toggle-pw[aria-pressed="true"] .eye-open { display: block; }
        .toggle-pw[aria-pressed="true"] .eye-closed { display: none; }
        .error { margin: 8px 2px 0; font-size: 13.5px; color: var(--danger); }
        .status { margin: 0 0 20px; padding: 12px 16px; border-radius: 12px; font-size: 14px; background: #ecebff; color: #3f2fd1; }

        .row { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 2px 0 20px; }
        .check { display: flex; align-items: center; gap: 10px; font-size: 13.5px; cursor: pointer; user-select: none; }
        .check input { position: absolute; opacity: 0; width: 0; height: 0; }
        .box {
            width: 19px; height: 19px; border-radius: 5px; flex: none;
            display: grid; place-items: center; background: #fff; border: 1.5px solid #b9bce6; transition: .15s;
        }
        .box svg { width: 12px; height: 12px; color: #fff; opacity: 0; transform: scale(.6); transition: .15s; }
        .check input:checked + .box { background: var(--indigo-600); border-color: var(--indigo-600); }
        .check input:checked + .box svg { opacity: 1; transform: scale(1); }
        .check input:focus-visible + .box { box-shadow: 0 0 0 4px rgba(109,92,246,.25); }
        .link { color: var(--indigo-600); font-size: 13.5px; text-decoration: none; font-weight: 500; }
        .link:hover { text-decoration: underline; }

        .btn {
            width: 100%; height: 46px; border-radius: 999px; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 10px;
            font: inherit; font-size: 15px; font-weight: 600;
            transition: transform .12s, box-shadow .2s, background .2s;
        }
        .btn svg { width: 19px; height: 19px; }
        .btn:focus-visible { outline: 3px solid rgba(109,92,246,.45); outline-offset: 3px; }
        .btn-primary {
            border: 0; color: #fff;
            background: linear-gradient(90deg, #5a46f0 0%, #3b2cc9 100%);
            box-shadow: 0 12px 28px -8px rgba(79,61,240,.65);
        }
        .btn-primary:hover { box-shadow: 0 16px 34px -8px rgba(79,61,240,.8); }
        .btn-primary:active { transform: translateY(1px); }
        .btn-outline { height: 42px; font-size: 13.5px; font-weight: 600; color: var(--ink); background: rgba(255,255,255,.7); border: 1.5px solid #b9bce6; }
        .btn-outline:hover { background: #fff; border-color: var(--indigo-500); }
        .btn-outline svg { width: 17px; height: 17px; color: #2a2b57; }

        .divider { display: flex; align-items: center; gap: 16px; margin: 12px 0; color: #5e5f8f; font-size: 13px; }
        .divider::before, .divider::after { content: ''; flex: 1; height: 1px; background: linear-gradient(90deg, transparent, #cfd2ee); }
        .divider::after { transform: scaleX(-1); }

        .notice { display: flex; align-items: center; justify-content: center; gap: 10px; margin: 16px 0 0; font-size: 11.5px; color: #55567f; text-align: center; }
        .notice svg { width: 17px; height: 17px; flex: none; color: #6f70a0; }

        /* ---------- Responsive ---------- */
        @media (max-width: 860px) {
            .af-page .af-card { grid-template-columns: minmax(0, 1fr); width: min(520px, calc(100vw - 40px)); }
            .brand { display: none; }
            .mobile-brand { display: flex; }
            .panel { padding: 40px 28px 32px; }
            h1 { font-size: 34px; }
            .subtitle { font-size: 17px; }
            .dots, .bg-band-l { display: none; }
        }
        @media (max-width: 400px) {
            .row { flex-direction: column; align-items: flex-start; }
        }
        @media (prefers-reduced-motion: reduce) {
            * { transition: none !important; }
        }
    </style>
</head>
<body>

    {{-- Decorative background --}}
    <div class="bg-shape bg-arc-tl" aria-hidden="true"></div>
    <div class="bg-shape bg-band-l" aria-hidden="true"></div>
    <div class="bg-shape bg-building" aria-hidden="true"></div>
    <div class="bg-shape bg-plant" aria-hidden="true"></div>
    <div class="bg-shape bg-corner-br" aria-hidden="true"></div>
    <div class="dots" aria-hidden="true"><span></span><span></span><span></span></div>

    <div class="af-page">
    <div class="card af-card">

        {{-- ============ Left: brand panel ============ --}}
        <aside class="brand" aria-hidden="true">
            <div class="brand-head">
                <div class="logo">AF</div>
                <div>
                    <div class="brand-name">Attend<b>Flow</b></div>
                    <div class="brand-sub">Smart Office Attendance &amp; Payroll</div>
                </div>
            </div>

            <div class="brand-illustration">
                {{-- Glass calendar + clock illustration --}}
                <svg viewBox="0 0 320 280" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="glass" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0" stop-color="#9fa8ff" stop-opacity=".75"/>
                            <stop offset="1" stop-color="#4b4fd8" stop-opacity=".45"/>
                        </linearGradient>
                        <linearGradient id="glassTop" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#c3c9ff" stop-opacity=".85"/>
                            <stop offset="1" stop-color="#7f87f5" stop-opacity=".55"/>
                        </linearGradient>
                        <radialGradient id="clockFace" cx=".4" cy=".35" r=".8">
                            <stop offset="0" stop-color="#b9bfff" stop-opacity=".75"/>
                            <stop offset="1" stop-color="#3d40c8" stop-opacity=".55"/>
                        </radialGradient>
                        <linearGradient id="rim" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0" stop-color="#ffffff" stop-opacity=".95"/>
                            <stop offset="1" stop-color="#8d94ff" stop-opacity=".5"/>
                        </linearGradient>
                    </defs>
                    <ellipse cx="160" cy="258" rx="130" ry="14" fill="#5b5cff" opacity=".25"/>
                    <g transform="rotate(-6 110 120)">
                        <rect x="38" y="52" width="150" height="150" rx="22" fill="url(#glass)" stroke="url(#rim)" stroke-width="2"/>
                        <path d="M38 74a22 22 0 0 1 22-22h106a22 22 0 0 1 22 22v28H38z" fill="url(#glassTop)" stroke="url(#rim)" stroke-width="2"/>
                        <rect x="64" y="30" width="14" height="40" rx="7" fill="none" stroke="url(#rim)" stroke-width="3"/>
                        <rect x="146" y="30" width="14" height="40" rx="7" fill="none" stroke="url(#rim)" stroke-width="3"/>
                        <rect x="60" y="120" width="52" height="8" rx="4" fill="#d6dbff" opacity=".8"/>
                        <rect x="60" y="150" width="52" height="8" rx="4" fill="#d6dbff" opacity=".65"/>
                    </g>
                    <circle cx="212" cy="162" r="72" fill="url(#clockFace)" stroke="url(#rim)" stroke-width="5"/>
                    <circle cx="212" cy="162" r="60" fill="none" stroke="#c9ceff" stroke-opacity=".5" stroke-width="1.5"/>
                    <g stroke="#e5e8ff" stroke-opacity=".8" stroke-width="2" stroke-linecap="round">
                        <path d="M212 108v6M212 210v6M158 162h6M260 162h6"/>
                    </g>
                    <path d="M188 164l17 17 32-36" stroke="#fff" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>

            <div>
                <p class="tagline">Track. Manage. <b>Grow.</b></p>
                <p class="tagline-sub">A smarter way to manage attendance and payroll for your team.</p>
            </div>

            <svg class="brand-wave" viewBox="0 0 400 90" preserveAspectRatio="none" fill="none">
                <path d="M0 70C70 20 150 15 220 45s130 40 180 10" stroke="#6d6ff5" stroke-width="2"/>
            </svg>
        </aside>

        {{-- ============ Right: form ============ --}}
        <section class="panel">
            <div class="mobile-brand">
                <div class="logo">AF</div>
                <span>Attend<b>Flow</b></span>
            </div>

            <h1>Welcome Back!</h1>
            <p class="subtitle">Sign in to your {{ config('app.name') }} account</p>
            <div class="accent-line"></div>

            @if (session('status'))
                <div class="status" role="status">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}" novalidate>
                @csrf

                <div class="field">
                    <label for="email">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m3.5 7 8.5 6 8.5-6"/></svg>
                        Email Address
                    </label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}"
                           class="input @error('email') is-invalid @enderror"
                           placeholder="Enter your email address"
                           autocomplete="email" required autofocus>
                    @error('email') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="password">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4.5" y="10.5" width="15" height="10" rx="2.5"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/></svg>
                        Password
                    </label>
                    <div class="input-wrap">
                        <input id="password" type="password" name="password"
                               class="input has-toggle @error('password') is-invalid @enderror"
                               placeholder="Enter your password"
                               autocomplete="current-password" required>
                        <button type="button" class="toggle-pw" id="togglePw" aria-label="Show password" aria-pressed="false">
                            <svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18"/><path d="M10.6 6.1A9.8 9.8 0 0 1 12 6c5 0 8.5 4 9.5 6a12.5 12.5 0 0 1-2.6 3.3M6.7 7.7A12.6 12.6 0 0 0 2.5 12c1 2 4.5 6 9.5 6 1.5 0 2.9-.4 4.1-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                            <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 12C3.5 10 7 6 12 6s8.5 4 9.5 6c-1 2-4.5 6-9.5 6s-8.5-4-9.5-6z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    @error('password') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="row">
                    <label class="check">
                        <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                        <span class="box"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg></span>
                        Remember me
                    </label>
                    <a href="{{ route('password.request') }}" class="link">Forgot password?</a>
                </div>

                <button type="submit" class="btn btn-primary">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4"/><path d="M4 12h11"/><path d="m11 8 4 4-4 4"/></svg>
                    Sign In
                </button>

                <div class="divider">or</div>

                {{-- Public QR scanner kiosk — works with a kiosk device token or an admin/CEO login --}}
                <a href="{{ route('scanner.kiosk') }}" class="btn btn-outline">
                    <svg viewBox="0 0 24 24" fill="currentColor"><path d="M3 4h2v2H3V4zm4 0h14v2H7V4zM3 11h2v2H3v-2zm4 0h14v2H7v-2zM3 18h2v2H3v-2zm4 0h14v2H7v-2z"/></svg>
                    Secure Access
                </a>
            </form>

            <p class="notice">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 5 5.6v5.7c0 4.4 3 8 7 9.7 4-1.7 7-5.3 7-9.7V5.6L12 3z"/><path d="m9 12 2.2 2.2L15.5 10"/></svg>
                Authorized personnel only. All activity is logged.
            </p>
        </section>
    </div>
    </div>

    <script>
        (function () {
            var btn = document.getElementById('togglePw');
            var input = document.getElementById('password');
            if (!btn || !input) return;
            btn.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            });
        })();
    </script>
</body>
</html>