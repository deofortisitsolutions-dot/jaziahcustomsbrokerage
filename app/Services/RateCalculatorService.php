<?php

namespace App\Services;

use App\Models\BudgetLine;
use App\Models\BudgetRequest;
use App\Models\ChargeType;
use App\Models\CustomsEntry;
use App\Models\Rate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RateCalculatorService
{
    public function __construct(private ClosedJobGuard $closedJobs) {}

    public function generate(CustomsEntry $entry, array $chargeTypeIds, array $quantityOverrides = []): BudgetRequest
    {
        return DB::transaction(function () use ($entry, $chargeTypeIds, $quantityOverrides) {
            $this->closedJobs->assertEntryOpen($entry);
            $budget = BudgetRequest::create([
                'customs_entry_id' => $entry->id,
                'budget_no' => 'BUD-'.now()->format('YmdHis').'-'.$entry->id.'-'.strtoupper(Str::random(4)),
                'status' => 'DRAFT',
                'requested_by' => auth()->id(),
                'requested_at' => now(),
            ]);

            $entry->load(['containers', 'shipment']);

            foreach (array_unique(array_map('intval', $chargeTypeIds)) as $chargeId) {
                $charge = ChargeType::findOrFail($chargeId);
                $ratedQuantities = $this->ratedQuantities($entry, $charge);
                if (count($ratedQuantities) > 1 && array_key_exists($chargeId, $quantityOverrides)) {
                    throw ValidationException::withMessages(['charge_type_ids' => 'Mixed container sizes require separate quantities. Use the actual container counts or explicit manual lines.']);
                }
                foreach ($ratedQuantities as [$rate, $ratedQuantity]) {
                    $quantity = array_key_exists($chargeId, $quantityOverrides)
                        ? (float) $quantityOverrides[$chargeId]
                        : $ratedQuantity;

                    $baseUnitRate = (float) $rate->amount;
                    $effectiveUnitRate = $rate->vat_inclusive
                        ? $baseUnitRate
                        : $baseUnitRate * (1 + ((float) $rate->vat_rate / 100));
                    $amount = round($quantity * $effectiveUnitRate, 2);

                    BudgetLine::create([
                        'budget_request_id' => $budget->id,
                        'charge_type_id' => $chargeId,
                        'rate_id' => $rate->id,
                        'description' => $charge->name,
                        'unit' => $rate->unit,
                        'quantity' => $quantity,
                        // Snapshot the actual rate used so later Rate Master edits do not change history.
                        'unit_rate' => round($effectiveUnitRate, 4),
                        'vat_rate' => $rate->vat_rate,
                        'amount' => $amount,
                        'notes' => $rate->vat_inclusive ? 'Rate snapshot (VAT inclusive).' : 'Rate snapshot with VAT applied.',
                    ]);
                }
            }

            $this->recalculate($budget);

            return $budget->fresh(['entry.shipment', 'lines.chargeType']);
        });
    }

    private function ratedQuantities(CustomsEntry $entry, ChargeType $charge): array
    {
        $rate = $this->bestRate($entry, $charge->id);
        if (! $rate) {
            $this->missingRate($charge);
        }
        if (strtoupper($rate->unit) !== 'PER CONTAINER') {
            return [[$rate, $this->quantity($entry, $rate)]];
        }
        if ($entry->containers->isEmpty()) {
            throw ValidationException::withMessages(['charge_type_ids' => "Link physical containers before calculating {$charge->name} per container."]);
        }

        $result = [];
        foreach ($entry->containers->groupBy(fn ($container) => strtoupper((string) $container->size)) as $size => $containers) {
            $group = clone $entry;
            $group->setRelation('containers', $containers);
            $groupRate = $this->bestRate($group, $charge->id);
            if (! $groupRate || strtoupper($groupRate->unit) !== 'PER CONTAINER') {
                $this->missingRate($charge, (string) $size);
            }
            $result[] = [$groupRate, (float) $containers->count()];
        }

        return $result;
    }

    private function missingRate(ChargeType $charge, ?string $size = null): never
    {
        $context = $size !== null ? " (container size {$size})" : '';
        throw ValidationException::withMessages([
            'charge_type_ids' => "No applicable effective rate was found for {$charge->name}{$context}. Check Rate Master and the entry's quantity unit, or add a manual line to a draft budget.",
        ]);
    }

    public function bestRate(CustomsEntry $entry, int $chargeTypeId): ?Rate
    {
        $entry->loadMissing(['containers', 'shipment']);
        $date = $entry->date_filed ?? $entry->shipment?->eta ?? today();

        $rates = Rate::query()
            ->where('charge_type_id', $chargeTypeId)
            ->where('is_active', true)
            ->whereDate('effective_from', '<=', $date)
            ->where(fn ($query) => $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', $date))
            ->where(fn ($query) => $query->whereNull('port_id')->orWhere('port_id', $entry->port_id))
            ->where(fn ($query) => $query->whereNull('selectivity')->orWhere('selectivity', $entry->selectivity))
            ->get();

        $commodity = strtoupper((string) $entry->shipment?->commodity);
        $quantityUnit = strtoupper((string) $entry->cargo_quantity_unit);

        $rates = $rates->filter(function (Rate $rate) use ($entry, $commodity, $quantityUnit) {
            $sizeMatches = ! $rate->container_size
                || (strtoupper($rate->container_size) === 'LCL' && in_array($quantityUnit, ['CBM', 'RT', 'PACKAGE'], true))
                || $entry->containers->contains(fn ($container) => strtoupper((string) $container->size) === strtoupper((string) $rate->container_size));

            $cargoMatches = ! $rate->cargo_type
                || str_contains($commodity, strtoupper((string) $rate->cargo_type));
            $unit = strtoupper((string) $rate->unit);
            $quantityMatches = ! in_array($unit, ['PER CBM', 'PER RT', 'PER PACKAGE'], true)
                || ($unit === 'PER '.$quantityUnit && (float) $entry->cargo_quantity > 0);

            return $sizeMatches && $cargoMatches && $quantityMatches;
        });

        return $rates->sortByDesc(function (Rate $rate) use ($entry) {
            $score = 0;
            if ($rate->port_id === $entry->port_id) {
                $score += 8;
            }
            if ($rate->selectivity === $entry->selectivity) {
                $score += 4;
            }
            if ($rate->container_size) {
                $score += 2;
            }
            if ($rate->cargo_type) {
                $score += 1;
            }

            // Prefer the newest applicable effective date after specificity.
            $score += ($rate->effective_from?->timestamp ?? 0) / 1e12;

            return $score;
        })->first();
    }

    public function quantity(CustomsEntry $entry, Rate $rate): float
    {
        $unit = strtoupper((string) $rate->unit);

        if (in_array($unit, ['PER CBM', 'PER RT', 'PER PACKAGE'], true)
            && ($unit !== 'PER '.strtoupper((string) $entry->cargo_quantity_unit) || (float) $entry->cargo_quantity <= 0)) {
            throw ValidationException::withMessages(['charge_type_ids' => 'Enter a positive cargo quantity in the same unit as the selected rate.']);
        }

        return match ($unit) {
            'PER CONTAINER' => (float) ($rate->container_size
                ? $entry->containers->filter(fn ($container) => strtoupper((string) $container->size) === strtoupper((string) $rate->container_size))->count()
                : $entry->containers->count()),
            'PER DAY' => $this->storageDays($entry),
            'PER CBM', 'PER RT', 'PER PACKAGE' => (float) ($entry->cargo_quantity ?? 0),
            default => 1.0,
        };
    }

    private function storageDays(CustomsEntry $entry): float
    {
        if (! $entry->storage_last_date) {
            return 0;
        }

        $freeThrough = $entry->extended_storage_date ?? $entry->storage_last_date;
        $end = $entry->pull_out_date && $entry->pull_out_date->lt(today())
            ? $entry->pull_out_date
            : today();

        return (float) max(0, Carbon::parse($freeThrough)->diffInDays(Carbon::parse($end), false));
    }

    public function recalculate(BudgetRequest $budget): void
    {
        $total = (float) $budget->lines()->sum('amount');

        $budget->update([
            'total_budget' => $total,
            'lacking_amount' => max(0, $total - (float) $budget->cash_on_hand - (float) $budget->already_paid),
        ]);
    }
}
