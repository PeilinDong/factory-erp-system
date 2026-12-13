<?php

declare(strict_types=1);

namespace Erp\Export;

interface InventoryExportData
{
    public function materials(): array;

    public function warehouses(): array;

    public function balances(): array;
}
