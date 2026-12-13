<?php

declare(strict_types=1);

namespace Erp\Export;

use PDO;

final class PdoInventoryExportData implements InventoryExportData
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function materials(): array
    {
        return $this->rows(
            'SELECT code, name, specification, base_unit, material_type, is_active
             FROM materials ORDER BY id'
        );
    }

    public function warehouses(): array
    {
        return $this->rows('SELECT code, name, is_active FROM warehouses ORDER BY id');
    }

    public function balances(): array
    {
        // The inventory page reads a limited list. Aggregate the complete ledger here.
        // MariaDB sums DECIMAL values exactly. Casting the result to text avoids a PHP float.
        return $this->rows(
            "SELECT COALESCE(m.code, CAST(b.material_id AS CHAR)) AS material_code,
                    COALESCE(m.name, '') AS material_name,
                    COALESCE(w.code, CAST(b.warehouse_id AS CHAR)) AS warehouse_code,
                    COALESCE(w.name, '') AS warehouse_name,
                    CAST(b.quantity AS CHAR) AS quantity
             FROM (
                 SELECT material_id, warehouse_id,
                        SUM(CASE WHEN transaction_type = 'outbound' THEN -quantity ELSE quantity END) AS quantity
                 FROM inventory_transactions
                 GROUP BY material_id, warehouse_id
             ) b
             LEFT JOIN materials m ON m.id = b.material_id
             LEFT JOIN warehouses w ON w.id = b.warehouse_id
             WHERE b.quantity <> 0
             ORDER BY b.material_id, b.warehouse_id"
        );
    }

    private function rows(string $sql): array
    {
        // Fetch one extra row so the writer can reject oversized results without truncation.
        $limit = ExcelXmlDownload::MAX_DATA_ROWS + 1;
        return $this->pdo->query($sql . ' LIMIT ' . $limit)->fetchAll(PDO::FETCH_ASSOC);
    }
}
