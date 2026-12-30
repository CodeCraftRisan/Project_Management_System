# Meridian ERP · Project Management System

[![CI](https://github.com/CodeCraftRisan/Project_Management_System/actions/workflows/ci.yml/badge.svg?branch=Develop)](https://github.com/CodeCraftRisan/Project_Management_System/actions/workflows/ci.yml)

A single-organization operations workspace for projects, staff records and inventory. Managers can trace a stock issue from an item and recipient to the recorded balance, operator and cost. Employees get a personal dashboard with only their own assignments.

**Laravel 11 · Inertia.js · React 18 · Tailwind CSS · SQLite · Pest · Playwright**

**[Launch live demo ↗](https://meridian-erp-risan.onrender.com/demo)** · [Setup](#local-setup) · [Access](#roles-and-access) · [Walkthrough](#try-an-office-rollout) · [Tests](#verification)

## Explore the live demo

[Open the Dhaka office rollout](https://meridian-erp-risan.onrender.com/demo) and select **Admin** for all modules, **Manager** for team operations, or **Employee** for personal assignments. No registration or password required. The free server may take about a minute to wake up.

1. Open **Inventory** as Admin. Receive stock for the webcam, then issue a unit to a technician.
2. Open **Reports** to trace the movement and download the ledger as CSV.
3. Use **Switch role** to compare the same workspace as Manager or Employee. Sign out to reset it.

Each browser receives a separate copy of fictional data. Sessions expire after an hour of inactivity or a service restart. Use sample details only. File uploads and changes to the three preset identities are disabled. To try role assignment, create a fictional account under **Accounts**.

The root Dockerfile runs this disposable demo only. Never attach an existing database. The local setup below uses standard sign-in.

## Roles and access

| Capability | Employee | Manager | Admin |
| --- | :---: | :---: | :---: |
| View assigned tasks and change their status | Yes | Yes | Yes |
| See team counts and all projects, create and assign tasks | — | Yes | Yes |
| Maintain employee records and stock, view reports and export CSV | — | Yes | Yes |
| Create login accounts and assign roles | — | — | Yes |

[Laravel gates](app/Providers/AppServiceProvider.php) enforce permissions in [web routes](routes/web.php). Registration always creates an employee account. A manager can operate across all departments. **Employees** holds staff records and **Accounts** holds sign-ins. Marking a staff record inactive removes it from new stock issues but does not revoke a login.

## Local setup

Use PHP 8.3 with Composer 2, PDO SQLite, DOM, mbstring and GD, plus Node.js 22 and npm. These versions match [CI](.github/workflows/ci.yml). The commands below assume a fresh clone and a local SQLite database.

```sh
git clone --branch Develop https://github.com/CodeCraftRisan/Project_Management_System.git
cd Project_Management_System
php -r "if (!file_exists('.env')) copy('.env.example', '.env');"
composer install
npm ci
php artisan key:generate
php -r "if (!file_exists('database/database.sqlite')) touch('database/database.sqlite');"
php artisan migrate
php artisan storage:link
npm run build
php artisan serve
```

Open [the local app](http://127.0.0.1:8000), register and verify your address. With the local log mailer, open the verification URL from the latest message in `storage/logs/laravel.log` in the same browser. In a second terminal, grant the first administrator role using the actual verified address.

```sh
php artisan erp:admin your-verified-email@example.com
```

Refresh the dashboard. Use **Accounts** to assign manager or employee access. Another administrator must change your own role. No seeded accounts or default credentials are needed. For frontend development run `npm run dev` alongside the server. Use localhost or HTTPS for the browser's request UUID support.

### Upgrading an existing installation

Back up the database and uploads. Keep the existing application key. Run `composer install`, `npm ci`, `npm run build` and `php artisan migrate` from the updated checkout. Existing accounts start with **Employee** access. Promote a verified administrator with the command above, then assign roles. Do not run a fresh migration or reset on a populated installation. Rolling back the operations migration drops the new roster, stock and role data.

## Try an office rollout

1. Under **Employees**, add a technician with a unique code and work email.
2. In **Inventory**, add a webcam at BDT 1,500.25 per piece with a reorder point of two.
3. Receive five with a purchase reference. Issue three to the technician with a dispatch reference. The dashboard now shows two on hand and a low-stock alert.
4. In **Reports**, filter by item, inclusive dates and issued movements. Apply the filters before downloading the CSV. The three units issued are worth BDT 4,500.75. Export includes all matching pages.
5. Download current employee, inventory and project CSV summaries under **Current snapshots**. These ignore the movement filters.
6. Create an **Office rollout** project. Assign an installation task to a login account. Sign in as that employee, open **My tasks**, select the task and update its status.

```mermaid
flowchart TD
  A["Verified account"] --> B{"Role"}
  B -->|Employee| C["Assigned tasks"]
  B -->|Manager or admin| D["Operations dashboard"]
  D --> E["Employee directory"]
  D --> F["Receive or issue inventory"]
  E -->|Active recipient| F
  F --> G["Balance and ledger in one transaction"]
  G --> H["Filtered reports and CSV"]
  D --> I["Projects and tasks"]
  I --> C
```

## Implementation notes

- [Inventory](app/Http/Controllers/InventoryController.php) starts at zero. Stock changes use whole units, a unique submission ID and a conditional database update. SKU and unit stay fixed. Record a compensating movement with a reference to correct a mistake.
- [Reports](app/Http/Controllers/ReportController.php) use historical unit cost in integer paisa. The dashboard estimates current on-hand value using current unit cost. Neither figure is a full accounting valuation.
- New installations default to Asia/Dhaka. Report dates use the configured application timezone. Employee names, codes and item names reflect current records.
- Files uploaded through projects and tasks use public storage. Use synthetic data for public demonstrations and review storage visibility before handling private documents.

## Verification

| Command | Coverage |
| --- | --- |
| `npm test` | Table filters, scoped navigation and sorting |
| `npm run build` | Production Vite bundle |
| `php artisan test` | Account, project, task and ERP tests with isolated SQLite |
| `php artisan test --filter=OperationsTest` | Role boundaries, employee records, stock integrity and reporting |

[CI](.github/workflows/ci.yml) also prepares a disposable pre-ERP database, upgrades it and runs a [Chrome workflow](tests/browser/operations.py) for desktop and mobile widths. Test credentials are generated per run. The browser script is intended for this isolated environment.

## Project information

Maintained by [CodeCraftRisan](https://github.com/CodeCraftRisan) with [repository contributors](https://github.com/CodeCraftRisan/Project_Management_System/graphs/contributors). The project declares the MIT license in [composer.json](composer.json).
