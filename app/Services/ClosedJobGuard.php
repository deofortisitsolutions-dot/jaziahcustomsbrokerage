<?php

namespace App\Services;

use App\Models\Container;
use App\Models\CustomsEntry;
use App\Models\Shipment;
use Illuminate\Validation\ValidationException;

class ClosedJobGuard
{
    public function assertEntryOpen(CustomsEntry $entry, string $field = 'customs_entry_id'): void
    {
        $current = CustomsEntry::with('shipment')->findOrFail($entry->id);

        if ($current->status === 'CLOSED'
            || $current->current_stage === 'CLOSED'
            || $current->shipment?->shipment_status === 'CLOSED') {
            throw ValidationException::withMessages([$field => 'Closed jobs cannot be changed.']);
        }
    }

    public function assertShipmentOpen(Shipment $shipment, string $field = 'shipment_id'): void
    {
        if (Shipment::findOrFail($shipment->id)->shipment_status === 'CLOSED') {
            throw ValidationException::withMessages([$field => 'Closed jobs cannot be changed.']);
        }
    }

    public function assertContainerOpen(int $containerId, string $field = 'container_id'): void
    {
        $container = Container::with('entries.shipment')->findOrFail($containerId);
        $hasOpenEntry = $container->entries->contains(fn (CustomsEntry $entry) => ! $this->isClosed($entry));

        if ($container->entries->isNotEmpty() && ! $hasOpenEntry) {
            throw ValidationException::withMessages([$field => 'The container is linked only to closed jobs.']);
        }
    }

    public function assertContainerIdentityUnchanged(Container $container, array $data): void
    {
        $changed = [];
        foreach (['container_no', 'size'] as $field) {
            if (array_key_exists($field, $data) && $container->{$field} !== $data[$field]) {
                $changed[] = $field;
            }
        }

        if (! $changed) {
            return;
        }

        $hasClosedEntry = $container->entries()->with('shipment')->get()
            ->contains(fn (CustomsEntry $entry) => $this->isClosed($entry));

        if ($hasClosedEntry) {
            $errors = array_fill_keys($changed, 'Container number and size cannot be changed after it is linked to a closed job.');
            throw ValidationException::withMessages($errors);
        }
    }

    private function isClosed(CustomsEntry $entry): bool
    {
        return $entry->status === 'CLOSED'
            || $entry->current_stage === 'CLOSED'
            || $entry->shipment?->shipment_status === 'CLOSED';
    }
}
