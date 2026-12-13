<?php

declare(strict_types=1);

namespace Erp\Controller;

use Erp\Auth\SessionStore;
use Erp\Core\App;
use Erp\Export\ExcelXmlDownload;
use Erp\Export\InventoryExportData;
use Erp\Http\Redirector;

final class InventoryExportController
{
    public function __construct(
        private readonly InventoryExportData $data,
        private readonly SessionStore $session,
        private readonly Redirector $redirector,
    ) {
    }

    public function materials(): string
    {
        if (!$this->canDownload()) {
            return '';
        }

        $materials = $this->data->materials();
        usort($materials, static fn (array $a, array $b): int => strcmp($a['code'], $b['code']));
        $types = ['purchased' => '采购件', 'manufactured' => '自制件', 'outsourced' => '委外件'];

        return ExcelXmlDownload::send(
            'materials.xml',
            '物料档案',
            ['物料编码', '物料名称', '规格型号', '基本单位', '物料属性', '状态'],
            array_map(static fn (array $row): array => [
                $row['code'],
                $row['name'],
                (string) ($row['specification'] ?? ''),
                $row['base_unit'],
                $types[$row['material_type']] ?? $row['material_type'],
                (int) $row['is_active'] === 1 ? '启用' : '停用',
            ], $materials),
        );
    }

    public function warehouses(): string
    {
        if (!$this->canDownload()) {
            return '';
        }

        $warehouses = $this->data->warehouses();
        usort($warehouses, static fn (array $a, array $b): int => strcmp($a['code'], $b['code']));

        return ExcelXmlDownload::send(
            'warehouses.xml',
            '仓库档案',
            ['仓库编码', '仓库名称', '状态'],
            array_map(static fn (array $row): array => [
                $row['code'],
                $row['name'],
                (int) $row['is_active'] === 1 ? '启用' : '停用',
            ], $warehouses),
        );
    }

    public function balances(): string
    {
        if (!$this->canDownload()) {
            return '';
        }

        $balances = $this->data->balances();
        usort($balances, static fn (array $a, array $b): int => strcmp($a['material_code'], $b['material_code'])
            ?: strcmp($a['warehouse_code'], $b['warehouse_code']));

        return ExcelXmlDownload::send(
            'inventory-balances.xml',
            '库存余额',
            ['物料编码', '物料名称', '仓库编码', '仓库名称', '当前库存'],
            array_map(static function (array $row): array {
                $quantity = $row['quantity'];
                if (str_contains($quantity, '.')) {
                    $quantity = rtrim(rtrim($quantity, '0'), '.');
                }

                return [$row['material_code'], $row['material_name'], $row['warehouse_code'], $row['warehouse_name'], $quantity];
            }, $balances),
            quantityColumn: 4,
        );
    }

    private function canDownload(): bool
    {
        if ($this->session->user() !== null) {
            return true;
        }

        $this->redirector->redirect(App::url('/login'));
        return false;
    }
}
