<?php

namespace Database\Seeders;

use App\Models\Bank;
use App\Models\ChargeType;
use App\Models\Consignee;
use App\Models\Consignor;
use App\Models\Container;
use App\Models\CustomsEntry;
use App\Models\CustomsPersonnel;
use App\Models\PaymentMethod;
use App\Models\Port;
use App\Models\Rate;
use App\Models\Shipment;
use App\Models\ShippingLine;
use App\Models\TruckingProvider;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminPassword = env('INITIAL_ADMIN_PASSWORD');
        $admin = User::firstOrNew(['email' => env('INITIAL_ADMIN_EMAIL', 'admin@shipment.local')]);
        if (! $admin->exists && ! $adminPassword) {
            throw new \RuntimeException('INITIAL_ADMIN_PASSWORD is required when creating the administrator.');
        }
        $admin->fill(['name' => 'System Administrator', 'role' => 'admin', 'is_active' => true]);
        if (! $admin->exists) {
            $admin->password = Hash::make($adminPassword);
        }
        $admin->save();
        foreach ([['S31', 'DICT / Berth 123'], ['S32', 'TEFASCO'], ['S43', 'KTC'], ['MICP', 'Manila International Container Port'], ['CDO', 'Cagayan de Oro'], ['CEBU', 'Cebu'], ['KTC', 'KTC'], ['DICT', 'DICT']] as [$code,$name]) {
            Port::updateOrCreate(['code' => $code], ['name' => $name, 'is_active' => true]);
        }
        foreach (['JSTEEL', 'TECHNO-TRADE', 'ZAHRA'] as $n) {
            Consignee::firstOrCreate(['name' => $n], ['is_active' => true]);
        }
        foreach (['HEBEI HUAYANG', 'LUCKYSTEEL', 'SINOPEC CHEMICAL', 'SHANGHAI ASIA FOREGROUND', 'LONG SON PETROCHEMICALS CO.,LTD.'] as $n) {
            Consignor::firstOrCreate(['name' => $n], ['is_active' => true]);
        }
        foreach (['EVERGREEN', 'CNC', 'SITC', 'MAERSK', 'INTERASIA', 'WAN HAI', 'TS LINES', 'SHIPCO TRANSPORT', 'TOP LOGISTICS'] as $n) {
            ShippingLine::firstOrCreate(['name' => $n], ['is_active' => true]);
        }
        foreach (['TECHNO', 'BONGGO', 'PIATOS'] as $n) {
            TruckingProvider::firstOrCreate(['name' => $n], ['is_active' => true]);
        }
        foreach ([['CASH', 'Cash'], ['CHECK', 'Check'], ['BANK_TRANSFER', 'Bank Transfer'], ['BANK_DEPOSIT', 'Bank Deposit']] as [$c,$n]) {
            PaymentMethod::updateOrCreate(['code' => $c], ['name' => $n, 'is_active' => true]);
        }
        foreach ([['AUB', 'Asia United Bank'], ['MBT', 'Metrobank'], ['BDO', 'BDO'], ['BPI', 'BPI']] as [$c,$n]) {
            Bank::updateOrCreate(['code' => $c], ['name' => $n, 'is_active' => true]);
        }
        $charges = [
            ['ARRASTRE', 'Arrastre', 'RELEASING', 'PER CONTAINER'], ['XRAY', 'X-Ray', 'RELEASING', 'PER CONTAINER'], ['STORAGE', 'Storage', 'RELEASING', 'PER DAY'], ['PPA_WHARFAGE', 'PPA / Wharfage', 'RELEASING', 'PER CONTAINER'], ['DEA_FOR_GROUND', 'DEA / For Ground', 'RELEASING', 'PER CONTAINER'], ['CIIS', 'CIIS', 'RELEASING', 'FIXED'], ['XIP', 'XIP', 'RELEASING', 'FIXED'], ['CO_VERIFICATION', 'CO Verification', 'RELEASING', 'FIXED'], ['EPCD', 'EPCD', 'RELEASING', 'FIXED'], ['ODC_SPOT_CHECKER', 'ODC Spot Checker', 'RELEASING', 'FIXED'], ['GATE_KEEPER', 'Gate Keeper', 'RELEASING', 'FIXED'], ['WHARFINGER', 'Wharfinger', 'RELEASING', 'FIXED'], ['LABOR', 'Labor', 'OPERATIONS', 'FIXED'], ['PADLOCK', 'Padlock', 'OPERATIONS', 'PER CONTAINER'], ['CUTTING', 'Cutting', 'OPERATIONS', 'PER CONTAINER'], ['KALMAR', 'Kalmar', 'OPERATIONS', 'PER CONTAINER'], ['STRIPPING', 'Stripping', 'OPERATIONS', 'PER CONTAINER'], ['TRUCKING', 'Trucking', 'OPERATIONS', 'FIXED'], ['TUKOD', 'Tukod', 'OPERATIONS', 'FIXED'], ['PDEA_EXAMINATION', 'PDEA / Examination', 'OPERATIONS', 'PER CONTAINER'], ['SPECIAL_GATEPASS', 'Special Gatepass', 'OPERATIONS', 'FIXED'], ['EPASS', 'E-Pass', 'OPERATIONS', 'FIXED'], ['TRUCK_REPAIR', 'Truck Repair / Additional Charge', 'OPERATIONS', 'FIXED'], ['LOCAL_CHARGES', 'Local Charges / THC', 'BILLING', 'FIXED'], ['EFS', 'Emergency Fuel Surcharge', 'BILLING', 'FIXED'], ['CUSTOMS_DUTIES', 'Customs Duties', 'BILLING', 'FIXED'], ['OTHER', 'Other Expense', 'OPERATIONS', 'FIXED'],
        ];
        foreach ($charges as [$code,$name,$cat,$unit]) {
            ChargeType::updateOrCreate(['code' => $code], ['name' => $name, 'category' => $cat, 'default_unit' => $unit, 'is_active' => true]);
        }
        $personnel = [
            ['ALC', 'Sir Cali', 'EXAMINER'], ['HML', "Ma'am Hannah", 'EXAMINER'], ['MOM', 'Sir Maunda', 'EXAMINER'], ['NVA', "Ma'am Nancy", 'EXAMINER'], ['GBD', 'Sir Mandy', 'EXAMINER'], ['LYZ', "Ma'am Luisa", 'EXAMINER'], ['MRR', 'Sir Melture', 'APPRAISER'], ['MPE', "Ma'am Ping", 'APPRAISER'], ['CDF', "Ma'am Charisse", 'APPRAISER'], ['VSM', 'Sir Vince', 'APPRAISER'], ['JAS', 'Sir Joey', 'APPRAISER'],
        ];
        foreach ($personnel as [$code,$name,$type]) {
            CustomsPersonnel::updateOrCreate(['code' => $code], ['name' => $name, 'personnel_type' => $type, 'is_active' => true]);
        }
        $this->seedSampleRates();
        if (filter_var(env('SEED_DEMO_DATA', false), FILTER_VALIDATE_BOOL)) {
            $this->seedDemoTransactions();
        }
    }

    private function seedSampleRates(): void
    {
        $samples = [
            ['S31', 'ARRASTRE', '20', null, 'PER CONTAINER', 3043.9920, '2026-04-01'], ['S31', 'XRAY', '20', 'ORANGE', 'PER CONTAINER', 3801.4928, '2026-04-01'], ['S31', 'PPA_WHARFAGE', '20', null, 'PER CONTAINER', 318.1136, '2026-04-01'],
            ['S43', 'ARRASTRE', '40', null, 'PER CONTAINER', 4272.6544, '2026-05-01'], ['S43', 'XRAY', '40', null, 'PER CONTAINER', 3268.1600, '2026-05-01'], ['S43', 'PPA_WHARFAGE', '40', null, 'PER CONTAINER', 436.2736, '2026-05-01'],
            [null, 'KALMAR', null, null, 'PER CONTAINER', 300.0000, '2026-01-01'], [null, 'PADLOCK', null, null, 'PER CONTAINER', 100.0000, '2026-01-01'], [null, 'CUTTING', null, null, 'PER CONTAINER', 100.0000, '2026-01-01'], [null, 'PDEA_EXAMINATION', null, null, 'PER CONTAINER', 500.0000, '2026-01-01'],
        ];
        foreach ($samples as [$port,$charge,$size,$sel,$unit,$amt,$from]) {
            Rate::firstOrCreate(['port_id' => $port ? Port::where('code', $port)->value('id') : null, 'charge_type_id' => ChargeType::where('code', $charge)->value('id'), 'container_size' => $size, 'selectivity' => $sel, 'unit' => $unit, 'amount' => $amt, 'effective_from' => $from], ['vat_rate' => 0, 'vat_inclusive' => true, 'is_active' => true, 'notes' => 'Initial sample/migrated rate. Verify against current approved tariff before production use.']);
        }
    }

    private function seedDemoTransactions(): void
    {
        $admin = User::where('email', 'admin@shipment.local')->first();
        $j = Consignee::where('name', 'JSTEEL')->first();
        $t = Consignee::where('name', 'TECHNO-TRADE')->first();
        $ever = ShippingLine::where('name', 'EVERGREEN')->first();
        $s43 = Port::where('code', 'S43')->first();
        $sh = Shipment::firstOrCreate(['bl_no' => 'EGLV235601068642'], ['shipment_ref' => (string) Str::uuid(), 'consignee_id' => $j?->id, 'consignor_id' => Consignor::where('name', 'LUCKYSTEEL')->value('id'), 'shipping_line_id' => $ever?->id, 'eta' => '2026-08-20', 'commodity' => 'PREFABRICATED STEEL STRUCTURE', 'destination_port_id' => $s43?->id, 'shipment_status' => 'ON PROCESS', 'created_by' => $admin?->id]);
        $e = CustomsEntry::firstOrCreate(['entry_no' => 'C-29104'], ['shipment_id' => $sh->id, 'port_id' => $s43?->id, 'selectivity' => 'ORANGE', 'date_filed' => '2026-08-17', 'status' => 'ON PROCESS', 'current_stage' => 'ASSESSED']);
        foreach (['EITU9199999', 'EITU9581506', 'EGSU9549019', 'CAAU7057389', 'TXGU6561060'] as $no) {
            $c = Container::firstOrCreate(['container_no' => $no], ['size' => '40']);
            $e->containers()->syncWithoutDetaching([$c->id]);
        }
        $splitShipment = Shipment::firstOrCreate(['bl_no' => 'DEMO-SPLIT-BL'], ['shipment_ref' => (string) Str::uuid(), 'consignee_id' => $t?->id, 'shipping_line_id' => $ever?->id, 'destination_port_id' => $s43?->id, 'commodity' => 'DEMO SPLIT ENTRY', 'shipment_status' => 'ON PROCESS', 'created_by' => $admin?->id]);
        $shared = Container::firstOrCreate(['container_no' => 'EITU9179164'], ['size' => '40']);
        foreach ([['C-29144', 'SPLIT A'], ['C-29175', 'SPLIT B']] as [$no,$label]) {
            $x = CustomsEntry::firstOrCreate(['entry_no' => $no], ['shipment_id' => $splitShipment->id, 'split_label' => $label, 'port_id' => $s43?->id, 'selectivity' => 'ORANGE', 'status' => 'ON PROCESS', 'current_stage' => 'FILED']);
            $x->containers()->syncWithoutDetaching([$shared->id]);
        }
    }
}
