<?php

namespace App\Services;

use App\Models\SelectivityOption;
use App\Models\WorkflowStatus;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class OperationalOptionService
{
    private ?Collection $selectivityCache = null;

    public function selectivities(): Collection
    {
        if ($this->selectivityCache) {
            return $this->selectivityCache;
        }

        if (Schema::hasTable('selectivity_options')) {
            return $this->selectivityCache = SelectivityOption::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        }

        return $this->selectivityCache = collect(config('shipment.selectivity'))->values()->map(fn (string $code, int $index) => (object) [
            'code' => $code,
            'name' => str($code)->headline()->toString(),
            'color' => match ($code) {
                'GREEN' => '#15803D', 'YELLOW' => '#FACC15', 'ORANGE' => '#F97316', 'RED' => '#DC2626', default => '#3973A5',
            },
            'sort_order' => ($index + 1) * 10,
        ]);
    }

    public function selectivityCodes(): array
    {
        return $this->selectivities()->pluck('code')->all();
    }

    public function clearCache(): void
    {
        $this->selectivityCache = null;
    }

    public function statuses(string $scope): Collection
    {
        $scope = strtoupper($scope);
        if (Schema::hasTable('workflow_statuses')) {
            $scopes = $scope === 'CUSTOMS ENTRY' ? ['CUSTOMS ENTRY', 'SHIPMENT'] : [$scope];

            return WorkflowStatus::whereIn('scope', $scopes)
                ->where('is_active', true)
                ->orderByRaw('CASE WHEN scope = ? THEN 0 ELSE 1 END', [$scope])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->unique('code')
                ->values();
        }

        $key = $scope === 'SHIPMENT' ? 'shipment_statuses' : 'entry_statuses';

        return collect(config('shipment.'.$key))->values()->map(fn (string $code, int $index) => (object) [
            'scope' => $scope,
            'code' => $code,
            'name' => str($code)->headline()->toString(),
            'color' => '#3973A5',
            'sort_order' => ($index + 1) * 10,
        ]);
    }

    public function statusCodes(string $scope): array
    {
        return $this->statuses($scope)->pluck('code')->all();
    }

    public function selectivityColor(?string $code): string
    {
        return (string) ($this->selectivities()->firstWhere('code', strtoupper((string) $code))?->color ?? '#3973A5');
    }

    public function contrastColor(string $hex): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) {
            return '#FFFFFF';
        }

        $red = hexdec(substr($hex, 0, 2));
        $green = hexdec(substr($hex, 2, 2));
        $blue = hexdec(substr($hex, 4, 2));

        return (($red * 299 + $green * 587 + $blue * 114) / 1000) > 150 ? '#1A1A18' : '#FFFFFF';
    }
}
