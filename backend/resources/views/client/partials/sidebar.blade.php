<aside class="sidebar client-sidebar">
    <a class="brand" href="{{ route('client.portal') }}">
        <span class="brand-mark"><i data-lucide="chart-no-axes-combined"></i></span>
        <span>{{ $client->client_name ?: $client->name }}</span>
    </a>
    <nav class="nav-list" aria-label="Client navigation">
        <a class="nav-item {{ $activeClientNav === 'dashboard' ? 'active' : '' }}" href="{{ route('client.portal') }}"><i data-lucide="layout-dashboard"></i><span>Dashboard</span></a>
        <a class="nav-item {{ $activeClientNav === 'recharges' ? 'active' : '' }}" href="{{ route('client.recharges') }}"><i data-lucide="wallet-cards"></i><span>Recharge history</span></a>
    </nav>
</aside>
