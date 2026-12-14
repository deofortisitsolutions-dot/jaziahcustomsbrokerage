<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Container extends Model
{
    use Auditable,HasFactory;

    protected $guarded = [];

    public function entries()
    {
        return $this->belongsToMany(CustomsEntry::class, 'customs_entry_container')->withTimestamps();
    }

    public function deposits()
    {
        return $this->hasMany(ContainerDeposit::class);
    }
}
