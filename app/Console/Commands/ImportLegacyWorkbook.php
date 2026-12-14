<?php

namespace App\Console\Commands;

use App\Models\LegacyImport;
use App\Models\User;
use App\Services\LegacyWorkbookImportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImportLegacyWorkbook extends Command
{
    protected $signature = 'shipments:import-workbook
        {profile : Import profile key}
        {path : Absolute workbook path}
        {--commit : Commit the workbook after successful validation}
        {--user= : Email of the user recorded as the importer}
        {--json : Print machine-readable output}';

    protected $description = 'Analyze or import a legacy shipment workbook through a configured profile.';

    public function handle(LegacyWorkbookImportService $service): int
    {
        $profile = (string) $this->argument('profile');
        $path = realpath((string) $this->argument('path'));

        if (! isset($service->profiles()[$profile])) {
            $this->error('Unknown profile. Available profiles: '.implode(', ', array_keys($service->profiles())));

            return self::INVALID;
        }
        if (! $path || ! is_file($path)) {
            $this->error('Workbook file not found.');

            return self::INVALID;
        }

        $analysis = $service->analyze($path, $profile);
        $payload = [
            'profile' => $profile,
            'worksheet' => $service->profiles()[$profile]['sheet'],
            'source' => $path,
            'sha256' => hash_file('sha256', $path),
            'analysis' => $analysis,
        ];

        if (! $this->option('commit')) {
            $this->render($payload);

            return $analysis['rows_error'] > 0 ? self::FAILURE : self::SUCCESS;
        }

        if ($analysis['rows_error'] > 0) {
            $payload['commit'] = ['status' => 'BLOCKED', 'reason' => 'Validation errors remain.'];
            $this->render($payload);

            return self::FAILURE;
        }

        $user = $this->option('user')
            ? User::where('email', $this->option('user'))->first()
            : User::where('role', 'admin')->first();
        if ($this->option('user') && ! $user) {
            $this->error('Importer user not found.');

            return self::INVALID;
        }

        $hash = hash_file('sha256', $path);
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION)) ?: 'xlsx';
        $storedPath = 'imports/'.$hash.'.'.$extension;
        if (! Storage::disk('local')->exists($storedPath)) {
            Storage::disk('local')->put($storedPath, fopen($path, 'rb'));
        }

        $import = LegacyImport::firstOrNew(['profile' => $profile, 'file_path' => $storedPath]);
        if ($import->exists && str_starts_with($import->status, 'COMMITTED')) {
            $payload['commit'] = ['status' => 'ALREADY COMMITTED', 'import_id' => $import->id];
            $this->render($payload);

            return self::SUCCESS;
        }

        $import->fill([
            'original_name' => basename($path),
            'worksheet' => $service->profiles()[$profile]['sheet'],
            'status' => 'VALIDATED',
            'rows_detected' => $analysis['rows_detected'],
            'rows_valid' => $analysis['rows_valid'],
            'rows_warning' => $analysis['rows_warning'],
            'rows_error' => $analysis['rows_error'],
            'analysis' => $analysis,
            'created_by' => $user?->id,
        ]);
        $import->save();

        $result = $service->commit($import);
        $payload['commit'] = ['status' => $import->fresh()->status, 'import_id' => $import->id] + $result;
        $this->render($payload);

        return $result['skipped'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function render(array $payload): void
    {
        if ($this->option('json')) {
            $this->line(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return;
        }

        $analysis = $payload['analysis'];
        $this->table(
            ['Profile', 'Worksheet', 'Detected', 'Valid', 'Warning rows', 'Error rows'],
            [[$payload['profile'], $payload['worksheet'], $analysis['rows_detected'], $analysis['rows_valid'], $analysis['rows_warning'], $analysis['rows_error']]]
        );
        foreach (['errors', 'warnings'] as $type) {
            if (! empty($analysis[$type])) {
                $this->newLine();
                $this->warn(Str::headline($type));
                $this->table(['Row', 'Field', 'Message'], array_map(
                    fn (array $item) => [$item['row'] ?? '-', $item['field'] ?? '-', $item['message'] ?? '-'],
                    $analysis[$type]
                ));
            }
        }
        if (isset($payload['commit'])) {
            $this->newLine();
            $this->info('Commit status: '.$payload['commit']['status']);
            $this->line(json_encode($payload['commit'], JSON_UNESCAPED_SLASHES));
        }
    }
}
