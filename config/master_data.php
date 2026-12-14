<?php

use App\Models\Bank;
use App\Models\ChargeType;
use App\Models\Consignee;
use App\Models\Consignor;
use App\Models\CustomsPersonnel;
use App\Models\PaymentMethod;
use App\Models\Port;
use App\Models\SelectivityOption;
use App\Models\ShippingLine;
use App\Models\TruckingProvider;
use App\Models\WorkflowStatus;

return [
    'consignees' => ['label' => 'Consignees', 'model' => Consignee::class, 'fields' => ['code', 'name', 'tin', 'address', 'contact_person', 'phone', 'email'], 'required' => ['name']],
    'consignors' => ['label' => 'Consignors / Shippers', 'model' => Consignor::class, 'fields' => ['code', 'name', 'address', 'contact_person', 'phone', 'email'], 'required' => ['name']],
    'shipping-lines' => ['label' => 'Shipping Lines', 'model' => ShippingLine::class, 'fields' => ['code', 'name'], 'required' => ['name']],
    'ports' => ['label' => 'Destination Ports', 'model' => Port::class, 'fields' => ['code', 'name', 'location'], 'required' => ['code', 'name']],
    'banks' => ['label' => 'Banks', 'model' => Bank::class, 'fields' => ['code', 'name'], 'required' => ['name']],
    'selectivities' => [
        'label' => 'Selectivity', 'model' => SelectivityOption::class,
        'fields' => ['code', 'name', 'color', 'sort_order'], 'required' => ['code', 'name', 'color', 'sort_order'],
        'field_types' => ['color' => 'color', 'sort_order' => 'number'],
        'description' => 'Colors and choices used on customs entries, rates, reports, and dashboard charts.',
    ],
    'statuses' => [
        'label' => 'Operational Statuses', 'model' => WorkflowStatus::class,
        'fields' => ['scope', 'code', 'name', 'color', 'sort_order'], 'required' => ['scope', 'code', 'name', 'color', 'sort_order'],
        'field_types' => ['scope' => 'select', 'color' => 'color', 'sort_order' => 'number'],
        'options' => ['scope' => ['SHIPMENT' => 'Shipment', 'CUSTOMS ENTRY' => 'Customs Entry']],
        'description' => 'Shipment statuses are selectable during shipment updates. Customs Entry statuses remain workflow-controlled.',
    ],
    'trucking-providers' => ['label' => 'Trucking Providers', 'model' => TruckingProvider::class, 'fields' => ['code', 'name', 'contact_person', 'phone'], 'required' => ['name']],
    'payment-methods' => ['label' => 'Payment Methods', 'model' => PaymentMethod::class, 'fields' => ['code', 'name'], 'required' => ['name']],
    'charge-types' => ['label' => 'Charge Types', 'model' => ChargeType::class, 'fields' => ['code', 'name', 'category', 'default_unit'], 'required' => ['code', 'name']],
    'customs-personnel' => ['label' => 'Customs Personnel', 'model' => CustomsPersonnel::class, 'fields' => ['code', 'name', 'personnel_type', 'notes'], 'required' => ['code', 'name', 'personnel_type']],
];
