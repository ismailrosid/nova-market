# NOVA MARKET

A complete, responsive single-vendor e-commerce platform and administrative dashboard built with **Vue 3**, **TypeScript**, **Tailwind CSS**, **Pinia**, and **Laravel 12** (REST API + Sanctum).

## Architecture

```text
nova-market/
├── backend/    # Laravel 12 REST API, Sanctum auth, Eloquent ORM, Services, Form Requests, API Resources
└── frontend/   # Vue 3, TypeScript, Vite, Tailwind CSS v4, Pinia, Vue Router, Axios, Playwright
```

- **Frontend** communicates exclusively with **Backend** via RESTful JSON APIs (`VITE_API_BASE_URL`).
- **Authentication** uses Laravel Sanctum personal access tokens with role-based access control (`customer` vs `admin`).
- **Shopping Cart** supports both guest sessions (`X-Cart-Token`) and authenticated customer persistence, automatically merging guest items on login/registration.
- **Checkout & Payment Simulation** executes inside database transactions with row-level stock locking, server-side price calculation, and a dedicated Payment Simulation Gateway (`success`, `failed`, `pending`).

## Prerequisites

- PHP 8.2+ (8.3+ recommended) with `pdo_mysql` / `pdo_sqlite`, `gd`, `fileinfo`, `mbstring`, `openssl`
- Composer 2.x
- Node.js 20+ & npm
- MySQL 8.0+ / MariaDB 10.4+ (or SQLite for zero-config local evaluation)

## Installation & Setup

### 1. Backend Setup (`backend/`)

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan storage:link
```

#### Database Configuration (MySQL)

Update `backend/.env` with your MySQL credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nova_market
DB_USERNAME=root
DB_PASSWORD=your_password
```

Create the `nova_market` database in MySQL, then run migrations and seeders:

```bash
php artisan migrate --seed
```

*(For quick local evaluation without a running MySQL server, set `DB_CONNECTION=sqlite` in `backend/.env` and ensure `backend/database/database.sqlite` exists.)*

#### Start Backend Server

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

### 2. Frontend Setup (`frontend/`)

```bash
cd frontend
npm install
cp .env.example .env
```

Verify `frontend/.env`:

```env
VITE_API_BASE_URL=http://127.0.0.1:8000/api
```

#### Start Frontend Dev Server

```bash
npm run dev
```

Open `http://127.0.0.1:5173` in your browser.

## Demo Credentials

The database seeder creates ready-to-use accounts:

| Role     | Email                       | Password   |
| -------- | --------------------------- | ---------- |
| Admin    | `admin@novamarket.test`     | `password` |
| Customer | `customer@novamarket.test`  | `password` |

You can also use the **Demo Customer** and **Demo Admin** quick-fill buttons on `/login`.

## Testing

### Backend API & Security Tests (PHPUnit)

```bash
cd backend
php artisan test
```

### Frontend Type Check & Production Build

```bash
cd frontend
npm run build
```

### End-to-End & Responsive Tests (Playwright)

Ensure both the backend (`http://127.0.0.1:8000`) and frontend (`http://127.0.0.1:5173`) servers are running, then run:

```bash
cd frontend
npx playwright install chromium
npx playwright test
```

## Production Deployment Guide

1. **Backend**:
   - Set `APP_ENV=production`, `APP_DEBUG=false`, and `FRONTEND_URL=https://your-domain.com` in `backend/.env`.
   - Run `composer install --no-dev --optimize-autoloader`.
   - Run `php artisan migrate --force`, `php artisan config:cache`, `php artisan route:cache`, and `php artisan view:cache`.
   - Point Nginx/Apache document root to `backend/public`.
2. **Frontend**:
   - Set `VITE_API_BASE_URL=https://api.your-domain.com/api` in `frontend/.env`.
   - Run `npm run build` and serve `frontend/dist/` via Nginx, Cloudflare Pages, or Vercel with SPA history fallback to `index.html`.
