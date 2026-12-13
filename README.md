# Factory ERP System

Factory ERP System is an early-alpha open-source ERP project for small and medium manufacturing companies, with an initial focus on Chinese factory workflows.

The project aims to provide a lightweight PHP and MariaDB foundation for material management, warehouse management, BOM, inventory transactions, purchasing suggestions, work orders, traceability, and basic cost visibility.

This repository is not production-ready. It is an early foundation intended for open development, testing, and feedback.

## Why This Project Exists

Many small and medium factories still rely on spreadsheets, manual handoffs, and disconnected tools for daily production and material control. Full ERP products can be expensive, complex, or difficult to adapt to factory-specific workflows.

Factory ERP System is intended to grow into a practical, inspectable, and self-hostable ERP foundation that smaller manufacturers can understand, modify, and extend.

## Target Users

- Small and medium manufacturing companies.
- Factory owners and operations managers who need better material visibility.
- Production planners and warehouse staff who need clearer inventory movement records.
- Developers and implementation partners who want a lightweight ERP base for custom factory workflows.
- Open-source contributors interested in manufacturing software, PHP, MariaDB, and business systems.

## Current Status

Early alpha.

Implemented so far:

- PHP 8.3 application foundation without Composer dependency.
- Lightweight autoloader and router.
- Web front controller at `public/index.php`.
- Database-backed administrator login.
- Session protection and CSRF checks.
- Protected dashboard.
- Material master page.
- Warehouse master page.
- Customer master page.
- Supplier master page.
- Sales order foundation with manual conversion to production work order drafts.
- Project-based BOM management foundation.
- Purchase order foundation with full and partial purchase receipt into inventory.
- Production work order foundation with material issue and finished-goods receipt.
- Inventory transaction page for inbound, outbound, and adjustment records.
- Stock balance page by material and warehouse.
- [Excel XML downloads for materials, warehouses, and stock balances](#excel-xml-downloads).
- Batch traceability page.
- Basic material shortage analysis for planned work orders.
- Purchasing suggestion page generated from shortage analysis, with conversion to purchase order drafts.
- User management foundation with administrator, general manager, supervisor, planner, warehouse, and purchasing roles; enable/disable actions; and role checks for key operations.
- Dashboard inventory metrics backed by inventory transactions.
- MariaDB-compatible foundation migrations.
- CLI entrypoint: `bin/erpctl`.
- CLI commands: `health`, `migrate`, and `create-admin`.
- Shared-hosting deployment package builder.
- Custom PHP test runner.
- GitHub Actions workflow for running PHP tests on push and pull requests.

Not implemented yet:

- Excel import for master data and Excel export for BOM data.
- Multi-level BOM expansion, BOM approval, and effective-date control.
- Sales delivery tracking and stronger sales order status control.
- Fine-grained purchase workflow audit trail and permission policy.
- Work order partial completion, reporting, close/cancel, and stronger status control.
- Cost reports.
- Data-scope permission controls and operation audit logs.
- Production hardening, installer flow, and upgrade tooling.

## Excel XML downloads

登录后，在「物料档案」「仓库档案」或「库存余额」页面点击 Excel XML 导出链接。下载的是可用桌面 Microsoft Excel 打开的 XML Spreadsheet 2003（.xml）文件。需要 .xlsx 时，可在 Excel 中打开文件后另存为 Excel 工作簿。

- 物料和仓库导出包含全部档案（含停用记录），忽略页面搜索条件。
- 库存余额导出根据全部库存流水按物料和仓库汇总；出库扣减，入库和调整增加。文件保留负余额，不包含相抵后为零的行。导出可能与页面列表不同，因为页面读取最近 100 条流水。
- 编码以文本保留前导零。超过 Excel 15 位有效数字的库存数量也以文本保存，以保留精度。每个文件使用中文列标题。
- 每个工作表最多容纳 65,535 条数据和一行表头。结果超过上限时会报错，不会下载截断的表格。

## Technology

- PHP 8.3
- MariaDB 10.5 compatible SQL
- Apache 2.4
- Plain PHP architecture
- Custom test runner
- Shared-hosting friendly deployment

The project intentionally starts with a small dependency footprint so it can run in constrained hosting environments while the domain model is still being shaped.

## Installation

Copy example config files:

```powershell
Copy-Item config/app.example.php config/app.php
Copy-Item config/database.example.php config/database.php
```

Edit:

```text
config/app.php
config/database.php
```

Run migration after database configuration is available:

```powershell
php bin/erpctl migrate
```

Create an administrator:

```powershell
php bin/erpctl create-admin --email=admin@example.com --password=ChangeThisPassword123
```

Run a local server:

```powershell
php -S 127.0.0.1:8080 -t public
```

Open:

```text
http://127.0.0.1:8080/login
```

## Development

Run tests:

```powershell
php tests/run.php
```

Run a CLI health check:

```powershell
php bin/erpctl health
```

Run a migration dry run:

```powershell
php bin/erpctl migrate --dry-run
```

Build a shared-hosting deployment package:

```powershell
php scripts/build_shared_host.php
```

More details:

- [Development Guide](docs/development.md)
- [Testing Guide](docs/testing.md)
- [Deployment Guide](docs/deployment.md)
- [System Design Review](docs/system-design-review-2026-06-12.md)

## Roadmap

The roadmap is intentionally phased because ERP systems become risky when too many business modules are built before the data foundation is stable.

See [ROADMAP.md](ROADMAP.md).

Near-term priorities:

1. Strengthen work order and purchase order status control.
2. Excel import for materials and warehouses, and Excel import/export for BOM data.
3. Add purchase workflow audit trail and finer-grained permission policy.
4. Add cost visibility for work order material usage.
5. Add data-scope permissions and operation audit logs.

## Contributing

Contributions are welcome, especially in the areas of manufacturing workflows, PHP/MariaDB implementation, tests, documentation, and Chinese ERP localization.

Please read [CONTRIBUTING.md](CONTRIBUTING.md) before opening issues or pull requests.

## OpenAI Codex For Open Source Application

This repository includes an application note describing why the project matters and how Codex can help accelerate open-source development:

- [docs/openai-codex-oss-application.md](docs/openai-codex-oss-application.md)

## License

MIT. See [LICENSE](LICENSE).
