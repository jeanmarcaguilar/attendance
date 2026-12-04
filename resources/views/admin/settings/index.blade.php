@extends('layouts.app')
@section('title', 'Company Settings')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">Company Settings</span>@endsection
@section('content')
<form method="POST" action="{{ route('ceo.settings.update') }}" class="max-w-3xl space-y-6">
    @csrf @method('PUT')
    @foreach($settings as $group => $items)
        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <h3 class="font-semibold text-slate-900 mb-1 capitalize">{{ $group }}</h3>
            <p class="text-xs text-slate-400 mb-4">Payroll, attendance & company configuration.</p>
            <div class="grid md:grid-cols-2 gap-4">
                @foreach($items as $s)
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">{{ ucwords(str_replace(['.','_'],' ',$s->key)) }}</label>
                        @php $isBool = in_array($s->key, ['payroll.deduct_late','payroll.deduct_undertime']); @endphp
                        @if($isBool)
                            <select name="settings[{{ $s->key }}]" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2">
                                <option value="0" @selected($s->value==='0'||$s->value==='')>Disabled</option>
                                <option value="1" @selected($s->value==='1')>Enabled</option>
                            </select>
                        @else
                            <input name="settings[{{ $s->key }}]" value="{{ $s->value }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2">
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
    <button class="bg-indigo-600 text-white px-6 py-2.5 rounded-lg text-sm font-semibold">Save Settings</button>
</form>
@endsection
