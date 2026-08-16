<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\PaymentIndexRequest;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\Models\Campaign;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function index(PaymentIndexRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $payments = Payment::query()
            ->with(['project:id,name', 'campaign:id,name', 'creator:id,name'])
            ->when(
                isset($validated['project_id']),
                fn ($query) => $query->where('project_id', $validated['project_id']),
            )
            ->when(
                isset($validated['campaign_id']),
                fn ($query) => $query->where('campaign_id', $validated['campaign_id']),
            )
            ->when(
                isset($validated['date_from']),
                fn ($query) => $query->whereDate('payment_date', '>=', $validated['date_from']),
            )
            ->when(
                isset($validated['date_to']),
                fn ($query) => $query->whereDate('payment_date', '<=', $validated['date_to']),
            )
            ->when(
                isset($validated['status']),
                fn ($query) => $query->where('status', $validated['status']),
            )
            ->latest('payment_date')
            ->latest('id')
            ->paginate((int) ($validated['per_page'] ?? 20));

        return $this->success([
            'payments' => $payments->getCollection()
                ->map(fn (Payment $payment): array => $this->paymentData($payment))
                ->values(),
        ], meta: [
            'pagination' => [
                'current_page' => $payments->currentPage(),
                'per_page' => $payments->perPage(),
                'last_page' => $payments->lastPage(),
                'total' => $payments->total(),
            ],
        ]);
    }

    public function store(StorePaymentRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $campaign = isset($validated['campaign_id'])
            ? Campaign::query()->findOrFail($validated['campaign_id'])
            : null;
        $projectId = $validated['project_id'] ?? $campaign?->project_id;

        if ($campaign && isset($validated['project_id']) && $campaign->project_id !== (int) $validated['project_id']) {
            throw ValidationException::withMessages([
                'project_id' => ['The selected project does not own this campaign.'],
            ]);
        }

        $payment = Payment::query()->create([
            'project_id' => $projectId,
            'campaign_id' => $campaign?->id,
            'amount' => $validated['amount'],
            'payment_date' => $validated['payment_date'],
            'payment_mode' => $validated['payment_mode'],
            'reference_number' => $validated['reference_number'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'status' => 'active',
            'created_by' => $request->user()->id,
        ]);
        $payment->load(['project:id,name', 'campaign:id,name', 'creator:id,name']);

        return $this->success(
            $this->paymentData($payment),
            'Payment recorded',
            status: 201,
        );
    }

    public function voidPayment(Payment $payment): JsonResponse
    {
        if ($payment->status !== 'void') {
            $payment->forceFill([
                'status' => 'void',
                'voided_by' => request()->user()->id,
                'voided_at' => now(),
            ])->save();
        }
        $payment->load(['project:id,name', 'campaign:id,name', 'creator:id,name']);

        return $this->success(
            $this->paymentData($payment->refresh()),
            'Payment voided',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentData(Payment $payment): array
    {
        return [
            'id' => $payment->id,
            'project' => $payment->project ? [
                'id' => $payment->project->id,
                'name' => $payment->project->name,
            ] : null,
            'campaign' => $payment->campaign ? [
                'id' => $payment->campaign->id,
                'name' => $payment->campaign->name,
            ] : null,
            'scope' => $payment->campaign_id ? 'campaign' : 'project',
            'amount' => $payment->amount,
            'payment_date' => $payment->payment_date->toDateString(),
            'payment_mode' => $payment->payment_mode,
            'reference_number' => $payment->reference_number,
            'notes' => $payment->notes,
            'status' => $payment->status,
            'created_by' => $payment->creator ? [
                'id' => $payment->creator->id,
                'name' => $payment->creator->name,
            ] : null,
            'created_at' => $payment->created_at?->toISOString(),
            'voided_at' => $payment->voided_at?->toISOString(),
        ];
    }
}
