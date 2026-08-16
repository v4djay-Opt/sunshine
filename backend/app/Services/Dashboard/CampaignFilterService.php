<?php

namespace App\Services\Dashboard;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class CampaignFilterService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Campaign>
     */
    public function query(array $filters, ?User $user = null): Builder
    {
        return Campaign::query()
            ->when($user?->role->value === 'client', fn (Builder $query): Builder => $query->where('project_id', $user->project_id))
            ->when(
                $filters['search'] ?? null,
                fn (Builder $query, string $search): Builder => $query
                    ->where('name', 'like', '%'.$this->escapeLike($search).'%'),
            )
            ->when(
                $filters['status'] ?? null,
                fn (Builder $query, string $status): Builder => $query
                    ->where('status', strtoupper($status)),
            )
            ->when(
                $filters['project_id'] ?? null,
                fn (Builder $query, int $projectId): Builder => $query
                    ->where('project_id', $projectId),
            )
            ->when(
                $filters['meta_ad_account_id'] ?? null,
                fn (Builder $query, int $accountId): Builder => $query
                    ->where('meta_ad_account_id', $accountId),
            );
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}
