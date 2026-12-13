<?php

declare(strict_types=1);

namespace Erp\Export;

use Erp\Inventory\InventoryService;
use Erp\Material\MaterialService;
use Erp\Warehouse\WarehouseService;

final class InMemoryInventoryExportData implements InventoryExportData
{
    public function __construct(
        private readonly MaterialService $materials,
        private readonly WarehouseService $warehouses,
        private readonly InventoryService $inventory,
    ) {
    }

    public function materials(): array
    {
        return $this->materials->list();
    }

    public function warehouses(): array
    {
        return $this->warehouses->list();
    }

    public function balances(): array
    {
        return $this->inventory->stockBalances();
    }
}
