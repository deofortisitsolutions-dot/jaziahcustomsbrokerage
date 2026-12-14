<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class LegacyImport extends Model
{
    use Auditable;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['analysis' => 'array', 'error_report' => 'array', 'committed_at' => 'datetime'];
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
