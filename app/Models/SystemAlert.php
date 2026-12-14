<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class SystemAlert extends Model
{
    use Auditable;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'resolved_at' => 'datetime'];
    }

    public function entry()
    {
        return $this->belongsTo(CustomsEntry::class, 'customs_entry_id');
    }
}
