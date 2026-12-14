<?php

namespace App\Services;

use App\Models\Consignee;
use App\Models\Consignor;
use App\Models\CustomsPersonnel;
use App\Models\Port;
use App\Models\ShippingLine;
use App\Models\TruckingProvider;

class MasterDataResolver
{
    public function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }$v = trim(preg_replace('/\s+/', ' ', strtoupper($value)));

        return $v === '' ? null : $v;
    }

    public function consignee(?string $name): ?Consignee
    {
        return $this->resolve(Consignee::class, $name);
    }

    public function consignor(?string $name): ?Consignor
    {
        return $this->resolve(Consignor::class, $name);
    }

    public function shippingLine(?string $name): ?ShippingLine
    {
        $n = $this->normalize($name);
        if (! $n) {
            return null;
        }$n = config('shipment.shipping_line_aliases.'.$n, $n);

        return ShippingLine::firstOrCreate(['name' => $n], ['is_active' => true]);
    }

    public function port(?string $code): ?Port
    {
        $c = $this->normalize($code);
        if (! $c) {
            return null;
        }

        return Port::firstOrCreate(['code' => $c], ['name' => $c, 'is_active' => true]);
    }

    public function truckingProvider(?string $name): ?TruckingProvider
    {
        return $this->resolve(TruckingProvider::class, $name);
    }

    public function customsPersonnel(?string $code, ?string $name, string $type): ?CustomsPersonnel
    {
        $c = $this->normalize($code);
        $n = $this->normalize($name);
        if (! $c && ! $n) {
            return null;
        }if ($c) {
            return CustomsPersonnel::updateOrCreate(['code' => $c], ['name' => $n ?: $c, 'personnel_type' => $type, 'is_active' => true]);
        }$existing = CustomsPersonnel::where('name', $n)->where('personnel_type', $type)->first();

        return $existing ?: CustomsPersonnel::create(['code' => $type.'-'.substr(hash('sha256', $n), 0, 12), 'name' => $n, 'personnel_type' => $type, 'is_active' => true]);
    }

    private function resolve(string $class, ?string $name)
    {
        $n = $this->normalize($name);

        return $n ? $class::firstOrCreate(['name' => $n], ['is_active' => true]) : null;
    }
}
