@extends('layouts.app')
@section('title', 'My Profile')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">My Profile</span>@endsection
@section('content')
<style>
    .pf-wrap { max-width: 1120px; margin: 0 auto; display: grid; grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr); gap: 28px; align-items: start; }
    .pf-stack { display: grid; gap: 28px; }
    .pf-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 18px; padding: 36px; box-shadow: 0 1px 2px rgba(15,23,42,.04); }
    .pf-title { margin: 0; font-size: 22px; font-weight: 700; color: #0f172a; }
    .pf-sub { margin: 6px 0 28px; font-size: 14.5px; color: #64748b; }
    .pf-photo { display: flex; align-items: center; gap: 24px; padding-bottom: 28px; margin-bottom: 28px; border-bottom: 1px solid #f1f5f9; }
    .pf-photo-actions { display: flex; flex-direction: column; gap: 8px; min-width: 0; }
    .pf-hint { font-size: 13px; color: #94a3b8; margin: 0; }
    .pf-file-name { font-size: 13px; color: #475569; margin: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .pf-row { display: grid; gap: 18px; margin-bottom: 18px; }
    .pf-c2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .pf-c3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .pf-label { display: block; margin-bottom: 7px; font-size: 14.5px; font-weight: 500; color: #334155; }
    .pf-opt { color: #94a3b8; font-weight: 400; }
    .pf-input { width: 100%; height: 50px; padding: 0 16px; font: inherit; font-size: 15.5px; color: #0f172a; background: #fff; border: 1px solid #cbd5e1; border-radius: 11px; transition: border-color .15s, box-shadow .15s; }
    .pf-input::placeholder { color: #94a3b8; }
    .pf-input:focus { outline: none; border-color: #6366f1; box-shadow: 0 0 0 4px rgba(99,102,241,.15); }
    .pf-err { margin: 6px 0 0; font-size: 13px; color: #dc2626; }
    .pf-btn { height: 50px; padding: 0 30px; font: inherit; font-size: 15.5px; font-weight: 600; color: #fff; background: #4f46e5; border: 0; border-radius: 11px; cursor: pointer; transition: background .15s; }
    .pf-btn:hover { background: #4338ca; }
    .pf-btn-outline { display: inline-flex; align-items: center; height: 42px; padding: 0 18px; font-size: 14.5px; font-weight: 600; color: #334155; background: #fff; border: 1px solid #cbd5e1; border-radius: 10px; cursor: pointer; width: fit-content; }
    .pf-btn-outline:hover { background: #f8fafc; border-color: #6366f1; color: #4338ca; }
    .pf-account { display: flex; align-items: center; gap: 18px; margin-bottom: 22px; }
    .pf-account-name { margin: 0; font-size: 18px; font-weight: 700; color: #0f172a; }
    .pf-account-email { margin: 2px 0 0; font-size: 14.5px; color: #64748b; word-break: break-all; }
    .pf-meta { display: grid; gap: 10px; font-size: 15px; color: #475569; }
    .pf-meta b { color: #0f172a; font-weight: 600; }
    @media (max-width: 960px) { .pf-wrap { grid-template-columns: minmax(0, 1fr); } }
    @media (max-width: 640px) {
        .pf-card { padding: 24px 20px; }
        .pf-c2, .pf-c3 { grid-template-columns: minmax(0, 1fr); }
        .pf-photo { flex-direction: column; align-items: flex-start; }
    }
</style>

<div class="pf-wrap">
    {{-- ============ Profile information ============ --}}
    <div class="pf-card">
        <h3 class="pf-title">Profile Information</h3>
        <p class="pf-sub">Update your name, contact details and photo.</p>

        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
            @csrf @method('PUT')

            <div class="pf-photo">
                <div id="avatarPreviewWrap"><x-avatar :user="$user" size="112" /></div>
                <img id="avatarPreview" alt="New photo preview" style="display:none;width:112px;height:112px;min-width:112px;border-radius:9999px;object-fit:cover;">
                <div class="pf-photo-actions">
                    <label for="photoInput" class="pf-btn-outline">Change photo</label>
                    <input type="file" name="photo" id="photoInput" accept="image/*" style="display:none">
                    <p class="pf-file-name" id="photoName">No new photo selected</p>
                    <p class="pf-hint">JPG or PNG, up to 2 MB.</p>
                    @error('photo') <p class="pf-err">{{ $message }}</p> @enderror
                </div>
            </div>

            @if($user->employee)
            <div class="pf-row pf-c3">
                <div>
                    <label class="pf-label" for="first_name">First name</label>
                    <input class="pf-input" id="first_name" name="first_name" value="{{ old('first_name', $user->employee?->first_name ?? '') }}" required>
                    @error('first_name') <p class="pf-err">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="pf-label" for="middle_name">Middle name <span class="pf-opt">(optional)</span></label>
                    <input class="pf-input" id="middle_name" name="middle_name" value="{{ old('middle_name', $user->employee?->middle_name ?? '') }}">
                    @error('middle_name') <p class="pf-err">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="pf-label" for="last_name">Last name</label>
                    <input class="pf-input" id="last_name" name="last_name" value="{{ old('last_name', $user->employee?->last_name ?? '') }}" required>
                    @error('last_name') <p class="pf-err">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="pf-row">
                <div>
                    <label class="pf-label" for="phone">Phone number</label>
                    <input class="pf-input" id="phone" name="phone" value="{{ old('phone', $user->employee?->phone ?? '') }}">
                    @error('phone') <p class="pf-err">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="pf-row">
                <div>
                    <label class="pf-label" for="address">Address</label>
                    <input class="pf-input" id="address" name="address" value="{{ old('address', $user->employee?->address ?? '') }}">
                    @error('address') <p class="pf-err">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="pf-row pf-c2">
                <div>
                    <label class="pf-label" for="emergency_contact_name">Emergency contact name</label>
                    <input class="pf-input" id="emergency_contact_name" name="emergency_contact_name" value="{{ old('emergency_contact_name', $user->employee?->emergency_contact_name ?? '') }}">
                    @error('emergency_contact_name') <p class="pf-err">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="pf-label" for="emergency_contact_phone">Emergency contact phone</label>
                    <input class="pf-input" id="emergency_contact_phone" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $user->employee?->emergency_contact_phone ?? '') }}">
                    @error('emergency_contact_phone') <p class="pf-err">{{ $message }}</p> @enderror
                </div>
            </div>
            @else
            <div class="pf-row">
                <div>
                    <label class="pf-label" for="name">Full name</label>
                    <input class="pf-input" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                    @error('name') <p class="pf-err">{{ $message }}</p> @enderror
                </div>
            </div>
            @endif

            <button type="submit" class="pf-btn" style="margin-top:6px">Save Profile</button>
        </form>
    </div>

    <div class="pf-stack">
        {{-- ============ Account ============ --}}
        <div class="pf-card">
            <div class="pf-account">
                <x-avatar :user="$user" size="72" />
                <div style="min-width:0">
                    <p class="pf-account-name">{{ $user->employee?->full_name ?? $user->name }}</p>
                    <p class="pf-account-email">{{ $user->email }}</p>
                </div>
            </div>
            <div class="pf-meta">
                <div>Roles: <b>{{ $user->getRoleNames()->implode(', ') }}</b></div>
                <div>Last login: <b>{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</b></div>
            </div>
        </div>

        {{-- ============ Change password ============ --}}
        <div class="pf-card">
            <h3 class="pf-title">Change Password</h3>
            <p class="pf-sub">Use at least 10 characters with upper and lower case letters and a number.</p>
            <form method="POST" action="{{ route('profile.password') }}">
                @csrf @method('PUT')
                <div class="pf-row">
                    <div>
                        <label class="pf-label" for="current_password">Current password</label>
                        <input class="pf-input" type="password" id="current_password" name="current_password" required autocomplete="current-password">
                        @error('current_password') <p class="pf-err">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="pf-row">
                    <div>
                        <label class="pf-label" for="password">New password</label>
                        <input class="pf-input" type="password" id="password" name="password" required minlength="10" autocomplete="new-password">
                        @error('password') <p class="pf-err">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="pf-row">
                    <div>
                        <label class="pf-label" for="password_confirmation">Confirm new password</label>
                        <input class="pf-input" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
                    </div>
                </div>
                <button type="submit" class="pf-btn" style="margin-top:6px">Update Password</button>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
// Show the chosen photo right away (before saving)
document.getElementById('photoInput')?.addEventListener('change', function () {
    const file = this.files && this.files[0];
    if (!file) return;
    const img = document.getElementById('avatarPreview');
    img.src = URL.createObjectURL(file);
    img.style.display = 'block';
    document.getElementById('avatarPreviewWrap').style.display = 'none';
    document.getElementById('photoName').textContent = file.name;
});
</script>
@endsection