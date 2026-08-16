@extends('layouts.admin')

@section('title', 'Client accounts | Meta Ads Billing')

@section('content')
    <header class="page-head"><div><h1>Client accounts</h1><p>One shared recharge balance across every campaign.</p></div></header>
    @if (auth()->user()->role->value === 'admin')
    <section class="form-panel"><h2>Add client</h2><form method="POST" action="{{ route('admin.clients.store') }}">@csrf<div class="form-grid"><label class="field"><span>Client name</span><input name="name" placeholder="Garvit Infra" required></label><label class="field"><span>Legal name</span><input name="client_name" placeholder="Optional company name"></label><label class="field field-wide"><span>Notes</span><textarea name="notes"></textarea></label></div><div class="form-actions"><button class="button button-primary" type="submit"><i data-lucide="plus"></i> Add client</button></div></form></section>
    @endif
    <section class="table-panel"><div class="table-scroll"><table class="data-table"><thead><tr><th>Client</th><th>Campaigns</th><th>Recharged</th><th>Campaign deductions</th><th>Available</th><th></th></tr></thead><tbody>
    @forelse ($clients as $client)
        <tr><td><strong>{{ $client['name'] }}</strong></td><td>{{ $client['campaigns']->count() }}</td><td>INR {{ number_format((float) $client['recharged'], 2) }}</td><td>INR {{ number_format((float) $client['deducted'], 2) }}</td><td><strong>INR {{ number_format((float) $client['available'], 2) }}</strong></td><td><a class="button button-secondary" href="{{ route('admin.clients.show', $client['model']) }}"><i data-lucide="wallet"></i> Account</a></td></tr>
    @empty<tr><td colspan="6" class="empty-row">No clients found.</td></tr>@endforelse
    </tbody></table></div></section>
@endsection
