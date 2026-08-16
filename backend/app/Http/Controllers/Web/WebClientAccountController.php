<?php

namespace App\Http\Controllers\Web;

use App\Domain\Dashboard\DashboardDateRange;
use App\Enums\UserRole;
use App\Models\Campaign;
use App\Models\Project;
use App\Models\User;
use App\Services\CampaignCalculationService;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WebClientAccountController
{
    public function store(Request $request): RedirectResponse
    {
        $values = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'client_name' => ['nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ]);

        $client = Project::query()->create(array_merge($values, ['status' => 'active']));

        return redirect()->route('admin.clients.show', $client)
            ->with('status', 'Client account created. Link campaigns from Meta sync, then adjust their CPL here.');
    }

    public function toggleStatus(Project $project): RedirectResponse
    {
        $project->update(['status' => $project->status === 'active' ? 'paused' : 'active']);

        return back()->with('status', "Client account {$project->status}.");
    }

    public function destroy(Project $project): RedirectResponse
    {
        $project->delete();

        return redirect()->route('admin.clients.index')->with('status', 'Client account and linked data deleted.');
    }

    public function index(CampaignCalculationService $calculationService): View
    {
        $clients = Project::query()->with('campaigns')->orderBy('name')->get()
            ->map(fn (Project $client): array => $this->account($client, $calculationService));

        return view('admin.clients.index', compact('clients'));
    }

    public function show(Project $project, CampaignCalculationService $calculationService): View
    {
        $project->load('campaigns.metaAdAccount');

        return view('admin.clients.show', [
            'client' => $this->account($project, $calculationService),
            'recharges' => $project->payments()->whereNull('campaign_id')->latest('payment_date')->get(),
            'clientUsers' => $project->users()->where('role', UserRole::Client)->get(),
        ]);
    }

    public function updateClientUser(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === UserRole::Client, 404);
        $values = $request->validate(['password' => ['nullable', 'string', 'min:8'], 'is_active' => ['required', 'boolean']]);
        $user->fill(['is_active' => $values['is_active']]);
        if (! empty($values['password'])) {
            $user->password = $values['password'];
        }
        $user->save();

        return back()->with('status', 'Client login updated.');
    }

    public function rechargeForm(): View
    {
        return view('admin.recharges.create', [
            'clients' => Project::query()->orderBy('name')->get(['id', 'name', 'client_name']),
        ]);
    }

    public function createClientUser(Request $request, Project $project): RedirectResponse
    {
        $values = $request->validate(['name' => ['required', 'string', 'max:160'], 'email' => ['required', 'email', 'unique:users,email'], 'password' => ['required', 'string', 'min:8']]);
        if (! $project->client_portal_token) {
            $project->update(['client_portal_token' => Str::random(48)]);
        }
        User::query()->create(array_merge($values, ['role' => UserRole::Client, 'project_id' => $project->id, 'is_active' => true]));

        return back()->with('status', 'Client login created.');
    }

    public function recharge(Request $request, Project $project): RedirectResponse
    {
        $values = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999999.99', 'decimal:0,2'],
            'payment_date' => ['required', 'date_format:Y-m-d'],
            'payment_mode' => ['nullable', 'string', 'max:60'],
            'reference_number' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ]);

        DB::transaction(function () use ($project, $request, $values): void {
            $project->payments()->create(array_merge($values, [
                'campaign_id' => null,
                'status' => 'active',
                'created_by' => $request->user()->id,
            ]));
        });

        return redirect()->route('admin.clients.show', $project)->with('status', 'Client recharge added to the shared account.');
    }

    public function assignCampaign(Request $request, Campaign $campaign): RedirectResponse
    {
        $values = $request->validate(['project_id' => ['required', 'exists:projects,id']]);
        $campaign->update(['project_id' => $values['project_id']]);

        return back()->with('status', 'Campaign assigned to client.');
    }

    /** @return array<string, mixed> */
    private function account(Project $client, CampaignCalculationService $calculationService): array
    {
        $range = new DashboardDateRange(
            'lifetime',
            CarbonImmutable::now()->startOfDay()->subYears(10),
            CarbonImmutable::now()->endOfDay(),
        );
        $totalDue = BigDecimal::zero();
        $campaigns = $client->campaigns->map(function ($campaign) use ($calculationService, $range): array {
            $calculation = $calculationService->calculate($campaign, $range->from, $range->to);

            return [
                'id' => $campaign->id,
                'name' => $campaign->name,
                'status' => $campaign->status,
                'account_name' => $campaign->metaAdAccount?->name,
                'due' => $calculation->totalPayable,
            ];
        });
        foreach ($campaigns as $campaign) {
            $totalDue = $totalDue->plus($campaign['due']);
        }

        $recharged = BigDecimal::zero();
        foreach ($client->payments()->whereNull('campaign_id')->where('status', 'active')->pluck('amount') as $amount) {
            $recharged = $recharged->plus((string) $amount);
        }

        return [
            'model' => $client,
            'name' => $client->client_name ?: $client->name,
            'campaigns' => $campaigns,
            'recharged' => $this->money($recharged),
            'deducted' => $this->money($totalDue),
            'available' => $this->money($recharged->minus($totalDue)),
        ];
    }

    private function money(BigDecimal $value): string
    {
        return (string) $value->toScale(2, RoundingMode::HalfUp);
    }
}
