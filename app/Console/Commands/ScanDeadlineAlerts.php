<?php

namespace App\Console\Commands;

use App\Models\CustomsEntry;
use App\Models\SystemAlert;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class ScanDeadlineAlerts extends Command
{
    protected $signature = 'shipments:scan-deadlines';

    protected $description = 'Create storage, DO and detention deadline alerts for open customs entries.';

    public function handle(): int
    {
        $count = 0;

        CustomsEntry::query()
            ->whereNull('pull_out_date')
            ->whereNotIn('status', ['CLOSED'])
            ->chunkById(100, function ($entries) use (&$count) {
                foreach ($entries as $entry) {
                    $count += $this->check($entry, 'STORAGE', $entry->extended_storage_date ?? $entry->storage_last_date);
                    $count += $this->check($entry, 'DELIVERY ORDER', $entry->do_last_date);
                    $count += $this->check($entry, 'DETENTION', $entry->detention_start_date);
                }
            });

        // Operational deadlines no longer need alerts after physical pull-out.
        CustomsEntry::whereNotNull('pull_out_date')
            ->pluck('id')
            ->chunk(500)
            ->each(fn ($ids) => SystemAlert::whereIn('customs_entry_id', $ids)
                ->whereNull('resolved_at')
                ->update(['resolved_at' => now()]));

        $this->info("Deadline scan complete. {$count} active alerts created/updated.");

        return self::SUCCESS;
    }

    private function check(CustomsEntry $entry, string $type, $date): int
    {
        $fingerprint = strtolower(str_replace(' ', '_', $type)).':'.$entry->id;
        $existing = SystemAlert::where('fingerprint', $fingerprint)->first();

        if (! $date) {
            $existing?->update(['resolved_at' => now()]);

            return 0;
        }

        $dueDate = Carbon::parse($date)->startOfDay();
        $days = now()->startOfDay()->diffInDays($dueDate, false);

        // Keep the dashboard focused on the next three days. If a deadline was
        // extended beyond the alert window, resolve its old warning immediately.
        if ($days > 3) {
            $existing?->update(['due_date' => $dueDate, 'resolved_at' => now()]);

            return 0;
        }

        $severity = $days < 0 ? 'danger' : ($days <= 1 ? 'warning' : 'info');
        $message = $days < 0
            ? "{$type} deadline expired ".abs($days).' day(s) ago.'
            : ($days === 0 ? "{$type} deadline is today." : "{$type} deadline in {$days} day(s).");

        SystemAlert::updateOrCreate(
            ['fingerprint' => $fingerprint],
            [
                'customs_entry_id' => $entry->id,
                'type' => $type,
                'severity' => $severity,
                'message' => $message,
                'due_date' => $dueDate,
                'resolved_at' => null,
            ]
        );

        return 1;
    }
}
