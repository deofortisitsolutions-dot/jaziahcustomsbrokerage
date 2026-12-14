<?php

namespace App\Services;

use App\Models\Billing;
use App\Models\CustomsEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\ClosedJobGuard;

class CustomsWorkflowService
{
    public function allowedNextStages(CustomsEntry $entry): array
    {
        return config('shipment.entry_stage_transitions')[$entry->current_stage] ?? [];
    }

    public function advance(CustomsEntry $entry, string $stage): CustomsEntry
    {
        return DB::transaction(function () use ($entry, $stage) {
            $lockedEntry = CustomsEntry::query()->lockForUpdate()->findOrFail($entry->id);
            app(ClosedJobGuard::class)->assertEntryOpen($lockedEntry);
            $stage = strtoupper(trim($stage));

            if (! in_array($stage, config('shipment.entry_stages'), true)) {
                throw ValidationException::withMessages(['stage' => 'Unknown workflow stage.']);
            }

            $allowed = $this->allowedNextStages($lockedEntry);
            if (! in_array($stage, $allowed, true)) {
                $next = $allowed ? implode(' or ', $allowed) : 'none';
                throw ValidationException::withMessages([
                    'stage' => "Cannot move from {$lockedEntry->current_stage} to {$stage}. Allowed next stage: {$next}.",
                ]);
            }

            if ($stage === 'CLOSED') {
                $this->ensureReadyToClose($lockedEntry);
            }
            if (in_array($stage, ['PAID', 'CARGO CONTROL', 'RELEASED', 'PULLED OUT', 'DELIVERED', 'CLOSED'], true)) {
                $this->ensureRequirementsResolved($lockedEntry);
            }

            $data = ['current_stage' => $stage];
            $now = now();

            if ($stage === 'REGISTERED') {
                $data['etrade_registered_at'] = $lockedEntry->etrade_registered_at ?? $now;
            }
            if ($stage === 'SELECTED') {
                $data['etrade_selected_at'] = $lockedEntry->etrade_selected_at ?? $now;
            }
            if ($stage === 'ASSESSED') {
                $data['etrade_assessed_at'] = $lockedEntry->etrade_assessed_at ?? $now;
            }
            if ($stage === 'PAID') {
                $data['etrade_paid_at'] = $lockedEntry->etrade_paid_at ?? $now;
            }
            if ($stage === 'RELEASED') {
                $data['released_date'] = $lockedEntry->released_date ?? today();
                $data['status'] = 'RELEASED';
            }
            if ($stage === 'PULLED OUT') {
                $data['pull_out_date'] = $lockedEntry->pull_out_date ?? today();
                $data['status'] = 'RELEASED';
            }
            if ($stage === 'DELIVERED') {
                $data['delivery_date'] = $lockedEntry->delivery_date ?? today();
                $data['status'] = 'RELEASED';
            }
            if ($stage === 'CLOSED') {
                $data['status'] = 'CLOSED';
            }

            $lockedEntry->update($data);

            return $lockedEntry->fresh();
        });
    }

    private function ensureReadyToClose(CustomsEntry $entry): void
    {
        if ($entry->budgets()->whereNotIn('status', ['CLOSED', 'REJECTED'])->exists()) {
            throw ValidationException::withMessages([
                'stage' => 'All releasing budgets must be closed or rejected before closing the customs entry.',
            ]);
        }

        if ($entry->deposits()->whereNotIn('status', ['NOT REQUIRED', 'REFUNDED'])->exists()) {
            throw ValidationException::withMessages([
                'stage' => 'All container deposits must be refunded or marked not required before closing the customs entry.',
            ]);
        }

        if (Billing::query()
            ->where(fn ($query) => $query->where('customs_entry_id', $entry->id)
                ->orWhere(fn ($query) => $query->where('shipment_id', $entry->shipment_id)->whereNull('customs_entry_id')))
            ->whereNotIn('status', ['PAID', 'CANCELLED'])
            ->exists()) {
            throw ValidationException::withMessages([
                'stage' => 'All entry and shipment-level billings must be paid or cancelled before closing the customs entry.',
            ]);
        }
    }

    private function ensureRequirementsResolved(CustomsEntry $entry): void
    {
        if ($entry->requirementsChecklist()->whereNotIn('status', ['COMPLETED', 'WAIVED'])->exists()) {
            throw ValidationException::withMessages([
                'stage' => 'All IAS, PDEA, and other customs requirements must be completed or formally waived before payment.',
            ]);
        }
    }
}
