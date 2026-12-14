<?php

namespace App\Services;

use App\Models\BudgetRequest;
use App\Models\Liquidation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LiquidationService
{
    private const TRANSITIONS = [
        'DRAFT' => ['DRAFT', 'FOR REVIEW'],
        'FOR REVIEW' => ['FOR REVIEW', 'LIQUIDATED'],
        'LIQUIDATED' => ['LIQUIDATED', 'FOR REVIEW', 'CLOSED'],
        'CLOSED' => ['CLOSED'],
    ];

    public function recalculate(BudgetRequest $budget, array $overrides = []): Liquidation
    {
        return DB::transaction(fn () => $this->saveLocked($budget->id, $overrides));
    }

    public function allowedStatuses(Liquidation $liquidation): array
    {
        return self::TRANSITIONS[$liquidation->status] ?? ['DRAFT'];
    }

    public function preview(BudgetRequest $budget): Liquidation
    {
        if ($budget->liquidation) {
            return $budget->liquidation;
        }

        $totalBudget = (float) $budget->total_budget;
        $totalDisbursed = (float) $budget->disbursements()->where('status', 'RELEASED')->sum('amount');
        $totalActual = (float) $budget->expenses()->sum('amount');
        $available = $totalDisbursed + (float) $budget->cash_on_hand + (float) $budget->already_paid;

        return new Liquidation([
            'budget_request_id' => $budget->id,
            'total_budget' => $totalBudget,
            'total_disbursed' => $totalDisbursed,
            'total_actual' => $totalActual,
            'additional_releasing' => 0,
            'reimbursement' => max(0, $totalActual - $available),
            'reimbursement_status' => $totalActual > $available ? 'PENDING' : 'NOT REQUIRED',
            'cash_return' => max(0, $available - $totalActual),
            'cash_return_status' => $available > $totalActual ? 'PENDING' : 'NOT REQUIRED',
            'variance' => $totalBudget - $totalActual,
            'status' => 'DRAFT',
        ]);
    }

    public function settle(BudgetRequest $budget, string $type): Liquidation
    {
        return DB::transaction(function () use ($budget, $type) {
            BudgetRequest::whereKey($budget->id)->lockForUpdate()->firstOrFail();
            $liquidation = Liquidation::query()
                ->where('budget_request_id', $budget->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($liquidation->status !== 'LIQUIDATED') {
                throw ValidationException::withMessages([
                    'settlement' => 'Settlement can only be recorded after liquidation approval.',
                ]);
            }

            $fields = match ($type) {
                'reimbursement' => [
                    'amount' => 'reimbursement',
                    'status' => 'reimbursement_status',
                    'complete' => 'PAID',
                    'user' => 'reimbursement_settled_by',
                    'time' => 'reimbursement_settled_at',
                ],
                'cash-return' => [
                    'amount' => 'cash_return',
                    'status' => 'cash_return_status',
                    'complete' => 'RECEIVED',
                    'user' => 'cash_return_settled_by',
                    'time' => 'cash_return_settled_at',
                ],
                default => throw ValidationException::withMessages(['settlement' => 'Unknown settlement type.']),
            };

            if ((float) $liquidation->{$fields['amount']} <= 0 || $liquidation->{$fields['status']} !== 'PENDING') {
                throw ValidationException::withMessages([
                    'settlement' => 'This settlement is not pending.',
                ]);
            }

            $liquidation->update([
                $fields['status'] => $fields['complete'],
                $fields['user'] => auth()->id(),
                $fields['time'] => now(),
            ]);

            return $liquidation->fresh();
        });
    }

    private function saveLocked(int $budgetId, array $overrides): Liquidation
    {
        $budget = BudgetRequest::query()->lockForUpdate()->findOrFail($budgetId);
        $liquidation = Liquidation::query()
            ->where('budget_request_id', $budget->id)
            ->lockForUpdate()
            ->first();

        $currentStatus = $liquidation?->status ?? 'DRAFT';
        $targetStatus = $overrides['status'] ?? $currentStatus;

        if (! in_array($targetStatus, self::TRANSITIONS[$currentStatus] ?? [], true)) {
            throw ValidationException::withMessages([
                'status' => "Liquidation cannot move from {$currentStatus} to {$targetStatus}.",
            ]);
        }

        $totalBudget = (float) $budget->total_budget;
        $totalDisbursed = (float) $budget->disbursements()->where('status', 'RELEASED')->sum('amount');
        $totalActual = (float) $budget->expenses()->sum('amount');
        $additional = (float) ($overrides['additional_releasing'] ?? $liquidation?->additional_releasing ?? 0);
        $available = $totalDisbursed + (float) $budget->cash_on_hand + (float) $budget->already_paid + $additional;
        $reimbursement = max(0, $totalActual - $available);
        $cashReturn = max(0, $available - $totalActual);

        if (in_array($targetStatus, ['FOR REVIEW', 'LIQUIDATED'], true)) {
            $this->ensureReadyForReview($budget);
        }

        if ($targetStatus === 'LIQUIDATED' && $currentStatus !== 'LIQUIDATED') {
            $this->ensureDepositsFinalized($budget);
        }

        if ($targetStatus === 'LIQUIDATED' && $currentStatus === 'LIQUIDATED') {
            $this->ensureSnapshotUnchanged($liquidation, $totalDisbursed, $totalActual, $additional);
        }

        if ($targetStatus === 'CLOSED') {
            $this->ensureDepositsFinalized($budget);
            $this->ensureSnapshotUnchanged($liquidation, $totalDisbursed, $totalActual, $additional);
            $this->ensureSettlementsComplete($liquidation);
        }

        $reimbursementSettlement = $this->settlementState(
            $liquidation,
            'reimbursement',
            $reimbursement,
            'PAID'
        );
        $cashReturnSettlement = $this->settlementState(
            $liquidation,
            'cash_return',
            $cashReturn,
            'RECEIVED'
        );

        $data = [
            'total_budget' => $totalBudget,
            'total_disbursed' => $totalDisbursed,
            'total_actual' => $totalActual,
            'additional_releasing' => $additional,
            'reimbursement' => $reimbursement,
            'reimbursement_status' => $reimbursementSettlement['status'],
            'reimbursement_settled_by' => $reimbursementSettlement['user'],
            'reimbursement_settled_at' => $reimbursementSettlement['time'],
            'cash_return' => $cashReturn,
            'cash_return_status' => $cashReturnSettlement['status'],
            'cash_return_settled_by' => $cashReturnSettlement['user'],
            'cash_return_settled_at' => $cashReturnSettlement['time'],
            'variance' => $totalBudget - $totalActual,
            'status' => $targetStatus,
            'notes' => $overrides['notes'] ?? $liquidation?->notes,
        ];

        if ($targetStatus === 'LIQUIDATED' && $currentStatus !== 'LIQUIDATED') {
            $data['liquidated_by'] = auth()->id();
            $data['liquidated_at'] = now();
        } elseif ($targetStatus === 'FOR REVIEW') {
            $data['liquidated_by'] = null;
            $data['liquidated_at'] = null;
        }

        $liquidation = Liquidation::updateOrCreate(
            ['budget_request_id' => $budget->id],
            $data
        );

        if ($targetStatus === 'LIQUIDATED') {
            $budget->update(['status' => 'LIQUIDATED']);
        } elseif ($targetStatus === 'CLOSED') {
            $budget->update(['status' => 'CLOSED']);
        } elseif ($targetStatus === 'FOR REVIEW' && in_array($budget->status, ['LIQUIDATED', 'CLOSED'], true)) {
            $budget->update(['status' => 'FUNDS RELEASED']);
        }

        return $liquidation->fresh();
    }

    private function ensureReadyForReview(BudgetRequest $budget): void
    {
        if (! $budget->approved_by || ! $budget->approved_at) {
            throw ValidationException::withMessages(['status' => 'The budget must be approved before liquidation review.']);
        }

        if (! $budget->disbursements()->exists() && (float) $budget->lacking_amount > 0.005) {
            throw ValidationException::withMessages(['status' => 'At least one fund disbursement is required before liquidation review.']);
        }

        if ($budget->disbursements()->where('status', '!=', 'RELEASED')->exists()) {
            throw ValidationException::withMessages(['status' => 'All fund disbursements must be finalized before liquidation review.']);
        }
    }

    private function ensureDepositsFinalized(BudgetRequest $budget): void
    {
        if ($budget->entry?->deposits()->whereNotIn('status', ['NOT REQUIRED', 'REFUNDED'])->exists()) {
            throw ValidationException::withMessages([
                'status' => 'All container deposits must be refunded or marked not required before liquidation approval.',
            ]);
        }
    }

    private function ensureSnapshotUnchanged(?Liquidation $liquidation, float $disbursed, float $actual, float $additional): void
    {
        if (! $liquidation
            || abs((float) $liquidation->total_disbursed - $disbursed) > 0.005
            || abs((float) $liquidation->total_actual - $actual) > 0.005
            || abs((float) $liquidation->additional_releasing - $additional) > 0.005) {
            throw ValidationException::withMessages([
                'status' => 'Financial records changed after liquidation. Return the liquidation to review and approve it again.',
            ]);
        }
    }

    private function ensureSettlementsComplete(?Liquidation $liquidation): void
    {
        if (! $liquidation
            || ! in_array($liquidation->reimbursement_status, ['NOT REQUIRED', 'PAID'], true)
            || ! in_array($liquidation->cash_return_status, ['NOT REQUIRED', 'RECEIVED'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Reimbursement and cash-return settlements must be completed before closure.',
            ]);
        }
    }

    private function settlementState(?Liquidation $liquidation, string $field, float $amount, string $completeStatus): array
    {
        if ($amount <= 0.005) {
            return ['status' => 'NOT REQUIRED', 'user' => null, 'time' => null];
        }

        $statusField = $field.'_status';
        $userField = $field.'_settled_by';
        $timeField = $field.'_settled_at';
        $sameAmount = $liquidation && abs((float) $liquidation->{$field} - $amount) <= 0.005;

        if ($sameAmount && $liquidation->{$statusField} === $completeStatus) {
            return [
                'status' => $completeStatus,
                'user' => $liquidation->{$userField},
                'time' => $liquidation->{$timeField},
            ];
        }

        return ['status' => 'PENDING', 'user' => null, 'time' => null];
    }
}
