<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactInquiry extends Model
{
    protected $fillable = [
        'name', 'email', 'phone', 'subject', 'message', 'status', 'ip_address',
        'user_agent', 'handled_at', 'handled_by',
    ];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function handler()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
