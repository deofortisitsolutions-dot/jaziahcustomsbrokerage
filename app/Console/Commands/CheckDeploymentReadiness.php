<?php

namespace App\Console\Commands;

use App\Models\CustomsEntry;
use App\Models\LegacyImport;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class CheckDeploymentReadiness extends Command
{
    protected $signature = 'app:deployment-check';

    protected $description = 'Check production configuration and required runtime dependencies';

    public function handle(): int
    {
        $database = config('database.connections.'.config('database.default'));
        $privateRoot = config('filesystems.disks.local.root');
        $storageRouteExposed = collect(Route::getRoutes()->getRoutes())
            ->contains(fn ($route) => str_starts_with($route->uri(), 'storage/{path'));
        $heartbeat = Cache::get('scheduler:last_heartbeat');
        $schedulerActive = $heartbeat && Carbon::parse($heartbeat)->gte(now()->subMinutes(5));
        $usersReady = Schema::hasTable('users');
        $knownPasswords = ['ChangeMe123!', 'password123', 'password', 'admin123'];
        $initialPassword = config('shipment.initial_admin_password');
        if (filled($initialPassword)) {
            $knownPasswords[] = $initialPassword;
        }
        $defaultPasswordRotated = ! $usersReady || ! User::where('role', 'admin')->where('is_active', true)->get()
            ->contains(fn ($user) => collect($knownPasswords)->contains(fn ($password) => Hash::check($password, $user->password)));
        $invalidDates = Schema::hasTable('customs_entries')
            ? CustomsEntry::query()
                ->where(fn ($query) => $query
                    ->whereColumn('extended_storage_date', '<', 'storage_last_date')
                    ->orWhereColumn('pull_out_date', '<', 'released_date')
                    ->orWhereColumn('delivery_date', '<', 'pull_out_date'))
                ->count()
            : 0;
        $staleImports = Schema::hasTable('legacy_imports')
            ? LegacyImport::where('status', 'ANALYZING')->where('updated_at', '<=', now()->subHour())->count()
            : 0;

        $checks = [
            ['Production environment', app()->environment('production'), app()->environment()],
            ['Application key set', filled(config('app.key')), filled(config('app.key')) ? 'set' : 'missing'],
            ['Debug disabled', ! config('app.debug'), config('app.debug') ? 'enabled' : 'disabled'],
            ['HTTPS application URL', str_starts_with((string) config('app.url'), 'https://'), config('app.url')],
            ['Configuration cached', app()->configurationIsCached(), app()->configurationIsCached() ? 'cached' : 'not cached'],
            ['MySQL database', config('database.default') === 'mysql', config('database.default')],
            ['Dedicated database user', ($database['username'] ?? null) && strtolower((string) $database['username']) !== 'root', $database['username'] ?? 'missing'],
            ['Database password set', filled($database['password'] ?? null), filled($database['password'] ?? null) ? 'set' : 'missing'],
            ['Secure session cookie', (bool) config('session.secure'), config('session.secure') ? 'enabled' : 'disabled'],
            ['PHP GD extension', extension_loaded('gd'), extension_loaded('gd') ? 'loaded' : 'missing'],
            ['Workbook upload limit', $this->bytes(ini_get('upload_max_filesize')) >= 32 * 1024 * 1024, ini_get('upload_max_filesize')],
            ['POST body limit', $this->bytes(ini_get('post_max_size')) >= 32 * 1024 * 1024, ini_get('post_max_size')],
            ['Workbook memory limit', $this->bytes(ini_get('memory_limit')) >= 512 * 1024 * 1024, ini_get('memory_limit')],
            ['Administrator password rotated', $defaultPasswordRotated, $defaultPasswordRotated ? 'rotated' : 'default password still active'],
            ['Contact inquiry inbox', Schema::hasTable('contact_inquiries'), Schema::hasTable('contact_inquiries') ? 'database-backed' : 'migration missing'],
            ['Customs requirement checklist', Schema::hasTable('customs_entry_requirements'), Schema::hasTable('customs_entry_requirements') ? 'database-backed' : 'migration missing'],
            ['HR and payroll schema', collect(['employees', 'attendance_records', 'attendance_kiosk_attempts', 'employee_deductions', 'payroll_runs', 'payroll_items', 'payroll_item_deductions'])->every(fn ($table) => Schema::hasTable($table)), Schema::hasTable('attendance_kiosk_attempts') ? 'facial attendance ready' : 'migration missing'],
            ['Scheduler heartbeat', $schedulerActive, $heartbeat ?: 'missing'],
            ['Operational date consistency', $invalidDates === 0, $invalidDates.' invalid record(s)'],
            ['No stale workbook analyses', $staleImports === 0, $staleImports.' stale import(s)'],
            ['Private disk serving disabled', ! config('filesystems.disks.local.serve'), config('filesystems.disks.local.serve') ? 'exposed' : 'disabled'],
            ['No generic storage route', ! $storageRouteExposed, $storageRouteExposed ? 'registered' : 'absent'],
            ['Private storage writable', is_dir($privateRoot) && is_writable($privateRoot), $privateRoot],
            ['Framework cache writable', is_writable(storage_path('framework')), storage_path('framework')],
            ['Log directory writable', is_writable(storage_path('logs')), storage_path('logs')],
        ];

        $this->table(
            ['Check', 'Result', 'Value'],
            array_map(fn ($check) => [$check[0], $check[1] ? 'PASS' : 'FAIL', $check[2]], $checks)
        );

        $failed = collect($checks)->contains(fn ($check) => ! $check[1]);

        if ($failed) {
            $this->error('Deployment readiness check failed.');

            return self::FAILURE;
        }

        $this->info('Deployment readiness check passed.');

        return self::SUCCESS;
    }

    private function bytes(string|false $value): int
    {
        if ($value === false || $value === '' || $value === '-1') {
            return $value === '-1' ? PHP_INT_MAX : 0;
        }

        $unit = strtolower(substr($value, -1));
        $number = (int) $value;

        return match ($unit) {
            'g' => $number * 1024 * 1024 * 1024,
            'm' => $number * 1024 * 1024,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
