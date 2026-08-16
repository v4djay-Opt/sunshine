@extends('layouts.admin')
@section('title', 'Add recharge | Master Admin')
@section('content')
<header class="page-head"><div><h1>Add recharge</h1><p>Add balance to a selected client account.</p></div></header>
<section class="form-panel"><form method="POST" id="recharge-form">@csrf<input type="hidden" name="payment_date" value="{{ now()->toDateString() }}"><div class="form-grid"><label class="field"><span>Client</span><select id="client" required><option value="">Select client</option>@foreach($clients as $client)<option value="{{ $client->id }}">{{ $client->client_name ?: $client->name }}</option>@endforeach</select></label><label class="field"><span>Recharge amount</span><input type="number" name="amount" min="0.01" step="0.01" required></label></div><div class="form-actions"><button class="button button-primary" type="submit"><i data-lucide="plus"></i> Add recharge</button></div></form></section>
<script>document.getElementById('recharge-form').addEventListener('submit', function () { const client = document.getElementById('client').value; this.action = '/admin/clients/' + client + '/recharges'; });</script>
@endsection
