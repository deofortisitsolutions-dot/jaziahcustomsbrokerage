<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    use Auditable,HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['eta' => 'date', 'arrival_date' => 'date'];
    }

    public function consignee()
    {
        return $this->belongsTo(Consignee::class);
    }

    public function consignor()
    {
        return $this->belongsTo(Consignor::class);
    }

    public function shippingLine()
    {
        return $this->belongsTo(ShippingLine::class);
    }

    public function destinationPort()
    {
        return $this->belongsTo(Port::class, 'destination_port_id');
    }

    public function entries()
    {
        return $this->hasMany(CustomsEntry::class);
    }

    public function billings()
    {
        return $this->hasMany(Billing::class);
    }

    public function documents()
    {
        return $this->hasMany(ShipmentDocument::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
