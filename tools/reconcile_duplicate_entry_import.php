<?php

use App\Models\ActualExpense;
use App\Models\Container;
use App\Models\ContainerDeposit;
use App\Models\CustomsEntry;
use App\Models\LegacyImport;
use App\Services\LegacyWorkbookImportService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$import = LegacyImport::findOrFail((int) ($argv[1] ?? 0));
if ($import->profile !== 'incoming_shipments') {
    throw new RuntimeException('The selected import is not an incoming_shipments import.');
}

DB::transaction(function () use ($import): void {
    $entry = CustomsEntry::where('entry_no', 'C-10710')->firstOrFail();
    $movedContainer = Container::where('container_no', 'TRHU5517850')->firstOrFail();

    $entry->containers()->detach($movedContainer->id);
    ContainerDeposit::where('customs_entry_id', $entry->id)
        ->where('container_id', $movedContainer->id)
        ->delete();
    ContainerDeposit::where('customs_entry_id', $entry->id)
        ->whereNull('container_id')
        ->where('amount', 15000)
        ->delete();
    ActualExpense::where('customs_entry_id', $entry->id)
        ->whereNull('budget_request_id')
        ->where('notes', 'like', 'Imported operational charge.%')
        ->delete();

    $service = app(LegacyWorkbookImportService::class);
    $path = storage_path('app/private/'.$import->file_path);
    $analysis = $service->analyze($path, $import->profile);
    if ($analysis['rows_error'] > 0) {
        throw new RuntimeException('Reconciliation import still has validation errors.');
    }
    $import->update([
        'status' => 'VALIDATED',
        'rows_detected' => $analysis['rows_detected'],
        'rows_valid' => $analysis['rows_valid'],
        'rows_warning' => $analysis['rows_warning'],
        'rows_error' => $analysis['rows_error'],
        'analysis' => $analysis,
        'error_report' => null,
        'committed_at' => null,
    ]);
    $result = $service->commit($import);
    if ($result['skipped'] > 0) {
        throw new RuntimeException('Reconciliation skipped one or more rows: '.json_encode($result['rowErrors']));
    }
});

$original = CustomsEntry::with(['shipment', 'containers'])->where('entry_no', 'C-10710')->firstOrFail();
$duplicate = CustomsEntry::with(['shipment', 'containers'])->where('entry_no', 'C-10710-DUP2')->firstOrFail();

echo json_encode([
    'status' => 'reconciled',
    'original' => ['entry' => $original->entry_no, 'bl' => $original->shipment->bl_no, 'containers' => $original->containers->pluck('container_no')->all()],
    'duplicate' => ['entry' => $duplicate->entry_no, 'bl' => $duplicate->shipment->bl_no, 'containers' => $duplicate->containers->pluck('container_no')->all()],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;
