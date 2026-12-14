@php($selectivity = strtoupper($selectivity ?? ''))
@if($selectivity)
    @php($optionService = app(\App\Services\OperationalOptionService::class))
    @php($selectivityColor = $optionService->selectivityColor($selectivity))
    <span class="badge badge-selectivity badge-selectivity-{{ strtolower($selectivity) }}" style="--selectivity-color: {{ $selectivityColor }}; --selectivity-text: {{ $optionService->contrastColor($selectivityColor) }}">{{ $selectivity }}</span>
@else
    <span class="badge badge-gray">-</span>
@endif
