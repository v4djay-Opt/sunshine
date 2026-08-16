<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserRole;
use App\Models\Campaign;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebDashboardController
{
    public function __invoke(Request $request): View
    {
        $campaigns = Campaign::query()
            ->with([
                'project:id,name',
                'metaAdAccount:id,name',
                'latestBillingSetting',
            ])
            ->orderBy('name')
            ->paginate(20);

        return view('admin.dashboard', [
            'campaigns' => $campaigns,
            'clients' => Project::query()->withCount('campaigns')->orderBy('name')->get(['id', 'name', 'client_name']),
            'canAdjust' => $request->user()->role === UserRole::Admin,
        ]);
    }
}
