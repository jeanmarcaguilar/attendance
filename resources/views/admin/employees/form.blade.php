@extends('layouts.app')
@section('title', $employee->exists ? 'Edit Employee' : 'New Employee')
@section('breadcrumb')<a href="{{ route('admin.employees.index') }}" class="text-sm text-slate-500 hover:underline">Employees</a><span class="text-sm text-slate-400 mx-1">/</span><span class="text-sm font-semibold text-slate-900">{{ $employee->exists ? 'Edit '.$employee->full_name : 'New Employee' }}</span>@endsection
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $employee->exists ? route('admin.employees.update', $employee) : route('admin.employees.store') }}" class="space-y-6">
    @csrf @if($employee->exists) @method('PUT') @endif

    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h3 class="font-semibold text-slate-900 mb-4">Personal Information</h3>
        <div class="grid md:grid-cols-3 gap-4">
            <div><label class="block text-sm font-medium mb-1">First Name *</label><input name="first_name" value="{{ old('first_name', $employee->first_name) }}" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
            <div><label class="block text-sm font-medium mb-1">Middle Name</label><input name="middle_name" value="{{ old('middle_name', $employee->middle_name) }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
            <div><label class="block text-sm font-medium mb-1">Last Name *</label><input name="last_name" value="{{ old('last_name', $employee->last_name) }}" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
            <div><label class="block text-sm font-medium mb-1">Email</label><input type="email" name="email" value="{{ old('email', $employee->email) }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
            <div><label class="block text-sm font-medium mb-1">Phone</label><input name="phone" value="{{ old('phone', $employee->phone) }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
            <div><label class="block text-sm font-medium mb-1">Photo</label><input type="file" name="photo" accept="image/*" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
            <div class="md:col-span-3"><label class="block text-sm font-medium mb-1">Address</label><input name="address" value="{{ old('address', $employee->address) }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h3 class="font-semibold text-slate-900 mb-4">Employment & Compensation</h3>
        <div class="grid md:grid-cols-3 gap-4">
            <div><label class="block text-sm font-medium mb-1">Department</label>
                <select name="department_id" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"><option value="">—</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(old('department_id',$employee->department_id)==$d->id)>{{ $d->name }}</option>@endforeach</select></div>
            <div><label class="block text-sm font-medium mb-1">Position</label>
                <select name="position_id" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"><option value="">—</option>@foreach($positions as $p)<option value="{{ $p->id }}" @selected(old('position_id',$employee->position_id)==$p->id)>{{ $p->title }}</option>@endforeach</select></div>
            <div><label class="block text-sm font-medium mb-1">Work Schedule</label>
                <select name="work_schedule_id" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"><option value="">—</option>@foreach($schedules as $s)<option value="{{ $s->id }}" @selected(old('work_schedule_id',$employee->work_schedule_id)==$s->id)>{{ $s->name }} ({{ substr($s->start_time,0,5) }}–{{ substr($s->end_time,0,5) }})</option>@endforeach</select></div>
            <div><label class="block text-sm font-medium mb-1">Employment Type *</label>
                <select name="employment_type" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2">@foreach(['regular','probationary','contractual','part_time'] as $t)<option value="{{ $t }}" @selected(old('employment_type',$employee->employment_type??'regular')===$t)>{{ ucfirst(str_replace('_',' ',$t)) }}</option>@endforeach</select></div>
            <div><label class="block text-sm font-medium mb-1">Hire Date</label><input type="date" name="hire_date" value="{{ old('hire_date', $employee->hire_date?->toDateString()) }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
            <div><label class="block text-sm font-medium mb-1">Status *</label>
                <select name="employment_status" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2">@foreach(['active','inactive','resigned','terminated'] as $s)<option value="{{ $s }}" @selected(old('employment_status',$employee->employment_status??'active')===$s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
            <div><label class="block text-sm font-medium mb-1">Salary Type *</label>
                <select name="salary_type" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2">@foreach(['monthly','daily','hourly'] as $t)<option value="{{ $t }}" @selected(old('salary_type',$employee->salary_type??'monthly')===$t)>{{ ucfirst($t) }}</option>@endforeach</select></div>
            <div><label class="block text-sm font-medium mb-1">Salary Rate (₱) *</label><input type="number" step="0.01" name="salary_rate" value="{{ old('salary_rate', $employee->salary_rate) }}" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
            <div><label class="block text-sm font-medium mb-1">Daily Rate (₱, optional)</label><input type="number" step="0.01" name="daily_rate" value="{{ old('daily_rate', $employee->daily_rate) }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h3 class="font-semibold text-slate-900 mb-4">Government IDs & Emergency Contact</h3>
        <div class="grid md:grid-cols-4 gap-4">
            <div><label class="block text-sm font-medium mb-1">SSS No.</label><input name="sss_number" value="{{ old('sss_number', $employee->sss_number) }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
            <div><label class="block text-sm font-medium mb-1">PhilHealth No.</label><input name="philhealth_number" value="{{ old('philhealth_number', $employee->philhealth_number) }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
            <div><label class="block text-sm font-medium mb-1">Pag-IBIG No.</label><input name="pagibig_number" value="{{ old('pagibig_number', $employee->pagibig_number) }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
            <div><label class="block text-sm font-medium mb-1">TIN</label><input name="tin" value="{{ old('tin', $employee->tin) }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
            <div><label class="block text-sm font-medium mb-1">Emergency Contact</label><input name="emergency_contact_name" value="{{ old('emergency_contact_name', $employee->emergency_contact_name) }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
            <div><label class="block text-sm font-medium mb-1">Emergency Phone</label><input name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $employee->emergency_contact_phone) }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6" x-data="{ acct: {{ old('create_account', $employee->exists && $employee->user_id ? '0' : '0') }} }">
        <h3 class="font-semibold text-slate-900 mb-4">System Access</h3>
        <div class="space-y-4">
            @if($employee->exists && $employee->user)
                <p class="text-sm text-slate-600">Linked account: <span class="font-medium">{{ $employee->user->email }}</span> ({{ $employee->user->is_active ? 'active' : 'inactive' }})</p>
            @endif
            @if($employee->exists && $employee->user)
                <div>
                    <label class="block text-sm font-medium mb-1">Login Email (account)</label>
                    <input type="email" name="account_email" value="{{ old('account_email', $employee->user->email) }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2">
                    <p class="text-xs text-slate-400 mt-1">This is the email the employee uses to log in.</p>
                </div>
            @endif
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="create_account" value="1" x-model="acct" class="rounded border-slate-300"> {{ $employee->exists ? 'Create / link a portal account' : 'Create portal login account' }}</label>
            <div x-show="acct" class="grid md:grid-cols-3 gap-4">
                <div><label class="block text-sm font-medium mb-1">Account Email</label><input type="email" name="account_email" value="{{ old('account_email', $employee->email) }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
                <div><label class="block text-sm font-medium mb-1">Password</label><input type="password" name="account_password" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
                <div><label class="block text-sm font-medium mb-1">Confirm Password</label><input type="password" name="account_password_confirmation" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
            </div>
            @if($employee->exists)
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="regenerate_qr" value="1" class="rounded border-slate-300"> Regenerate QR code (revokes current)</label>
            @endif
        </div>
    </div>

    <div class="flex gap-3">
        <button class="bg-indigo-600 text-white px-6 py-2.5 rounded-lg text-sm font-semibold hover:bg-indigo-700">{{ $employee->exists ? 'Save Changes' : 'Register Employee' }}</button>
        <a href="{{ route('admin.employees.index') }}" class="border border-slate-300 text-slate-700 px-6 py-2.5 rounded-lg text-sm">Cancel</a>
    </div>
</form>
@endsection
