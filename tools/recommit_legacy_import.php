<?php

use App\Models\LegacyImport;
use App\Services\LegacyWorkbookImportService;
use Illuminate\Contracts\Console\Kernel;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$import = LegacyImport::findOrFail((int) ($argv[1] ?? 0));
$service = app(LegacyWorkbookImportService::class);
$path = storage_path('app/private/'.$import->file_path);
$analysis = $service->analyze($path, $import->profile);

if ($analysis['rows_error'] > 0) {
    throw new RuntimeException('The archived import has validation errors and was not recommitted.');
}

$result = $service->commit($import);

echo json_encode([
    'import_id' => $import->id,
    'profile' => $import->profile,
    'status' => $import->fresh()->status,
    'result' => $result,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;
