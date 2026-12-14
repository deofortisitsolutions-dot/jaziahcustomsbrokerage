<?php

use App\Models\LegacyImport;
use App\Services\LegacyWorkbookImportService;
use Illuminate\Contracts\Console\Kernel;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$import = LegacyImport::findOrFail((int) ($argv[1] ?? 0));
$service = app(LegacyWorkbookImportService::class);
$analysis = $service->analyze(storage_path('app/private/'.$import->file_path), $import->profile);

$import->update([
    'rows_detected' => $analysis['rows_detected'],
    'rows_valid' => $analysis['rows_valid'],
    'rows_warning' => $analysis['rows_warning'],
    'rows_error' => $analysis['rows_error'],
    'analysis' => $analysis,
]);

echo json_encode([
    'import_id' => $import->id,
    'profile' => $import->profile,
    'rows_detected' => $analysis['rows_detected'],
    'rows_valid' => $analysis['rows_valid'],
    'rows_warning' => $analysis['rows_warning'],
    'rows_error' => $analysis['rows_error'],
], JSON_UNESCAPED_SLASHES).PHP_EOL;
