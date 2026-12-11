# Valto — Org Resources, Shared Smarter

A web application allowing university student organizations to list reusable equipment in one shared catalog, prevent double-booking with automatic date-overlap checks, track borrow lifecycles (`Pending` → `Approved` → `Borrowed` → `Returned` + dynamic `Overdue` alerts), and log damage reports with photo evidence stored in Supabase Storage.

---

## Tech Stack

- **Backend & Auth:** Laravel 11 (PHP 8.2+) with Laravel Breeze (Blade + Alpine.js)
- **Styling:** Tailwind CSS + Vite
- **Database & Storage:** Supabase (PostgreSQL via Session Pooler + S3-compatible Storage)
- **Hosting:** Vercel Serverless (`vercel-php`) with database-backed sessions & cache

---

## Local Setup

### Prerequisites
- PHP 8.2+ with `pdo_pgsql` and `pdo_sqlite` extensions enabled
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

4. **Paste the shared Supabase credentials** into `.env` (`DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_ENDPOINT`, `AWS_URL`). **Never commit `.env`.**

```bash
# 4. Sync the database schema and seed sample data
php artisan migrate:fresh --seed

# 5. Build frontend assets and start the dev server
npm run build
php artisan serve
```

Visit `http://127.0.0.1:8000` (or run `npm run dev` in a second terminal while editing Blade/Tailwind views).

### Running Tests
Tests run in isolated in-memory SQLite (`phpunit.xml` forces SQLite `:memory:` so tests never touch Supabase):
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

## Named Routes & Team Structure

| Route Name | Method & URI | Controller Action |
| --- | --- | --- |
| `dashboard` | `GET /dashboard` | `DashboardController@index` |
| `items.*` | Resource `/items` | `ItemController` (`index`, `create`, `store`, `show`, `edit`, `update`, `destroy`) |
| `borrow-requests.my` | `GET /my-requests` | `BorrowRequestController@myRequests` |
| `borrow-requests.incoming` | `GET /incoming-requests` | `BorrowRequestController@incoming` |
| `borrow-requests.store` | `POST /items/{item}/borrow` | `BorrowRequestController@store` |
| `borrow-requests.cancel` | `PATCH /borrow-requests/{borrowRequest}/cancel` | `BorrowRequestController@cancel` |
| `borrow-requests.approve` | `PATCH /borrow-requests/{borrowRequest}/approve` | `BorrowRequestController@approve` |
| `borrow-requests.reject` | `PATCH /borrow-requests/{borrowRequest}/reject` | `BorrowRequestController@reject` |
| `borrow-requests.pickup` | `PATCH /borrow-requests/{borrowRequest}/pickup` | `BorrowRequestController@markPickedUp` |
| `borrow-requests.return` | `PATCH /borrow-requests/{borrowRequest}/return` | `BorrowRequestController@confirmReturn` |
| `damage-reports.index` | `GET /damage-reports` | `DamageReportController@index` |
| `damage-reports.store` | `POST /damage-reports` | `DamageReportController@store` |
| `damage-reports.resolve` | `PATCH /damage-reports/{damageReport}/resolve` | `DamageReportController@resolve` |

### Important Shared Rules
- **Photo uploads:** Validate images with `max:3072` (3 MB max, safe under Vercel's 4.5 MB payload limit) and upload to Supabase via `Storage::disk('s3')->putFile(...)`.
- **Policies:** Use `Gate::authorize(...)` — `ItemPolicy`, `BorrowRequestPolicy`, and `DamageReportPolicy` are already implemented in `app/Policies/`.
- **Dynamic Overdue:** Never store `overdue` in the database; call `$borrowRequest->isOverdue()`.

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
