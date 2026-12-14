<?php

namespace App\Support\Traits;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

trait Auditable
{
    protected static function bootAuditable(): void
    {
        static::created(fn (Model $m) => static::writeAudit($m, 'created', null, $m->getAttributes()));
        static::updated(function (Model $m) {
            $changes = $m->getChanges();
            unset($changes['updated_at']);
            $old = [];
            foreach (array_keys($changes) as $key) {
                $old[$key] = $m->getOriginal($key);
            }if ($changes) {
                static::writeAudit($m, 'updated', $old, $changes);
            }
        });
        static::deleted(fn (Model $m) => static::writeAudit($m, 'deleted', $m->getOriginal(), null));
    }

    protected static function writeAudit(Model $m, string $action, ?array $old, ?array $new): void
    {
        try {
            ActivityLog::record($m, $action, $old, $new);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
