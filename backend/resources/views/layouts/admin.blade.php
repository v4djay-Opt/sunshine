<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Meta Ads Billing')</title>
    <link rel="stylesheet" href="{{ asset('admin.css') }}">
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand" href="{{ route('admin.dashboard') }}">
                <span class="brand-mark"><i data-lucide="chart-no-axes-combined"></i></span>
                    <span>Master Admin</span>
            </a>
            <nav class="nav-list" aria-label="Primary navigation">
                <a class="nav-item active" href="{{ route('admin.dashboard') }}">
                    <i data-lucide="layout-dashboard"></i><span>Dashboard</span>
                </a>
                <a class="nav-item" href="{{ route('admin.campaigns.index') }}"><i data-lucide="list"></i><span>Campaigns</span></a>
                <a class="nav-item" href="{{ route('admin.clients.index') }}">
                    <i data-lucide="wallet-cards"></i><span>Client accounts</span>
                </a>
                <a class="nav-item" href="{{ route('admin.recharges.create') }}"><i data-lucide="circle-plus"></i><span>Add recharge</span></a>
                <a class="nav-item" href="{{ route('admin.facebook.edit') }}"><i data-lucide="key-round"></i><span>Facebook connection</span></a>
                <a class="nav-item" href="{{ route('admin.system-reset.edit') }}"><i data-lucide="rotate-ccw"></i><span>System reset</span></a>
            </nav>
            <div class="sidebar-footer">
                <div>
                    <div class="user-name">{{ auth()->user()->name }}</div>
                    <div class="user-role">{{ str_replace('_', ' ', auth()->user()->role->value) }}</div>
                </div>
                <form class="logout-form" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="logout-button" type="submit">Sign out</button>
                </form>
            </div>
        </aside>
        <main class="content">
            @if (session('status'))
                <div class="flash" role="status">{{ session('status') }}</div>
            @endif
            @yield('content')
        </main>
    </div>
    <script src="https://unpkg.com/lucide@latest" defer></script>
    <script defer>window.addEventListener('DOMContentLoaded', () => window.lucide?.createIcons());</script>
</body>
</html>
