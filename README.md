# Valto — Org Resources, Shared Smarter

Live app: [https://valto-uni.vercel.app](https://valto-uni.vercel.app)

## The problem

Student organizations like HIMTI, KMBD, TFISC, and campus event committees own reusable equipment such as sound systems, projectors, and walkie-talkies. However, committees often end up renting or buying equipment without realizing another organization already owns it. When it comes up to borrowing between organizations, it usually happens through scattered WhatsApp chats and notes. Without one shared schedule, two committees can book the same item on overlapping dates, overdue returns go untracked, and broken gear gets lent out before anyone notices.

Valto puts campus equipment in one shared catalog with automatic date checks, clear approval steps, and photo-backed damage reports.

## Features

- Shared catalog where organization admins add, edit, and delete items with photos and pickup locations, and signed-in users search or filter by category, status, and organization.
- Double-booking prevention that checks requested dates against approved and borrowed bookings both on submission and inside a locked database transaction on approval.
- Borrow lifecycle tracking across pending, approved, borrowed, returned, cancelled, and rejected requests, with dynamic overdue badges and a monthly borrowing calendar on the dashboard.
- Damage reporting with optional photo uploads saved to Supabase Storage. Moderate damage marks an item as maintenance and severe damage marks it as damaged, blocking bookings until an owning organization admin resolves all open blocking reports.
- Role-based permissions via Laravel policies so only the owning organization's admin can edit items, approve or reject requests, confirm pickups and returns, and resolve damage reports.

## Tech stack

- Laravel 11 (PHP 8.2+) with Laravel Breeze, Blade, Alpine.js, Tailwind CSS, and Vite
- Supabase PostgreSQL (via Session Pooler) for application data
- Supabase Storage (S3-compatible) for item and damage photos
- Vercel Serverless (`vercel-php@0.8.0`, PHP 8.4) for production hosting

## How to run locally

### Prerequisites

- PHP 8.2+ with `pdo_pgsql`, `pdo_sqlite`, and `gd` extensions enabled
- Composer, Node.js (18+), npm, and Git

### Setup

```bash
# 1. Clone the repository
git clone https://github.com/Jovanna-0/Valto
cd Valto

# 2. Install PHP and frontend dependencies
composer install
npm install

# 3. Create your local .env from the template
cp .env.example .env
php artisan key:generate
```

4. Add your Supabase PostgreSQL and S3 storage credentials to `.env` (`DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_ENDPOINT`, `AWS_URL`). Never commit `.env`.

```bash
# 5. Run migrations and seed sample data
php artisan migrate:fresh --seed

# 6. Build frontend assets and start the server
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000` in your browser.

### Running tests

Tests run in isolated in-memory SQLite (`phpunit.xml` forces SQLite `:memory:` so tests never touch Supabase):

```bash
php artisan test
```

## Test accounts

All seeded accounts use the password `password`.

| Organization | Role | Email | Notes |
| --- | --- | --- | --- |
| HIMTI | `admin` | `admin@himti.test` | Manages HIMTI items, approves incoming requests, resolves HIMTI damage reports |
| HIMTI & KMBD | `member` | `member@himti.test` | Belongs to two organizations for testing the borrow form org selector |
| KMBD | `admin` | `admin@kmbd.test` | Owns KMBD items (includes 1 open `moderate` damage report) |
| KMBD | `member` | `member@kmbd.test` | Has 1 `pending` request and 1 `borrowed` (overdue) request |
| TFISC | `admin` | `admin@tfisc.test` | Owns TFISC items (includes 1 open `severe` damage report) |
| TFISC | `member` | `member@tfisc.test` | Has 1 `approved` future booking for testing date-overlap blocking |

New users who sign up at `/register` pick their organization from the dropdown and join as `member`.

## Team contributions

| Name | NIM | Role | Contributions |
| --- | --- | --- | --- |
| Jovanna | 2802499030 | Project Lead & Backend | Laravel setup, Breeze auth with register org picker, migrations, models, policies, Supabase PostgreSQL and Storage setup, borrow and damage services, automated tests, Vercel deployment |
| Khalisha Ramadhany | 2802560990 | Frontend (UI/UX) | Blade and Tailwind layout, landing page, dashboard with borrowing calendar, catalog, item detail and borrow form, request tables, damage report UI, status and overdue badges |
| Gryffyn Teh | 2802548511 | Presentation & QA | Presentation slides, ERD diagram, documentation, demo walkthrough and testing |
