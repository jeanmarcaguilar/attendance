<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
<script src="https://cdn.tailwindcss.com"></script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  body { font-family: 'Inter', system-ui, sans-serif; }
  [x-cloak] { display: none !important; }
  .sidebar-link.active { background: #eef2ff; color: #3730a3; border-right: 3px solid #4f46e5; }
</style>
</head>
<body class="bg-slate-100 text-slate-800 antialiased">
@php
    $user = auth()->user();
    $role = $user?->hasRole('ceo') ? 'ceo' : ($user?->hasRole('admin') ? 'admin' : 'employee');
    $unread = $user?->unreadNotifications->count() ?? 0;
@endphp
<div x-data="{ sidebarOpen: false }" class="min-h-screen">

    {{-- Mobile overlay --}}
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen=false" class="fixed inset-0 bg-black/40 z-30 lg:hidden"></div>

    @auth
    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 w-64 bg-white border-r border-slate-200 z-40 transform transition-transform lg:translate-x-0"
           :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
        <div class="h-16 flex items-center gap-3 px-5 border-b border-slate-100">
            <div class="w-9 h-9 rounded-lg bg-indigo-600 flex items-center justify-center text-white font-bold">AF</div>
            <div>
                <div class="font-bold text-slate-900 leading-tight">{{ config('app.name') }}</div>
                <div class="text-[11px] text-slate-500 uppercase tracking-wide">{{ ucfirst($role) }} Portal</div>
            </div>
        </div>
        <nav class="p-3 space-y-1 text-sm overflow-y-auto" style="height: calc(100vh - 4rem)">
            @if($role === 'ceo')
                <a href="{{ route('ceo.dashboard') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('ceo.dashboard') ? 'active' : '' }}"><i data-lucide="layout-dashboard" class="w-4 h-4"></i> Executive Dashboard</a>
                <a href="{{ route('ceo.leave.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('ceo.leave.*') ? 'active' : '' }}"><i data-lucide="calendar-days" class="w-4 h-4"></i> Leave Approvals</a>
                <a href="{{ route('ceo.overtime.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('ceo.overtime.*') ? 'active' : '' }}"><i data-lucide="clock" class="w-4 h-4"></i> Overtime</a>
                <a href="{{ route('admin.payroll.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('admin.payroll.*') || request()->routeIs('hr.payroll.*') ? 'active' : '' }}"><i data-lucide="wallet" class="w-4 h-4"></i> Payroll Review</a>
                <a href="{{ route('ceo.admins.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('ceo.admins.*') ? 'active' : '' }}"><i data-lucide="users" class="w-4 h-4"></i> Admin Accounts</a>
                <a href="{{ route('admin.reports.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}"><i data-lucide="bar-chart-3" class="w-4 h-4"></i> Reports</a>
                <a href="{{ route('admin.attendance.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('admin.attendance.*') ? 'active' : '' }}"><i data-lucide="scan-line" class="w-4 h-4"></i> Attendance</a>
                <a href="{{ route('ceo.audit-logs') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('ceo.audit-logs') ? 'active' : '' }}"><i data-lucide="shield-check" class="w-4 h-4"></i> Audit Logs</a>
                <a href="{{ route('ceo.settings.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('ceo.settings.*') ? 'active' : '' }}"><i data-lucide="settings" class="w-4 h-4"></i> Company Settings</a>
            @elseif($role === 'admin')
                <a href="{{ route('admin.dashboard') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"><i data-lucide="layout-dashboard" class="w-4 h-4"></i> HR Dashboard</a>
                <a href="{{ route('admin.employees.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('admin.employees.*') ? 'active' : '' }}"><i data-lucide="contact" class="w-4 h-4"></i> Employees</a>
                <a href="{{ route('admin.departments.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('admin.departments.*') ? 'active' : '' }}"><i data-lucide="building-2" class="w-4 h-4"></i> Departments</a>
                <a href="{{ route('admin.positions.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('admin.positions.*') ? 'active' : '' }}"><i data-lucide="briefcase" class="w-4 h-4"></i> Positions</a>
                <a href="{{ route('admin.schedules.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('admin.schedules.*') ? 'active' : '' }}"><i data-lucide="calendar-clock" class="w-4 h-4"></i> Work Schedules</a>
                <a href="{{ route('admin.holidays.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('admin.holidays.*') ? 'active' : '' }}"><i data-lucide="palmtree" class="w-4 h-4"></i> Holidays</a>
                <a href="{{ route('admin.leave.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('admin.leave.*') || request()->routeIs('admin.leave-balances') ? 'active' : '' }}"><i data-lucide="calendar-days" class="w-4 h-4"></i> Leave Requests</a>
                <a href="{{ route('admin.overtime.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('admin.overtime.*') ? 'active' : '' }}"><i data-lucide="clock" class="w-4 h-4"></i> Overtime</a>
                <a href="{{ route('admin.attendance.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('admin.attendance.*') ? 'active' : '' }}"><i data-lucide="scan-line" class="w-4 h-4"></i> Attendance</a>
                <a href="{{ route('admin.attendance.events') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('admin.attendance.events') ? 'active' : '' }}"><i data-lucide="qr-code" class="w-4 h-4"></i> Scan Events</a>
                <a href="{{ route('admin.scanner') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('admin.scanner') ? 'active' : '' }}"><i data-lucide="camera" class="w-4 h-4"></i> QR Scanner</a>
                <a href="{{ route('admin.kiosks.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('admin.kiosks.*') ? 'active' : '' }}"><i data-lucide="monitor-smartphone" class="w-4 h-4"></i> Kiosk Devices</a>
                <a href="{{ route('admin.payroll.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('admin.payroll.*') || request()->routeIs('hr.payroll.*') ? 'active' : '' }}"><i data-lucide="wallet" class="w-4 h-4"></i> Payroll</a>
                <a href="{{ route('admin.reports.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}"><i data-lucide="bar-chart-3" class="w-4 h-4"></i> Reports</a>
            @else
                <a href="{{ route('employee.dashboard') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('employee.dashboard') ? 'active' : '' }}"><i data-lucide="home" class="w-4 h-4"></i> My Dashboard</a>
                <a href="{{ route('employee.attendance') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('employee.attendance') ? 'active' : '' }}"><i data-lucide="calendar-check" class="w-4 h-4"></i> My Attendance</a>
                <a href="{{ route('my.qr') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50"><i data-lucide="qr-code" class="w-4 h-4"></i> My QR Code</a>
                <a href="{{ route('employee.leave.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('employee.leave.*') ? 'active' : '' }}"><i data-lucide="calendar-days" class="w-4 h-4"></i> My Leave</a>
                <a href="{{ route('employee.overtime.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('employee.overtime.*') ? 'active' : '' }}"><i data-lucide="clock" class="w-4 h-4"></i> My Overtime</a>
                <a href="{{ route('employee.payslips') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('employee.payslips*') ? 'active' : '' }}"><i data-lucide="file-text" class="w-4 h-4"></i> My Payslips</a>
            @endif
            <div class="pt-4 mt-4 border-t border-slate-100">
                <a href="{{ route('profile.edit') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ request()->routeIs('profile.*') ? 'active' : '' }}"><i data-lucide="user-cog" class="w-4 h-4"></i> Profile & Security</a>
            </div>
        </nav>
    </aside>
    @endauth

    {{-- Main --}}
    <div class="{{ auth()->check() ? "lg:pl-64" : "" }} flex flex-col min-h-screen">
        {{-- Topbar --}}
        @auth
        <header class="h-16 bg-white border-b border-slate-200 flex items-center gap-4 px-4 sm:px-6 sticky top-0 z-20">
            <button @click="sidebarOpen=true" class="lg:hidden p-2 rounded-lg hover:bg-slate-100"><i data-lucide="menu" class="w-5 h-5"></i></button>
            <div class="flex-1">
                @yield('breadcrumb')
            </div>
            <div class="relative" x-data="{ open: false }">
                <a href="{{ route('notifications.index') }}" class="relative p-2 rounded-lg hover:bg-slate-100">
                    <i data-lucide="bell" class="w-5 h-5 text-slate-600"></i>
                    @if($unread > 0)
                        <span class="absolute -top-0.5 -right-0.5 bg-red-500 text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] flex items-center justify-center px-1">{{ $unread > 99 ? '99+' : $unread }}</span>
                    @endif
                </a>
            </div>
            <div class="relative" x-data="{ open: false }">
                <button @click="open=!open" class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-slate-100">
                    <x-avatar :user="$user" class="w-8 h-8 text-sm" />
                    <div class="hidden sm:block text-left">
                        <div class="text-sm font-semibold leading-tight">{{ $user->name }}</div>
                        <div class="text-xs text-slate-500">{{ ucfirst($role) }}</div>
                    </div>
                    <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 hidden sm:block"></i>
                </button>
                <div x-show="open" x-cloak @click.outside="open=false" class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-lg border border-slate-200 py-1 z-50">
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-4 py-2 text-sm hover:bg-slate-50"><i data-lucide="user" class="w-4 h-4"></i> Profile</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="w-full flex items-center gap-2 px-4 py-2 text-sm text-red-600 hover:bg-red-50"><i data-lucide="log-out" class="w-4 h-4"></i> Logout</button>
                    </form>
                </div>
            </div>
        </header>
        @endauth

        <main class="flex-1 p-4 sm:p-6">
            @if(session('success'))
                <div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm flex items-center gap-2">
                    <i data-lucide="check-circle-2" class="w-4 h-4"></i> {{ session('success') }}
                </div>
            @endif
            @if(session('status'))
                <div class="mb-4 bg-blue-50 border border-blue-200 text-blue-800 px-4 py-3 rounded-xl text-sm">{{ session('status') }}</div>
            @endif
            @if($errors->any())
                <div class="mb-4 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl text-sm">
                    <ul class="list-disc list-inside">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
<script>lucide.createIcons();</script>
@yield('scripts')
</body>
</html>
