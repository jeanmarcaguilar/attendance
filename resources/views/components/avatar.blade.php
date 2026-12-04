@props(['user' => null, 'class' => 'w-9 h-9 text-sm', 'size' => null])
@php
    $user = $user ?? auth()->user();
    $employee = $user?->employee;
    $photo = $user?->avatar_path ?: $employee?->photo_path;
    // ?v= makes the browser load the new picture right after it is changed
    $version = $user?->updated_at?->timestamp ?? $employee?->updated_at?->timestamp ?? time();
    $photoUrl = $photo ? \Illuminate\Support\Facades\Storage::disk('public')->url($photo).'?v='.$version : null;

    $first = $employee?->first_name;
    $last = $employee?->last_name;
    if ($first && $last) {
        $initials = mb_substr($first, 0, 1).mb_substr($last, 0, 1);
        $name = $first.' '.$last;
    } else {
        $name = trim($user?->name ?? 'User');
        $parts = preg_split('/\s+/', $name);
        $initials = mb_substr($parts[0] ?? 'U', 0, 1).(count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '');
    }
    $initials = mb_strtoupper($initials);

    // Optional fixed pixel size (e.g. size="96") that does not depend on Tailwind classes
    $style = $size ? "width:{$size}px;height:{$size}px;min-width:{$size}px;flex:none;font-size:".round($size * 0.36)."px;" : '';
    $cls = $size ? '' : $class;
@endphp
@if($photoUrl)
    <img src="{{ $photoUrl }}" alt="{{ $name }}" style="{{ $style }}border-radius:9999px;object-fit:cover;" {{ $attributes->merge(['class' => trim($cls.' rounded-full object-cover shrink-0')]) }}>
@else
    <div style="{{ $style }}border-radius:9999px;background:#e0e7ff;color:#4338ca;font-weight:700;display:flex;align-items:center;justify-content:center;" {{ $attributes->merge(['class' => trim($cls.' rounded-full bg-indigo-100 text-indigo-700 font-bold flex items-center justify-center shrink-0')]) }}>{{ $initials }}</div>
@endif