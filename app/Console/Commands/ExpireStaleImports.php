<?php

namespace App\Console\Commands;

use App\Models\LegacyImport;
use Illuminate\Console\Command;

class ExpireStaleImports extends Command
{
    protected $signature = 'imports:expire-stale {--minutes=60 : Age in minutes before an analyzing import is considered interrupted}';

    protected $description = 'Mark interrupted workbook analyses as failed so they can be reviewed and retried';

    public function handle(): int
    {
        $minutes = max(5, (int) $this->option('minutes'));
        $imports = LegacyImport::query()
            ->where('status', 'ANALYZING')
            ->where('updated_at', '<=', now()->subMinutes($minutes))
            ->get();

        foreach ($imports as $import) {
            $import->update([
                'status' => 'FAILED',
                'error_report' => [[
                    'message' => 'Workbook analysis was interrupted before completion. Analyze the workbook again.',
                ]],
            ]);
        }

        $this->info("Expired {$imports->count()} stale import(s).");

        return self::SUCCESS;
    }
}
