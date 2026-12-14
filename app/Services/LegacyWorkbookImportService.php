<?php

namespace App\Services;

use App\Models\ActualExpense;
use App\Models\Billing;
use App\Models\BillingLine;
use App\Models\BudgetLine;
use App\Models\BudgetRequest;
use App\Models\ChargeType;
use App\Models\Container;
use App\Models\ContainerDeposit;
use App\Models\CustomsEntry;
use App\Models\LegacyImport;
use App\Models\Payment;
use App\Models\ReleasingBatch;
use App\Models\Shipment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class LegacyWorkbookImportService
{
    public function __construct(
        private MasterDataResolver $masters,
        private ContainerParser $containers,
        private EntryParser $entries
    ) {}

    public function profiles(): array
    {
        return [
            'incoming_shipments' => [
                'label' => 'Incoming Shipments Data', 'sheet' => 'INCOMING SHIPMENTS DATA', 'start' => 4, 'entry' => 'A',
                'map' => ['entry_raw' => 'A', 'date_filed' => 'B', 'container_qty' => 'C', 'container_size' => 'D', 'shipping_line' => 'E', 'bl_no' => 'F', 'containers' => 'G', 'commodity' => 'H', 'consignee' => 'I', 'consignor' => 'J', 'eta' => 'K', 'port' => 'L', 'selectivity' => 'M', 'status' => 'N', 'delivery_location' => 'O', 'delivery_date' => 'P', 'notations' => 'Q', 'local_charges' => 'R', 'condep' => 'S', 'efs' => 'T', 'shipping_charge_status' => 'U', 'shipping_notes' => 'V', 'customs_amount' => 'W', 'customs_status' => 'X', 'customs_notes' => 'Y'],
                'corrections' => [['row' => 175, 'field' => 'entry_raw', 'from' => 'C-10710', 'to' => 'C-10710-DUP2', 'message' => 'The source repeats C-10710 for a different B/L; the second record is preserved as C-10710-DUP2.']],
            ],
            'mnl_shipments' => [
                'label' => '2026 MNL Shipments', 'sheet' => '2026 MNL SHIPMENTS', 'start' => 4, 'entry' => 'A',
                'map' => ['entry_raw' => 'A', 'date_filed' => 'B', 'container_qty' => 'C', 'container_size' => 'D', 'shipping_line' => 'E', 'bl_no' => 'F', 'containers' => 'G', 'commodity' => 'H', 'consignee' => 'I', 'consignor' => 'J', 'eta' => 'K', 'port' => 'L', 'selectivity' => 'M', 'status' => 'N', 'notations' => 'O', 'local_charges' => 'P', 'condep' => 'Q', 'efs' => 'R', 'shipping_charge_status' => 'S', 'shipping_notes' => 'T', 'customs_amount' => 'U', 'customs_status' => 'V', 'customs_notes' => 'W', 'billing_amount' => 'X', 'billing_status' => 'Y'],
            ],
            'condep_status' => [
                'label' => 'Container Deposit Status', 'sheet' => 'CONDEP STATUS', 'start' => 2, 'entry' => 'A',
                'map' => ['entry_raw' => 'A', 'deposit_date' => 'B', 'shipping_line' => 'C', 'consignee' => 'D', 'bl_no' => 'E', 'containers' => 'F', 'container_qty' => 'G', 'condep' => 'H', 'deposit_status' => 'I', 'port' => 'J'],
                'corrections' => [['row' => 147, 'field' => 'entry_raw', 'from' => 'C-10710', 'to' => 'C-10710-DUP2', 'message' => 'This deposit row uses the second C-10710 B/L and is linked to the preserved C-10710-DUP2 record.']],
            ],
            'storage_detention' => [
                'label' => 'Davao Storage & Detention', 'sheet' => 'DAVAO- STORAGE & DETENTION', 'start' => 3, 'entry' => 'B',
                'map' => ['entry_raw' => 'B', 'consignee' => 'C', 'consignor' => 'D', 'shipping_line' => 'E', 'bl_no' => 'F', 'port' => 'G', 'commodity' => 'H', 'container_qty' => 'I', 'container_size' => 'J', 'selectivity' => 'K', 'vessel' => 'L', 'storage_last_date' => 'M', 'extended_storage_date' => 'N', 'do_last_date' => 'O', 'detention_terms' => 'P', 'trucking' => 'Q', 'released_date' => 'R', 'pull_out_date' => 'S', 'delivery_location' => 'T', 'status' => 'U', 'notations' => 'V'],
                'corrections' => [['row' => 15, 'field' => 'released_date', 'from' => '1930-05-29', 'to' => '2026-05-29', 'message' => 'Corrected an obvious 1930 date typo to 2026-05-29 using the adjacent storage and pull-out dates.']],
            ],
            'releasing_monitoring' => [
                'label' => 'Releasing Budget & Monitoring', 'sheet' => 'RELEASING', 'start' => 6, 'entry' => 'B', 'max' => 20,
                'map' => ['entry_raw' => 'B', 'consignee' => 'C', 'consignor' => 'D', 'bl_no' => 'E', 'containers' => 'F', 'port' => 'G', 'commodity' => 'H', 'container_qty' => 'I', 'container_size' => 'J', 'selectivity' => 'K', 'delivery_location' => 'O', 'eta' => 'P', 'storage_last_date' => 'R', 'do_last_date' => 'S', 'detention_terms' => 'T', 'detention_start_date' => 'U', 'trucking' => 'V', 'released_date' => 'W', 'pull_out_date' => 'X', 'status' => 'Y', 'etrade_status' => 'Z', 'portal_status' => 'AA', 'folder_location' => 'AB', 'examiner_code' => 'AC', 'examiner_name' => 'AD', 'appraiser_code' => 'AE', 'appraiser_name' => 'AF', 'notations' => 'AG'],
                'budget_summary_offset' => 42,
                'budget_lines' => ['ARRASTRE' => 'C', 'XRAY' => 'D', 'STORAGE' => 'E', 'DEA_FOR_GROUND' => 'F', 'SOP' => 'G', 'PPA_WHARFAGE' => 'H'],
                'actual_expenses' => ['ARRASTRE' => 'L', 'XRAY' => 'M', 'STORAGE' => 'N', 'DEA_FOR_GROUND' => 'O', 'SOP' => 'P', 'PPA_WHARFAGE' => 'Q'],
            ],
        ];
    }

    public function analyze(string $absolutePath, string $profileKey): array
    {
        $profile = $this->profile($profileKey);
        $rows = $this->extractRows($absolutePath, $profile);
        $warnings = [];
        $errors = [];
        $valid = 0;
        $seenContainers = [];
        $seenEntries = [];

        foreach ($rows as $index => $row) {
            $rowNo = $row['_source_row'] ?? ($profile['start'] + $index);
            $errorCount = count($errors);
            $entry = $this->entries->parse($row['entry_raw'] ?? '');
            $entryKey = $entry['entry_no'];

            if ((! $entry['entry_no'] || $entry['entry_no'] === '-') && ! empty($row['bl_no'])) {
                $warnings[] = ['row' => $rowNo, 'field' => 'entry_no', 'message' => 'Missing entry number; a stable legacy placeholder will be generated from the B/L number.'];
                $entryKey = $this->legacyEntryNumber((string) $row['bl_no']);
            } elseif (! $entry['entry_no']) {
                $errors[] = ['row' => $rowNo, 'field' => 'entry_no', 'message' => 'Missing entry number.'];

                continue;
            } elseif (! preg_match('/^[A-Z]+-?[A-Z0-9\-]+$/', $entry['entry_no'])) {
                $warnings[] = ['row' => $rowNo, 'field' => 'entry_no', 'message' => 'Unusual entry number format: '.$entry['entry_no']];
            }

            $blKey = $this->upper($row['bl_no'] ?? null);
            if (isset($seenEntries[$entryKey]) && $seenEntries[$entryKey]['bl'] !== $blKey) {
                $errors[] = ['row' => $rowNo, 'field' => 'entry_no', 'message' => "Duplicate entry number with a different B/L also appears on row {$seenEntries[$entryKey]['row']}."];
            } elseif (isset($seenEntries[$entryKey])) {
                $warnings[] = ['row' => $rowNo, 'field' => 'entry_no', 'message' => "Entry number and B/L also appear on row {$seenEntries[$entryKey]['row']}; data will be reconciled into the same record."];
            } else {
                $seenEntries[$entryKey] = ['row' => $rowNo, 'bl' => $blKey];
            }

            foreach ($row['_corrections'] ?? [] as $correction) {
                $warnings[] = ['row' => $rowNo, 'field' => $correction['field'], 'message' => $correction['message']];
            }

            foreach ($this->dateFields() as $field) {
                if (! empty($row[$field]) && ($year = (int) substr((string) $row[$field], 0, 4)) && ($year < 2000 || $year > (int) date('Y') + 5)) {
                    $errors[] = ['row' => $rowNo, 'field' => $field, 'message' => 'Suspicious date: '.$row[$field]];
                }
            }
            $this->validateDateOrder($row, $rowNo, $errors);

            if (! empty($row['shipping_line'])) {
                $normalized = $this->masters->normalize($row['shipping_line']);
                if (isset(config('shipment.shipping_line_aliases')[$normalized])) {
                    $warnings[] = ['row' => $rowNo, 'field' => 'shipping_line', 'message' => $normalized.' will be normalized to '.config('shipment.shipping_line_aliases')[$normalized]];
                }
            }

            if (! empty($row['billing_status']) && $this->number($row['billing_amount'] ?? null) === null) {
                $warnings[] = ['row' => $rowNo, 'field' => 'billing_amount', 'message' => 'Billing status is present without a billing amount; no client invoice will be created.'];
            }

            if ($profileKey === 'releasing_monitoring'
                && ($existingEntry = CustomsEntry::where('entry_no', $entryKey)->first())) {
                $existingBudget = $this->findLegacyBudget($existingEntry);
                $target = $existingBudget
                    ? "existing budget {$existingBudget->budget_no} ({$existingBudget->status})"
                    : "existing customs entry {$existingEntry->display_entry}";
                $warnings[] = [
                    'row' => $rowNo,
                    'field' => 'entry_no',
                    'message' => "This business row matches {$target}; review it before committing changed workbook data.",
                ];
            }

            $parsedContainers = $this->containers->parse((string) ($row['containers'] ?? ''));
            if (! empty($row['containers']) && ! $parsedContainers) {
                $warnings[] = ['row' => $rowNo, 'field' => 'containers', 'message' => 'No standard container number could be parsed; manual review recommended.'];
            }
            foreach ($parsedContainers as $containerNo) {
                if (isset($seenContainers[$containerNo])) {
                    $warnings[] = ['row' => $rowNo, 'field' => 'containers', 'message' => "$containerNo also appears on row {$seenContainers[$containerNo]}; it will be shared between entries."];
                } else {
                    $seenContainers[$containerNo] = $rowNo;
                }
            }

            if (count($errors) === $errorCount) {
                $valid++;
            }
        }

        return [
            'rows_detected' => count($rows),
            'rows_valid' => $valid,
            'rows_warning' => count(array_unique(array_column($warnings, 'row'))),
            'rows_error' => count(array_unique(array_column($errors, 'row'))),
            'sample' => array_slice($rows, 0, 10),
            'warnings' => array_slice($warnings, 0, 100),
            'errors' => array_slice($errors, 0, 100),
        ];
    }

    public function commit(LegacyImport $import): array
    {
        return DB::transaction(function () use ($import) {
            $lockedImport = LegacyImport::whereKey($import->id)->lockForUpdate()->firstOrFail();
            if ($lockedImport->committed_at) {
                throw ValidationException::withMessages(['workbook' => 'This import has already been committed.']);
            }
            $path = Storage::disk('local')->path($lockedImport->file_path);
            if (! is_file($path) || ! is_readable($path)) {
                throw ValidationException::withMessages(['workbook' => 'The uploaded workbook is missing or unreadable. Upload it again.']);
            }
            $hash = hash_file('sha256', $path);
            $claimed = DB::table('legacy_import_commits')->insertOrIgnore([
                'profile' => $lockedImport->profile,
                'content_hash' => $hash,
                'legacy_import_id' => $lockedImport->id,
                'created_at' => now(),
            ]);
            if (! $claimed) {
                $previous = DB::table('legacy_import_commits')->where('profile', $lockedImport->profile)->where('content_hash', $hash)->value('legacy_import_id');
                throw ValidationException::withMessages(['workbook' => "This workbook was already committed as import #{$previous}. Review the existing records before uploading corrected data."]);
            }

            return $this->commitWorkbook($lockedImport);
        });
    }

    private function commitWorkbook(LegacyImport $import): array
    {
        $profile = $this->profile($import->profile);
        $path = Storage::disk('local')->path($import->file_path);
        $analysis = $this->analyze($path, $import->profile);
        if ($analysis['rows_error'] > 0) {
            throw ValidationException::withMessages([
                'workbook' => 'The workbook has validation errors. Correct and analyze it again before importing.',
            ]);
        }

        $rows = $this->extractRows($path, $profile);
        $batch = $import->profile === 'releasing_monitoring' ? $this->releasingBatch($import) : null;
        $created = 0;
        $updated = 0;
        $skipped = 0;
        $rowErrors = [];

        foreach ($rows as $index => $row) {
            try {
                DB::transaction(function () use ($row, $import, $batch, &$created, &$updated) {
                    $parsedEntry = $this->entries->parse($row['entry_raw'] ?? '');
                    if ((! $parsedEntry['entry_no'] || $parsedEntry['entry_no'] === '-') && ! empty($row['bl_no'])) {
                        $parsedEntry['entry_no'] = $this->legacyEntryNumber((string) $row['bl_no']);
                    }
                    if (! $parsedEntry['entry_no']) {
                        throw new \RuntimeException('Missing entry number.');
                    }

                    $entry = CustomsEntry::firstOrNew(['entry_no' => $parsedEntry['entry_no']]);
                    $closedJobs = app(ClosedJobGuard::class);
                    if ($entry->exists) {
                        $closedJobs->assertEntryOpen($entry);
                    }
                    $entryIsNew = ! $entry->exists;
                    $consignee = $this->masters->consignee($row['consignee'] ?? null);
                    $consignor = $this->masters->consignor($row['consignor'] ?? null);
                    $line = $this->masters->shippingLine($row['shipping_line'] ?? null);
                    $port = $this->masters->port($row['port'] ?? null);
                    $trucking = $this->masters->truckingProvider($row['trucking'] ?? null);
                    $examiner = $this->masters->customsPersonnel($row['examiner_code'] ?? null, $row['examiner_name'] ?? null, 'EXAMINER');
                    $appraiser = $this->masters->customsPersonnel($row['appraiser_code'] ?? null, $row['appraiser_name'] ?? null, 'APPRAISER');
                    $bl = $this->text($row['bl_no'] ?? null);
                    $shipment = $entry->exists
                        ? $entry->shipment
                        : ($bl ? Shipment::firstOrNew(['bl_no' => $bl]) : new Shipment(['shipment_ref' => (string) Str::uuid()]));
                    if ($shipment->exists) {
                        $closedJobs->assertShipmentOpen($shipment);
                    }
                    if (! $shipment->shipment_ref) {
                        $shipment->shipment_ref = (string) Str::uuid();
                    }
                    $shipment->fill([
                        'consignee_id' => $consignee?->id ?? $shipment->consignee_id, 'consignor_id' => $consignor?->id ?? $shipment->consignor_id,
                        'shipping_line_id' => $line?->id ?? $shipment->shipping_line_id, 'vessel' => $row['vessel'] ?? $shipment->vessel,
                        'eta' => $row['eta'] ?? $shipment->eta, 'commodity' => $row['commodity'] ?? $shipment->commodity,
                        'destination_port_id' => $port?->id ?? $shipment->destination_port_id, 'delivery_location' => $row['delivery_location'] ?? $shipment->delivery_location,
                        'shipment_status' => $this->normalizeStatus($row['status'] ?? $shipment->shipment_status),
                        'notes' => $row['notations'] ?? $shipment->notes, 'created_by' => $shipment->created_by ?? $import->created_by,
                    ]);
                    $shipment->save();

                    $entry->fill([
                        'shipment_id' => $shipment->id, 'split_label' => $parsedEntry['split_label'] ?? $entry->split_label,
                        'cargo_quantity' => $this->quantity($row['container_qty'] ?? null),
                        'cargo_quantity_unit' => $this->quantityUnit($row['container_size'] ?? null),
                        'date_filed' => $row['date_filed'] ?? $entry->date_filed, 'port_id' => $port?->id ?? $entry->port_id,
                        'selectivity' => $this->upper($row['selectivity'] ?? $entry->selectivity),
                        'status' => $this->normalizeStatus($row['status'] ?? $entry->status),
                        'storage_last_date' => $row['storage_last_date'] ?? $entry->storage_last_date,
                        'extended_storage_date' => $row['extended_storage_date'] ?? $entry->extended_storage_date,
                        'do_last_date' => $row['do_last_date'] ?? $entry->do_last_date,
                        'detention_start_date' => $row['detention_start_date'] ?? $entry->detention_start_date,
                        'detention_terms' => $row['detention_terms'] ?? $entry->detention_terms,
                        'trucking_provider_id' => $trucking?->id ?? $entry->trucking_provider_id,
                        'released_date' => $row['released_date'] ?? $entry->released_date,
                        'pull_out_date' => $row['pull_out_date'] ?? $entry->pull_out_date,
                        'delivery_date' => $row['delivery_date'] ?? $entry->delivery_date,
                        'current_stage' => $this->stageFromRow($row, $entry->current_stage),
                        'portal_status' => $row['portal_status'] ?? $entry->portal_status,
                        'folder_location' => $row['folder_location'] ?? $entry->folder_location,
                        'examiner_id' => $examiner?->id ?? $entry->examiner_id,
                        'appraiser_id' => $appraiser?->id ?? $entry->appraiser_id,
                        'annotation' => $row['notations'] ?? $entry->annotation,
                    ]);
                    $entry->save();

                    $containerIds = [];
                    foreach ($this->containers->parse((string) ($row['containers'] ?? '')) as $containerNo) {
                        $container = Container::firstOrCreate(['container_no' => $containerNo], ['size' => $this->text($row['container_size'] ?? null), 'status' => 'ACTIVE']);
                        if (! $container->size && ! empty($row['container_size'])) {
                            $container->update(['size' => $this->text($row['container_size'])]);
                        }
                        $containerIds[] = $container->id;
                    }
                    $entry->containers()->syncWithoutDetaching($containerIds);
                    $this->importDeposit($entry, $line, $containerIds, $row);
                    $this->importActualExpenses($entry, $row, $import->created_by);
                    $this->importBilling($shipment, $entry, $row);
                    $this->importReleasingFinance($entry, $row, $import, $batch);
                    $entryIsNew ? $created++ : $updated++;
                });
            } catch (\Throwable $exception) {
                $skipped++;
                $rowErrors[] = ['row' => $row['_source_row'] ?? ($profile['start'] + $index), 'message' => $exception->getMessage()];
            }
        }

        $import->update([
            'status' => $skipped ? 'COMMITTED WITH ERRORS' : 'COMMITTED',
            'committed_at' => now(),
            'error_report' => $rowErrors,
        ]);

        return compact('created', 'updated', 'skipped', 'rowErrors');
    }

    private function importDeposit(CustomsEntry $entry, $line, array $containerIds, array $row): void
    {
        $amount = $this->number($row['condep'] ?? null);
        if ($amount === null) {
            return;
        }
        $sourceStatus = $this->upper($row['deposit_status'] ?? null);
        $containerId = $containerIds[0] ?? null;
        $deposit = $containerId
            ? ContainerDeposit::firstOrNew(['customs_entry_id' => $entry->id, 'container_id' => $containerId])
            : ContainerDeposit::where('customs_entry_id', $entry->id)
                ->where('amount', $amount)
                ->orderByRaw('container_id IS NOT NULL DESC')
                ->first();
        $deposit ??= new ContainerDeposit(['customs_entry_id' => $entry->id, 'container_id' => null]);
        $status = match (true) {
            $sourceStatus === 'REFUNDED' => 'REFUNDED',
            $sourceStatus === 'ON PROCESS' => 'FOR REFUND',
            $sourceStatus === 'FOLLOW-UP' => 'FOLLOW-UP',
            ! $sourceStatus && $deposit->exists => $deposit->status,
            $amount > 0 => 'PAID',
            default => 'NOT REQUIRED',
        };
        $deposit->fill([
            'shipping_line_id' => $line?->id ?? $deposit->shipping_line_id, 'amount' => $amount,
            'status' => $status,
            'paid_at' => $row['deposit_date'] ?? $deposit->paid_at,
            'for_refund_at' => $status === 'FOR REFUND' ? ($deposit->for_refund_at ?? null) : $deposit->for_refund_at,
            'refunded_at' => $status === 'REFUNDED' ? $deposit->refunded_at : null,
            'refund_amount' => $status === 'REFUNDED' ? $amount : null,
            'notes' => $sourceStatus ? 'Legacy workbook status: '.$sourceStatus : ($deposit->notes ?? 'Legacy workbook status was blank.'),
        ])->save();

        if (! $containerId && $deposit->container_id) {
            ContainerDeposit::where('customs_entry_id', $entry->id)
                ->whereNull('container_id')
                ->where('amount', $amount)
                ->whereKeyNot($deposit->id)
                ->delete();
        }
    }

    private function importActualExpenses(CustomsEntry $entry, array $row, ?int $createdBy): void
    {
        foreach (['LOCAL_CHARGES' => ['local_charges', 'shipping_charge_status', 'shipping_notes'], 'EFS' => ['efs', 'shipping_charge_status', 'shipping_notes'], 'CUSTOMS_DUTIES' => ['customs_amount', 'customs_status', 'customs_notes']] as $code => [$field, $statusField, $notesField]) {
            $amount = $this->number($row[$field] ?? null);
            if ($amount === null || $amount <= 0) {
                continue;
            }
            $charge = ChargeType::firstOrCreate(['code' => $code], ['name' => str_replace('_', ' ', $code), 'category' => 'OPERATIONS', 'default_unit' => 'FIXED']);
            $date = $row['date_filed'] ?? $row['eta'] ?? today()->toDateString();
            ActualExpense::updateOrCreate(
                ['customs_entry_id' => $entry->id, 'budget_request_id' => null, 'charge_type_id' => $charge->id, 'expense_date' => $date],
                ['amount' => $amount, 'created_by' => $createdBy, 'notes' => trim('Imported operational charge. Status: '.($row[$statusField] ?? 'not recorded').'. '.($row[$notesField] ?? ''))]
            );
        }
    }

    private function importBilling(Shipment $shipment, CustomsEntry $entry, array $row): void
    {
        $explicit = $this->number($row['billing_amount'] ?? null);
        if ($explicit === null || $explicit <= 0) {
            return;
        }

        $total = $explicit;
        $importedStatus = $this->billingStatus($row['billing_status'] ?? null);
        $billing = Billing::query()
            ->where('shipment_id', $shipment->id)
            ->where('customs_entry_id', $entry->id)
            ->whereDate('billing_date', $entry->date_filed ?? today())
            ->lockForUpdate()
            ->first();
        if (! $billing) {
            $billing = Billing::create([
                'shipment_id' => $shipment->id,
                'customs_entry_id' => $entry->id,
                'billing_date' => $entry->date_filed ?? today(),
                'amount' => $total,
                'status' => 'PENDING',
                'notes' => 'Imported from legacy workbook',
            ]);
        }
        if (! $billing->wasRecentlyCreated) {
            $paid = (float) $billing->payments()->sum('amount');
            if ($paid > $total + 0.005) {
                throw ValidationException::withMessages([
                    'billing_amount' => 'Imported invoice amount cannot be reduced below payments already received.',
                ]);
            }
            $billing->update(['amount' => $total]);
        }
        $charge = ChargeType::firstOrCreate(['code' => 'LEGACY_CLIENT_BILLING'], ['name' => 'Legacy Client Billing', 'category' => 'BILLING', 'default_unit' => 'FIXED']);
        BillingLine::updateOrCreate(['billing_id' => $billing->id, 'charge_type_id' => $charge->id], ['description' => $charge->name, 'amount' => $total]);

        if ($importedStatus === 'PAID') {
            $legacyReference = 'LEGACY-'.$billing->id;
            $otherPaid = (float) $billing->payments()
                ->where(fn ($query) => $query->whereNull('reference_no')->orWhere('reference_no', '!=', $legacyReference))
                ->sum('amount');
            if ($otherPaid > $total + 0.005) {
                throw ValidationException::withMessages([
                    'billing_amount' => 'Imported invoice amount cannot be lower than payments already received.',
                ]);
            }
            if ($otherPaid + 0.005 < $total) {
                Payment::updateOrCreate(
                    ['billing_id' => $billing->id, 'reference_no' => $legacyReference],
                    [
                        'amount' => round($total - $otherPaid, 2),
                        'payment_date' => $entry->date_filed ?? today(),
                        'notes' => 'Imported legacy settlement',
                    ]
                );
            }
        }

        $paid = (float) $billing->payments()->sum('amount');
        $billing->update(['status' => $paid >= $total ? 'PAID' : ($paid > 0 ? 'PARTIAL' : 'PENDING')]);
    }

    private function releasingBatch(LegacyImport $import): ReleasingBatch
    {
        $from = today();
        $to = today();
        if (preg_match('/([A-Z]+)\s+(\d{1,2})-(\d{1,2}),\s*(\d{4})/i', $import->original_name, $match)) {
            try {
                $from = Carbon::createFromFormat('F j Y', "{$match[1]} {$match[2]} {$match[4]}")->startOfDay();
                $to = Carbon::createFromFormat('F j Y', "{$match[1]} {$match[3]} {$match[4]}")->startOfDay();
            } catch (\Throwable) {
                $from = today();
                $to = today();
            }
        }

        return ReleasingBatch::firstOrCreate(
            ['batch_code' => 'LEGACY-REL-'.$import->id],
            ['date_from' => $from, 'date_to' => $to, 'status' => 'OPEN', 'notes' => 'Imported from '.$import->original_name, 'created_by' => $import->created_by]
        );
    }

    private function importReleasingFinance(CustomsEntry $entry, array $row, LegacyImport $import, ?ReleasingBatch $batch): void
    {
        if (! $batch) {
            return;
        }
        $batch->entries()->syncWithoutDetaching([$entry->id]);

        $sourceLines = array_map(fn ($value) => $this->number($value), $row['_budget_lines'] ?? []);
        $hasSourceLines = count(array_filter($sourceLines, fn ($amount) => $amount !== null)) > 0;
        $lines = array_filter($sourceLines, fn ($amount) => $amount !== null && $amount > 0);
        $expenses = array_filter(
            array_map(fn ($value) => $this->number($value), $row['_actual_expenses'] ?? []),
            fn ($amount) => $amount !== null && $amount > 0
        );
        if (! $hasSourceLines && ! $expenses) {
            return;
        }

        $budget = $this->findLegacyBudget($entry, true);
        $budgetNo = $budget?->budget_no ?? $this->legacyBudgetNumber($entry);
        if ($budget && $budget->status !== 'DRAFT') {
            throw ValidationException::withMessages([
                'budget_lines' => "Existing budget {$budgetNo} is {$budget->status}; imported changes cannot replace a reviewed or funded budget.",
            ]);
        }
        if (! $budget && ! $lines && ! $expenses) {
            return;
        }
        if (! $budget) {
            $budget = BudgetRequest::create([
                'budget_no' => $budgetNo,
                'customs_entry_id' => $entry->id,
                'releasing_batch_id' => $batch->id,
                'status' => 'DRAFT',
                'cash_on_hand' => 0,
                'already_paid' => 0,
                'requested_by' => $import->created_by,
                'requested_at' => now(),
                'notes' => 'Imported draft from the workbook budget summary. Review before submission or approval.',
            ]);
        }

        foreach ($sourceLines as $code => $amount) {
            if ($amount === null) {
                continue;
            }

            if ($amount <= 0) {
                $chargeId = ChargeType::where('code', $code)->value('id');
                if ($chargeId) {
                    BudgetLine::where('budget_request_id', $budget->id)
                        ->where('charge_type_id', $chargeId)
                        ->delete();
                }

                continue;
            }

            $charge = $this->legacyCharge($code);
            BudgetLine::updateOrCreate(
                ['budget_request_id' => $budget->id, 'charge_type_id' => $charge->id],
                ['description' => $charge->name, 'unit' => 'FIXED', 'quantity' => 1, 'unit_rate' => $amount, 'vat_rate' => 0, 'amount' => round($amount, 2), 'notes' => 'Historical workbook value snapshot.']
            );
        }

        $total = (float) $budget->lines()->sum('amount');
        $budget->update(['total_budget' => $total, 'lacking_amount' => $total]);

        foreach ($expenses as $code => $amount) {
            $charge = $this->legacyCharge($code);
            ActualExpense::updateOrCreate(
                ['customs_entry_id' => $entry->id, 'budget_request_id' => $budget->id, 'charge_type_id' => $charge->id, 'expense_date' => today()->toDateString()],
                ['amount' => round($amount, 2), 'created_by' => $import->created_by, 'notes' => 'Imported from the workbook actual-expense summary; the source has no per-line expense date.']
            );
        }
    }

    private function legacyCharge(string $code): ChargeType
    {
        $names = ['XRAY' => 'X-Ray', 'DEA_FOR_GROUND' => 'DEA / For Ground', 'SOP' => 'SOP', 'PPA_WHARFAGE' => 'PPA / Wharfage'];

        return ChargeType::firstOrCreate(
            ['code' => $code],
            ['name' => $names[$code] ?? str_replace('_', ' ', $code), 'category' => 'RELEASING', 'default_unit' => 'FIXED']
        );
    }

    private function legacyBudgetNumber(CustomsEntry $entry): string
    {
        return 'LEGACY-REL-'.$entry->id;
    }

    private function findLegacyBudget(CustomsEntry $entry, bool $lockForUpdate = false): ?BudgetRequest
    {
        $stable = BudgetRequest::where('budget_no', $this->legacyBudgetNumber($entry));
        if ($lockForUpdate) {
            $stable->lockForUpdate();
        }
        $budget = $stable->first();
        if ($budget) {
            return $budget;
        }

        $legacy = BudgetRequest::where('customs_entry_id', $entry->id)
            ->where('budget_no', 'like', 'LEGACY-REL-%-'.$entry->id)
            ->orderByDesc('id');
        if ($lockForUpdate) {
            $legacy->lockForUpdate();
        }

        return $legacy->first();
    }

    private function extractRows(string $path, array $profile): array
    {
        $book = IOFactory::load($path);
        if (! $book->sheetNameExists($profile['sheet'])) {
            throw new \RuntimeException('Worksheet not found: '.$profile['sheet']);
        }
        $sheet = $book->getSheetByName($profile['sheet']);
        $end = min($sheet->getHighestDataRow(), $profile['max'] ?? $sheet->getHighestDataRow());
        $rows = [];
        $blanks = 0;
        for ($rowNo = $profile['start']; $rowNo <= $end; $rowNo++) {
            $entry = $this->cell($sheet, $profile['entry'].$rowNo);
            if ($entry === null || trim((string) $entry) === '') {
                if (++$blanks >= 30) {
                    break;
                }

                continue;
            }
            $blanks = 0;
            $row = [];
            foreach ($profile['map'] as $key => $column) {
                $row[$key] = $this->cell($sheet, $column.$rowNo);
                if (in_array($key, $this->dateFields(), true) && in_array(strtoupper(trim((string) $row[$key])), ['', '-', 'NONE', 'N/A', '#N/A', '#VALUE!'], true)) {
                    $row[$key] = null;
                }
            }
            $row['_source_row'] = $rowNo;
            foreach ($profile['corrections'] ?? [] as $correction) {
                if ($correction['row'] === $rowNo && ($row[$correction['field']] ?? null) === $correction['from']) {
                    $row[$correction['field']] = $correction['to'];
                    $row['_corrections'][] = $correction;
                    if ($correction['field'] === 'entry_raw') {
                        $row['notations'] = trim(($row['notations'] ?? '').' '.$correction['message']);
                    }
                }
            }
            if (isset($profile['budget_summary_offset'])) {
                $summaryRow = $rowNo + $profile['budget_summary_offset'];
                foreach ($profile['budget_lines'] as $code => $column) {
                    $row['_budget_lines'][$code] = $this->cell($sheet, $column.$summaryRow);
                }
                foreach ($profile['actual_expenses'] as $code => $column) {
                    $row['_actual_expenses'][$code] = $this->cell($sheet, $column.$summaryRow);
                }
            }
            $rows[] = $row;
        }

        $book->disconnectWorksheets();

        return $rows;
    }

    private function cell($sheet, string $address)
    {
        $cell = $sheet->getCell($address);
        $value = $cell->getValue();
        if (is_string($value) && str_starts_with($value, '=')) {
            $cached = $cell->getOldCalculatedValue();
            if ($cached !== null) {
                $value = $cached;
            } else {
                try {
                    $value = $cell->getCalculatedValue();
                } catch (\Throwable) {
                    return null;
                }
            }
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if (is_numeric($value) && ExcelDate::isDateTime($cell, $value)) {
            try {
                return ExcelDate::excelToDateTimeObject($value)->format('Y-m-d');
            } catch (\Throwable) {
            }
        }

        return is_string($value) ? trim($value) : $value;
    }

    private function dateFields(): array
    {
        return ['date_filed', 'eta', 'delivery_date', 'storage_last_date', 'extended_storage_date', 'do_last_date', 'detention_start_date', 'released_date', 'pull_out_date', 'deposit_date'];
    }

    private function validateDateOrder(array $row, int $rowNo, array &$errors): void
    {
        $pairs = [
            ['date_filed', 'released_date', 'Release date cannot be before the filing date.'],
            ['storage_last_date', 'extended_storage_date', 'Extended storage date cannot be before the storage deadline.'],
            ['released_date', 'pull_out_date', 'Pull-out date cannot be before the release date.'],
            ['pull_out_date', 'delivery_date', 'Delivery date cannot be before the pull-out date.'],
        ];

        foreach ($pairs as [$earlier, $later, $message]) {
            if (empty($row[$earlier]) || empty($row[$later])) {
                continue;
            }

            try {
                if (Carbon::parse($row[$later])->startOfDay()->lt(Carbon::parse($row[$earlier])->startOfDay())) {
                    $errors[] = ['row' => $rowNo, 'field' => $later, 'message' => $message];
                }
            } catch (\Throwable) {
                $errors[] = ['row' => $rowNo, 'field' => $later, 'message' => 'Invalid date value: '.$row[$later]];
            }
        }
    }

    private function profile(string $key): array
    {
        $profiles = $this->profiles();
        if (! isset($profiles[$key])) {
            throw new \InvalidArgumentException('Unknown import profile.');
        }

        return $profiles[$key];
    }

    private function quantityUnit($value): string
    {
        $unit = $this->upper($value) ?? '';

        return match (true) {
            str_contains($unit, 'PACKAGE'), str_contains($unit, 'PKG') => 'PACKAGE',
            str_contains($unit, 'RT') => 'RT',
            str_contains($unit, 'CBM'), str_contains($unit, 'LCL') => 'CBM',
            default => 'CONTAINER',
        };
    }

    private function text($value): ?string
    {
        return $value === null || $value === '' ? null : trim((string) $value);
    }

    private function upper($value): ?string
    {
        $text = $this->text($value);

        return $text ? strtoupper($text) : null;
    }

    private function number($value): ?float
    {
        if ($value === null || $value === '' || $value === '-') {
            return null;
        }
        if (is_numeric($value)) {
            return (float) $value;
        }
        $normalized = preg_replace('/[^0-9.\-]/', '', (string) $value);

        return is_numeric($normalized) ? (float) $normalized : null;
    }

    private function quantity($value): ?float
    {
        if (is_numeric($value)) {
            return (float) $value;
        }
        if (preg_match('/^\s*(\d+(?:\.\d+)?)\s*[Xx]\s*(?:20|40|45)\s*$/', (string) $value, $match)) {
            return (float) $match[1];
        }

        return null;
    }

    private function normalizeStatus($value): string
    {
        $status = $this->upper($value) ?? 'ON PROCESS';

        return str_contains($status, 'RELEASE') ? 'RELEASED' : (str_contains($status, 'CLOSE') ? 'CLOSED' : $status);
    }

    private function stageFromStatus($value, $fallback): string
    {
        return match ($this->normalizeStatus($value)) {
            'RELEASED' => 'RELEASED',
            'CLOSED' => 'CLOSED',
            default => $fallback ?: 'FILED',
        };
    }

    private function stageFromRow(array $row, $fallback): string
    {
        $statusStage = $this->stageFromStatus($row['status'] ?? null, $fallback);
        if (in_array($statusStage, ['RELEASED', 'CLOSED'], true)) {
            return $statusStage;
        }

        $etrade = $this->upper($row['etrade_status'] ?? null);

        return match (true) {
            $etrade && str_contains($etrade, 'PAID') => 'PAID',
            $etrade && str_contains($etrade, 'ASSESS') => 'ASSESSED',
            $etrade && str_contains($etrade, 'SELECT') => 'SELECTED',
            $etrade && str_contains($etrade, 'REGISTER') => 'REGISTERED',
            default => $statusStage,
        };
    }

    private function legacyEntryNumber(string $bl): string
    {
        $normalized = preg_replace('/[^A-Z0-9]+/', '', strtoupper($bl));

        return 'LEGACY-CONDEP-'.substr($normalized ?: hash('sha256', $bl), 0, 80);
    }

    private function billingStatus($value): string
    {
        $status = $this->upper($value);

        return $status && (str_contains($status, 'RECEIVED') || str_contains($status, 'PAID')) ? 'PAID' : 'PENDING';
    }
}
