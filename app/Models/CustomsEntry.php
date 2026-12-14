<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomsEntry extends Model
{
    use Auditable,HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['cargo_quantity' => 'decimal:3', 'date_filed' => 'date', 'storage_last_date' => 'date', 'extended_storage_date' => 'date', 'do_last_date' => 'date', 'detention_start_date' => 'date', 'released_date' => 'date', 'pull_out_date' => 'date', 'delivery_date' => 'date', 'etrade_registered_at' => 'datetime', 'etrade_selected_at' => 'datetime', 'etrade_assessed_at' => 'datetime', 'etrade_paid_at' => 'datetime'];
    }

    public function shipment()
    {
        return $this->belongsTo(Shipment::class);
    }

    public function port()
    {
        return $this->belongsTo(Port::class);
    }

    public function truckingProvider()
    {
        return $this->belongsTo(TruckingProvider::class);
    }

    public function examiner()
    {
        return $this->belongsTo(CustomsPersonnel::class, 'examiner_id');
    }

    public function appraiser()
    {
        return $this->belongsTo(CustomsPersonnel::class, 'appraiser_id');
    }

    public function containers()
    {
        return $this->belongsToMany(Container::class, 'customs_entry_container')->withTimestamps();
    }

    public function budgets()
    {
        return $this->hasMany(BudgetRequest::class);
    }

    public function expenses()
    {
        return $this->hasMany(ActualExpense::class);
    }

    public function deposits()
    {
        return $this->hasMany(ContainerDeposit::class);
    }

    public function alerts()
    {
        return $this->hasMany(SystemAlert::class);
    }

    public function documents()
    {
        return $this->hasMany(ShipmentDocument::class);
    }

    public function requirementsChecklist()
    {
        return $this->hasMany(CustomsEntryRequirement::class);
    }

    public function getDisplayEntryAttribute(): string
    {
        return trim($this->entry_no.($this->split_label ? ' ('.$this->split_label.')' : ''));
    }
}
