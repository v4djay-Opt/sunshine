@extends('layouts.admin')

@section('title', 'Campaigns | Meta Ads Billing')

@section('content')
    <header class="page-head">
        <div>
            <h1>Campaigns</h1>
            <p>{{ $campaigns->total() }} configured campaigns</p>
        </div>
    </header>

    <section class="client-cards" aria-label="Client accounts">
        @forelse ($clients as $client)
            <a class="client-card" href="{{ route('admin.clients.show', $client) }}">
                <span class="client-card-icon"><i data-lucide="building-2"></i></span>
                <span class="client-card-content">
                    <strong>{{ $client->client_name ?: $client->name }}</strong>
                    <span>{{ $client->campaigns_count }} campaigns</span>
                </span>
                <i class="client-card-arrow" data-lucide="arrow-up-right"></i>
            </a>
        @empty
            <a class="client-card" href="{{ route('admin.clients.index') }}">
                <span class="client-card-icon"><i data-lucide="plus"></i></span>
                <span class="client-card-content"><strong>Add client</strong><span>Create the first client account</span></span>
            </a>
        @endforelse
    </section>

    <section class="table-panel" aria-label="Campaign master settings">
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Campaign</th>
                        <th>Status</th>
                        <th>Custom / lead</th>
                        <th>GST</th>
                        <th>Last sync</th>
                        <th>Client</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($campaigns as $campaign)
                        <tr>
                            <td>
                                <div class="campaign-name">
                                    <span>{{ $campaign->name }}</span>
                                    <span class="subline">{{ $campaign->project->name }} | {{ $campaign->metaAdAccount->name }}</span>
                                </div>
                            </td>
                            <td>
                                <span class="tag {{ $campaign->status === 'ACTIVE' ? 'tag-active' : 'tag-paused' }}">{{ $campaign->status }}</span>
                            </td>
                            <td>INR {{ number_format((float) ($campaign->latestBillingSetting?->custom_amount_per_lead ?? 0), 2) }}</td>
                            <td>{{ number_format((float) ($campaign->latestBillingSetting?->gst_percentage ?? 0), 2) }}%</td>
                            <td>{{ $campaign->last_synced_at?->format('d M, H:i') ?? 'Not synced' }}</td>
                            <td>
                                @if ($canAdjust)
                                    <form class="client-assignment" method="POST" action="{{ route('admin.campaigns.client.update', $campaign) }}">
                                        @csrf
                                        @method('PUT')
                                        <i data-lucide="building-2" aria-hidden="true"></i>
                                        <select name="project_id" aria-label="Assign client for {{ $campaign->name }}" onchange="this.form.submit()">
                                            @foreach ($clients as $client)
                                                <option value="{{ $client->id }}" @selected($client->id === $campaign->project_id)>{{ $client->client_name ?: $client->name }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                @else {{ $campaign->project->name }} @endif
                            </td>
                            <td>
                                @if ($canAdjust)
                                    <a class="button button-secondary" href="{{ route('admin.campaigns.billing.edit', $campaign) }}">
                                        <i data-lucide="sliders-horizontal"></i> Adjust
                                    </a>
                                @else
                                    <span class="muted">Read only</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td class="empty-row" colspan="7">No campaigns found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($campaigns->hasPages())
            <div class="pagination">
                <span>Page {{ $campaigns->currentPage() }} of {{ $campaigns->lastPage() }}</span>
                <span class="pagination-links">
                    @if ($campaigns->onFirstPage())<span>Previous</span>@else<a href="{{ $campaigns->previousPageUrl() }}">Previous</a>@endif
                    @if ($campaigns->hasMorePages())<a href="{{ $campaigns->nextPageUrl() }}">Next</a>@else<span>Next</span>@endif
                </span>
            </div>
        @endif
    </section>
@endsection
