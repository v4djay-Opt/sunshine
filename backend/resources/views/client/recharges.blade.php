<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Recharge history | {{ $client->client_name ?: $client->name }}</title><link rel="stylesheet" href="{{ asset('admin.css') }}"></head>
<body>
<div class="app-shell">
    @include('client.partials.sidebar', ['activeClientNav' => 'recharges'])
    <main class="content"><div class="client-portal-shell">
        <header class="client-portal-topbar"><strong class="client-portal-label">{{ $client->client_name ?: $client->name }}</strong><form method="POST" action="{{ route('logout') }}">@csrf<button class="button button-secondary" type="submit"><i data-lucide="log-out"></i> Sign out</button></form></header>
        <section class="client-portal-intro">
            <div><p class="eyebrow">{{ $client->client_name ?: $client->name }}</p><h1>Recharge history</h1><p>{{ $range->from->format('d M') }} to {{ $range->to->format('d M Y') }}</p></div>
            <form class="date-filter" method="GET" data-date-filter>
                <select name="date_filter" aria-label="Date range">
                    @foreach(['today' => 'Today', 'yesterday' => 'Yesterday', 'last_7_days' => 'Last 7 Days', 'this_month' => 'This Month', 'custom' => 'Custom dates'] as $key => $label)<option value="{{ $key }}" @selected($range->filter === $key)>{{ $label }}</option>@endforeach
                </select>
                <div class="date-custom-fields" @if ($range->filter !== 'custom') hidden @endif>
                    <label class="date-picker-field"><span>From</span><input type="date" name="date_from" value="{{ $range->from->toDateString() }}" aria-label="Start date"><i data-lucide="calendar-days"></i></label>
                    <label class="date-picker-field"><span>To</span><input type="date" name="date_to" value="{{ $range->to->toDateString() }}" aria-label="End date"><i data-lucide="calendar-days"></i></label>
                    <button class="button button-secondary" type="submit">Apply</button>
                </div>
            </form>
        </section>
        <section class="recharge-summary-card"><span class="client-summary-icon"><i data-lucide="wallet-cards"></i></span><span>Active recharge total</span><strong>INR {{ number_format((float) $total, 2) }}</strong><small>For selected period</small></section>
        <section class="table-panel client-portal-table"><div class="table-scroll"><table class="data-table recharge-history-table"><thead><tr><th>Date</th><th>Amount</th><th>Payment mode</th><th>Reference</th><th>Status</th></tr></thead><tbody>@forelse ($recharges as $recharge)<tr><td>{{ $recharge->payment_date->format('d M Y') }}</td><td>INR {{ number_format((float) $recharge->amount, 2) }}</td><td>{{ $recharge->payment_mode ?: '—' }}</td><td>{{ $recharge->reference_number ?: '—' }}</td><td><span class="tag {{ $recharge->status === 'active' ? 'tag-active' : 'tag-paused' }}">{{ ucfirst($recharge->status) }}</span></td></tr>@empty<tr><td colspan="5" class="empty-row">No recharge entries for this period.</td></tr>@endforelse</tbody></table></div></section>
    </div></main>
</div>
<script src="https://unpkg.com/lucide@latest" defer></script><script defer>window.addEventListener('DOMContentLoaded', () => { window.lucide?.createIcons(); document.querySelectorAll('[data-date-filter]').forEach((form) => { const select = form.querySelector('select[name="date_filter"]'); const customFields = form.querySelector('.date-custom-fields'); select.addEventListener('change', () => { if (select.value === 'custom') { customFields.hidden = false; return; } form.submit(); }); }); });</script>
</body>
</html>
