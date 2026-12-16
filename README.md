# Valto — Org Resources, Shared Smarter

A web application allowing university student organizations to list reusable equipment in one shared catalog, prevent double-booking with automatic date-overlap checks, track borrow lifecycles (`Pending`, `Approved`, `Borrowed`, `Returned`, plus dynamic `Overdue` alerts), and log damage reports with photo evidence stored in Supabase Storage.

**Live Demo:** [https://valto-uni.vercel.app](https://valto-uni.vercel.app)

---

## Tech Stack

- **Backend & Auth:** Laravel 11 (PHP 8.2+) with Laravel Breeze (Blade + Alpine.js)
- **Styling:** Tailwind CSS + Vite
- **Database & Storage:** Supabase (PostgreSQL via Session Pooler + S3-compatible Storage)
- **Hosting:** Vercel Serverless (`vercel-php@0.8.0`, PHP 8.4) with database-backed sessions and cache

---

## Project Status

- **Database, Auth, Policies & Deployment:** Done (6 tables, 5 enums, 5 models, 3 policies, seeder, register org dropdown, live on Vercel)
- **Core Backend Logic & Tests:** Done (`ItemController`, `BorrowRequestService`, `BorrowRequestController`, `DamageReportService`, `DamageReportController`, and 48 automated tests)
- **Frontend UI/UX (Blade + Tailwind):** Next up (`resources/views/dashboard.blade.php`, `items/*`, `borrow-requests/*`, `damage-reports/*`, navigation & flash alerts)

---

## Local Setup

### Prerequisites
- PHP 8.2+ with `pdo_pgsql`, `pdo_sqlite`, and `gd` extensions enabled
- Composer, Node.js (18+) & npm, Git

### Steps
```bash
# 1. Clone the repository and switch to dev
git clone https://github.com/Jovanna-0/Valto
cd Valto
git checkout dev

# 2. Install PHP and frontend dependencies
composer install
npm install

# 3. Create your local .env from the template
cp .env.example .env
php artisan key:generate
```

4. Paste the shared Supabase credentials into `.env` (`DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_ENDPOINT`, `AWS_URL`). Never commit `.env`.

```bash
# 4. Sync the database schema and seed sample data
php artisan migrate:fresh --seed

# 5. Build frontend assets and start the dev server
npm run build
php artisan serve
```

Visit `http://127.0.0.1:8000` (or run `npm run dev` in a second terminal while editing Blade and Tailwind views).

### Running Tests
Tests run in isolated in-memory SQLite (`phpunit.xml` forces SQLite `:memory:` so tests never touch Supabase) and cover auth, policies, catalog CRUD, date-overlap blocking, borrow lifecycle, and damage report workflows:
```bash
php artisan test
```

---

## Seeded Test Accounts

All seeded accounts use the password: **`password`**

| Organization | Role | Email | Notes |
| --- | --- | --- | --- |
| HIMTI | `admin` | `admin@himti.test` | Can manage HIMTI items, approve incoming requests & resolve HIMTI damage reports |
| HIMTI & KMBD | `member` | `member@himti.test` | Multi-org member (use to test organization selector on borrow form) |
| KMBD | `admin` | `admin@kmbd.test` | Owns KMBD items (includes 1 open `moderate` damage report) |
| KMBD | `member` | `member@kmbd.test` | Has 1 `pending` request and 1 `borrowed` (**overdue**) request |
| TFISC | `admin` | `admin@tfisc.test` | Owns TFISC items (includes 1 open `severe` damage report) |
| TFISC | `member` | `member@tfisc.test` | Has 1 `approved` future booking (use to test date-overlap blocking) |

New users registering via `/register` pick their campus organization from the dropdown and join as `member`.

---

## Named Routes & Blade Contract (For Frontend)

| Route Name | Method & URI | Controller Action | Blade View |
| --- | --- | --- | --- |
| `dashboard` | `GET /dashboard` | `DashboardController@index` | `dashboard.blade.php` |
| `items.*` | Resource `/items` | `ItemController` (`index`, `create`, `store`, `show`, `edit`, `update`, `destroy`) | `items/{index,create,show,edit}.blade.php` |
| `borrow-requests.my` | `GET /my-requests` | `BorrowRequestController@myRequests` | `borrow-requests/my.blade.php` |
| `borrow-requests.incoming` | `GET /incoming-requests` | `BorrowRequestController@incoming` | `borrow-requests/incoming.blade.php` |
| `borrow-requests.store` | `POST /items/{item}/borrow` | `BorrowRequestController@store` | *(redirect)* |
| `borrow-requests.cancel` | `PATCH /borrow-requests/{borrowRequest}/cancel` | `BorrowRequestController@cancel` | *(redirect)* |
| `borrow-requests.approve` | `PATCH /borrow-requests/{borrowRequest}/approve` | `BorrowRequestController@approve` | *(redirect)* |
| `borrow-requests.reject` | `PATCH /borrow-requests/{borrowRequest}/reject` | `BorrowRequestController@reject` | *(redirect)* |
| `borrow-requests.pickup` | `PATCH /borrow-requests/{borrowRequest}/pickup` | `BorrowRequestController@markPickedUp` | *(redirect)* |
| `borrow-requests.return` | `PATCH /borrow-requests/{borrowRequest}/return` | `BorrowRequestController@confirmReturn` | *(redirect)* |
| `damage-reports.index` | `GET /damage-reports` | `DamageReportController@index` | `damage-reports/index.blade.php` |
| `damage-reports.store` | `POST /damage-reports` | `DamageReportController@store` | *(redirect)* |
| `damage-reports.resolve` | `PATCH /damage-reports/{damageReport}/resolve` | `DamageReportController@resolve` | *(redirect)* |

### Variables & Form Fields Passed by Controllers

- **Flash alerts (layout):** `session('success')`, `session('error')`, `session('warning')`
- **`dashboard.blade.php`:** `$availableItemsCount`, `$pendingApprovalsCount`, `$activeBorrowingsCount`, `$openDamageReportsCount`
- **`items/index.blade.php`:** `$items` (paginated), `$categories`, `$organizations`, `$statuses` | GET filters: `q`, `category`, `status`, `organization_id`
- **`items/create.blade.php`:** `$organizations` | `POST route('items.store')` (`enctype="multipart/form-data"`): `organization_id`, `name`, `category`, `description`, `location`, `condition_notes`, `photo` (max 3 MB)
- **`items/show.blade.php`:** `$item`, `$bookedRequests`, `$userOrganizations` | Borrow form `POST route('borrow-requests.store', $item)`: `borrower_organization_id`, `start_date`, `end_date`, `purpose`
- **`items/edit.blade.php`:** `$item`, `$statuses` | `PUT route('items.update', $item)` (`enctype="multipart/form-data"`): `name`, `category`, `description`, `location`, `condition_notes`, `status`, `photo` (max 3 MB)
- **`borrow-requests/my.blade.php`:** `$requests` (paginated), `$statuses` | GET filter: `status` | Cancel form: `PATCH route('borrow-requests.cancel', $request)`
- **`borrow-requests/incoming.blade.php`:** `$requests` (paginated), `$statuses` | GET filter: `status` | Admin action forms: `approve`, `reject` (optional `rejection_reason`), `pickup`, `return`
- **`damage-reports/index.blade.php`:** `$reports` (paginated), `$items`, `$borrowRequests`, `$severities`, `$statuses` | GET filter: `status` | Submit form `POST route('damage-reports.store')` (`enctype="multipart/form-data"`): `item_id`, `borrow_request_id` (optional), `severity`, `description`, `photo` (max 3 MB) | Resolve form `PATCH route('damage-reports.resolve', $report)`: optional `resolution_notes`

### Shared Rules & Helpers
- **Photo uploads:** Images are validated at `max:3072` (3 MB max, safe under Vercel's 4.5 MB limit) and uploaded to Supabase via `Storage::disk('s3')`. Display photos in Blade with `$item->photoUrl()` and `$report->photoUrl()`.
- **Policies:** `ItemPolicy`, `BorrowRequestPolicy`, and `DamageReportPolicy` enforce org-admin permissions. Use `@can('create', App\Models\Item::class)` or `@can('update', $item)` in Blade to show/hide admin buttons.
- **Dynamic Overdue & Status Labels:** Never store `overdue` in the database; check `$request->isOverdue()` in Blade, and render labels with `$item->status->label()` and `$request->status->label()`.

---

## Git Workflow

1. **Never push directly to `main`.**
2. Branch off `dev`:
   ```bash
   git checkout dev && git pull
   git checkout -b feat/your-feature-name
   ```
3. Open a Pull Request into **`dev`**.
4. Whenever migrations change in `dev`, run `git pull && php artisan migrate:fresh --seed`.
