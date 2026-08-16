@extends('layouts.admin')

@section('title', 'Adjust CPL | Meta Ads Billing')

@section('content')
    <header class="page-head"><div><h1>Adjust CPL</h1><p>{{ $campaign->name }}</p></div><a class="button button-secondary" href="{{ route('admin.dashboard') }}"><i data-lucide="arrow-left"></i> Campaigns</a></header>
    @if ($errors->any())<div class="alert" role="alert">{{ $errors->first() }}</div>@endif
    <section class="form-panel"><div class="campaign-context"><strong>{{ $campaign->name }}</strong><span class="muted">{{ $campaign->project->name }} | {{ $campaign->metaAdAccount->name }}</span></div>
        <form method="POST" action="{{ route('admin.campaigns.billing.update', $campaign) }}">@csrf @method('PUT')
            <input type="hidden" name="gst_percentage" value="18.00"><input type="hidden" name="previous_balance" value="0.00"><input type="hidden" name="additional_charges" value="0.00"><input type="hidden" name="discount" value="0.00"><input type="hidden" name="date_from" value="{{ now()->toDateString() }}"><input type="hidden" name="date_to" value="{{ now()->toDateString() }}">
            <div class="form-grid"><label class="field"><span>Custom amount per lead</span><input type="number" name="custom_amount_per_lead" min="0" step="0.01" value="{{ old('custom_amount_per_lead', $draft['custom_amount_per_lead']) }}" required></label></div>
            <div class="form-actions"><button class="button button-primary" type="submit"><i data-lucide="save"></i> Save CPL adjustment</button></div>
        </form>
    </section>
@endsection
