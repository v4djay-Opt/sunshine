@extends('layouts.admin')

@section('title', 'System reset | Master Admin')

@section('content')
    <header class="page-head">
        <div>
            <h1>System reset</h1>
            <p>Clear operational data before starting fresh.</p>
        </div>
        <a class="button button-secondary" href="{{ route('admin.dashboard') }}"><i data-lucide="arrow-left"></i> Dashboard</a>
    </header>

    <section class="form-panel reset-panel">
        <div class="reset-warning"><i data-lucide="triangle-alert"></i><div><strong>This cannot be undone.</strong><span>Only use this when you want a completely fresh workspace.</span></div></div>
        <ul class="reset-list">
            <li>Client accounts and their client login accounts</li>
            <li>Campaigns, ad accounts, synced leads and Meta spend</li>
            <li>CPL settings, calculation history and recharge entries</li>
            <li>Saved Facebook credential connections and sync history</li>
        </ul>
        <p class="muted">Master Admin and other internal user accounts will remain available.</p>
        <form method="POST" action="{{ route('admin.system-reset.destroy') }}">
            @csrf
            @method('DELETE')
            <label class="field">
                <span>Type RESET to confirm</span>
                <input name="confirmation" autocomplete="off" required aria-describedby="reset-help">
            </label>
            <p id="reset-help" class="field-error">This action permanently deletes the items listed above.</p>
            <div class="form-actions">
                <button class="button button-danger" type="submit"><i data-lucide="trash-2"></i> Reset system data</button>
            </div>
        </form>
    </section>
@endsection
