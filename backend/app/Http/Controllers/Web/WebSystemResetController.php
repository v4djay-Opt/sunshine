<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserRole;
use App\Models\CalculationSnapshot;
use App\Models\MetaConnectionSetting;
use App\Models\MetaSyncRun;
use App\Models\Payment;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Laravel\Sanctum\PersonalAccessToken;

class WebSystemResetController
{
    public function edit(): View
    {
        return view('admin.system-reset');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'confirmation' => ['required', 'in:RESET'],
        ], [
            'confirmation.in' => 'Type RESET exactly to confirm.',
        ]);

        DB::transaction(function (): void {
            $clientUsers = User::query()->where('role', UserRole::Client)->get(['id', 'email']);
            $clientUserIds = $clientUsers->pluck('id');
            $clientEmails = $clientUsers->pluck('email');

            PersonalAccessToken::query()
                ->where('tokenable_type', User::class)
                ->whereIn('tokenable_id', $clientUserIds)
                ->delete();
            DB::table('sessions')->whereIn('user_id', $clientUserIds)->delete();
            DB::table('password_reset_tokens')->whereIn('email', $clientEmails)->delete();
            User::query()->whereIn('id', $clientUserIds)->delete();

            CalculationSnapshot::query()->delete();
            Payment::query()->delete();
            MetaSyncRun::query()->delete();
            MetaConnectionSetting::query()->delete();
            Project::query()->delete();
        });

        return redirect()->route('admin.dashboard')->with('status', 'System data reset. Your Master Admin account is unchanged.');
    }
}
