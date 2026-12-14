<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Auditable, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_active' => 'boolean'];
    }

    public function canPermission(string $permission): bool
    {
        $set = config('permissions.'.$this->role, []);
        if (in_array('*', $set, true)) {
            return true;
        } if (in_array($permission, $set, true)) {
            return true;
        } [$prefix] = explode('.', $permission, 2);

        return in_array($prefix.'.*', $set, true);
    }

    public function employee()
    {
        return $this->hasOne(Employee::class);
    }
}
