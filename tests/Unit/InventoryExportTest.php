<?php

declare(strict_types=1);

namespace Tests\Unit;

use Erp\Auth\InMemorySessionStore;
use Erp\Controller\InventoryController;
use Erp\Controller\InventoryExportController;
use Erp\Controller\MaterialController;
use Erp\Controller\WarehouseController;
use Erp\Core\App;
use Erp\Export\ExcelXmlDownload;
use Erp\Export\InMemoryInventoryExportData;
use Erp\Http\InMemoryRedirector;
use Erp\Inventory\InMemoryInventoryTransactionRepository;
use Erp\Inventory\InventoryService;
use Erp\Material\InMemoryMaterialRepository;
use Erp\Material\MaterialService;
use Erp\Warehouse\InMemoryWarehouseRepository;
use Erp\Warehouse\WarehouseService;
use Tests\TestCase;

final class InventoryExportTest extends TestCase
{
    public function testExportRoutesAreRegisteredAndReadOnly(): void
    {
        $router = require dirname(__DIR__, 2) . '/bootstrap/web.php';

        foreach (['/materials/export', '/warehouses/export', '/inventory/balances/export'] as $path) {
            $this->assertSame('', $router->dispatch('GET', $path), 'Guest must be redirected from ' . $path);
            $this->assertStringContains('404 Not Found', $router->dispatch('POST', $path));
        }
    }

    public function testExportsUseChineseHeadersAndKeepIdentifiersAndCellsIntact(): void
    {
        [, , , $session, , $export] = self::fixture();
        $session->setUser(['role_code' => 'planner']);

        $materials = $export->materials();
        $this->assertStringContains('<?mso-application progid="Excel.Sheet"?>', $materials);
        $this->assertStringContains('<Data ss:Type="String">物料编码</Data>', $materials);
        $this->assertStringContains('<Data ss:Type="String">0007</Data>', $materials);
        $this->assertStringContains('<Data ss:Type="String">=1+1 &amp; &lt;甲&gt;</Data>', $materials);
        $this->assertStringContains('<Data ss:Type="String">停用</Data>', $materials);
        $this->assertStringNotContains('ss:Formula', $materials);
        $this->assertSame($materials, $export->materials());

        $warehouses = $export->warehouses();
        $this->assertStringContains('<Data ss:Type="String">仓库编码</Data>', $warehouses);
        $this->assertStringContains('<Data ss:Type="String">001</Data>', $warehouses);
        $this->assertStringContains('<Data ss:Type="String">备件 &amp; 退货</Data>', $warehouses);
        $this->assertSame($warehouses, $export->warehouses());

        $stock = $export->balances();
        $this->assertStringContains('<Data ss:Type="String">当前库存</Data>', $stock);
        $this->assertStringContains('<Data ss:Type="Number">8.25</Data>', $stock);
        $this->assertStringContains('<Data ss:Type="Number">-2.125</Data>', $stock);
        $this->assertStringNotContains('<Data ss:Type="Number">0</Data>', $stock);
        $this->assertSame(4, substr_count($stock, '<Row>'));
        $this->assertSame($stock, $export->balances());
    }

    public function testExportsUseTheSameLoginGateAndBasePathAsTheirViews(): void
    {
        [$material, $warehouse, $inventory, $session, $redirect, $export] = self::fixture();
        $previous = App::basePath();
        App::setBasePath('/erp-test');
        try {
            $this->assertSame('', $export->materials());
            $this->assertSame('', $export->warehouses());
            $this->assertSame('', $export->balances());
            $this->assertSame('/erp-test/login', $redirect->lastLocation());

            // Purchasing cannot manage inventory but can view and export its balances.
            $session->setUser(['role_code' => 'purchasing']);
            $this->assertStringContains('href="/erp-test/materials/export"', $material->index());
            $this->assertStringContains('href="/erp-test/warehouses/export"', $warehouse->index());
            $this->assertStringContains('href="/erp-test/inventory/balances/export"', $inventory->balances());
            $this->assertStringContains('<Workbook', $export->balances());
        } finally {
            App::setBasePath($previous);
        }
    }

    public function testQuantityEncodingAndWorksheetRowLimit(): void
    {
        $xml = ExcelXmlDownload::send(
            'precision.xml',
            '库存余额',
            ['当前库存'],
            [['123456789012.123455'], ['0.000001'], ['123456789.123456'], ['=1+1']],
            quantityColumn: 0,
        );
        $this->assertStringContains('<Data ss:Type="String">123456789012.123455</Data>', $xml);
        $this->assertStringContains('<Data ss:Type="Number">0.000001</Data>', $xml);
        $this->assertStringContains('<Data ss:Type="Number">123456789.123456</Data>', $xml);
        $this->assertStringContains('<Data ss:Type="String">=1+1</Data>', $xml);
        $this->assertStringNotContains('ss:Formula', $xml);

        $error = ExcelXmlDownload::send(
            'overflow.xml',
            '库存余额',
            ['当前库存'],
            array_fill(0, ExcelXmlDownload::MAX_DATA_ROWS + 1, ['0']),
        );
        $this->assertStringContains('无法导出', $error);
        $this->assertStringNotContains('<Workbook', $error);
    }

    /** @return array{MaterialController, WarehouseController, InventoryController, InMemorySessionStore, InMemoryRedirector, InventoryExportController} */
    public static function fixture(): array
    {
        $materialRepo = new InMemoryMaterialRepository();
        $warehouseRepo = new InMemoryWarehouseRepository();
        $materials = new MaterialService($materialRepo);
        $warehouses = new WarehouseService($warehouseRepo);
        $inventory = new InventoryService(new InMemoryInventoryTransactionRepository(), $materialRepo, $warehouseRepo);
        $session = new InMemorySessionStore();
        $redirect = new InMemoryRedirector();

        $second = $materials->create([
            'code' => '80', 'name' => '铜垫片', 'specification' => 'M4', 'base_unit' => '件', 'material_type' => 'manufactured',
        ]);
        $first = $materials->create([
            'code' => '0007', 'name' => '=1+1 & <甲>', 'specification' => '', 'base_unit' => '箱', 'material_type' => 'purchased',
        ]);
        $materials->setActive($first['id'], false);
        $secondary = $warehouses->create(['code' => '10', 'name' => '备件 & 退货']);
        $primary = $warehouses->create(['code' => '001', 'name' => '一号仓']);

        foreach ([
            [$first, $primary, 'inbound', '10.375'],
            [$first, $primary, 'outbound', '2.125'],
            [$first, $secondary, 'outbound', '2.125'],
            [$second, $primary, 'inbound', '4'],
            [$second, $primary, 'outbound', '4'],
            [$second, $secondary, 'adjustment', '6.125'],
        ] as [$material, $warehouse, $type, $quantity]) {
            $inventory->record([
                'material_id' => (string) $material['id'],
                'warehouse_id' => (string) $warehouse['id'],
                'transaction_type' => $type,
                'quantity' => $quantity,
            ]);
        }

        return [
            new MaterialController($materials, $session, $redirect),
            new WarehouseController($warehouses, $session, $redirect),
            new InventoryController($inventory, $materials, $warehouses, $session, $redirect),
            $session,
            $redirect,
            new InventoryExportController(new InMemoryInventoryExportData($materials, $warehouses, $inventory), $session, $redirect),
        ];
    }
}
