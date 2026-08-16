<?php

namespace App\Http\Controllers\Web;

use App\Models\MetaAdAccount;
use App\Models\MetaConnectionSetting;
use App\Services\Meta\MetaSyncService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebMetaConnectionController
{
    public function edit(): View
    {
        return view('admin.meta-connection', ['connections' => MetaConnectionSetting::query()->latest()->get(), 'accounts' => MetaAdAccount::query()->with('metaConnectionSetting')->orderBy('name')->get()]);
    }

    public function mapAccount(Request $request, MetaAdAccount $account): RedirectResponse
    {
        $values = $request->validate(['meta_connection_setting_id' => ['nullable', 'exists:meta_connection_settings,id']]);
        $account->update($values);

        return back()->with('status', 'Ad account connection updated.');
    }

    public function syncNow(Request $request, MetaAdAccount $account, MetaSyncService $sync): RedirectResponse
    {
        $run = $sync->queue($account, CarbonImmutable::today(), CarbonImmutable::today(), 'manual', $request->user());

        return back()->with('status', "Live sync queued for {$account->name} (run {$run->id}).");
    }

    public function update(Request $request): RedirectResponse
    {
        $values = $request->validate(['name' => ['required', 'string', 'max:120'], 'app_id' => ['nullable', 'string', 'max:120'], 'app_secret' => ['nullable', 'string', 'max:1000'], 'access_token' => ['required', 'string', 'max:5000']]);
        MetaConnectionSetting::query()->create(array_merge($values, ['updated_by' => $request->user()->id]));

        return back()->with('status', 'Facebook connection added securely.');
    }
}
