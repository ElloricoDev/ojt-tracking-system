# OJT DTR Tracking System

Enterprise-ready API-first SPA for OJT attendance, DTR approvals, daily reporting, and internship analytics.

## Stack

- Backend: Laravel 12 REST API + Sanctum
- Frontend: Vue 3 (Composition API) + Tailwind CSS + Pinia + Vue Router
- Database: MySQL (recommended)
- Exports: PDF (`barryvdh/laravel-dompdf`) + Excel (`maatwebsite/excel`)

## Monorepo Structure

- `backend/` Laravel API
- `frontend/` Vue SPA

## Backend Architecture

Implemented layers:

- Controllers
- Services
- Repositories (contracts + Eloquent implementations)
- Models
- API Resources
- Form Requests

Core services:

- `AttendanceService`
- `DTRCalculationService`
- `ReportService`
- `NotificationService`

## Setup

### 1) Backend

```bash
cd backend
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Useful scripts:

```bash
composer run setup:project
composer run seed:demo
composer run test
composer run test:feature
```

### 2) Frontend

```bash
cd frontend
cp .env.example .env
npm install
npm run dev
```

## Seeded Demo Accounts

- Admin: `admin@ojt.local` / `password123`
- Supervisor: `supervisor@ojt.local` / `password123`
- Student: `student@ojt.local` / `password123`

## Required API Endpoints

Implemented:

- `POST /api/login`
- `POST /api/logout`
- `POST /api/dtr/time-in`
- `POST /api/dtr/time-out`
- `GET /api/dtr/history`
- `POST /api/daily-report`
- `GET /api/daily-report`
- `POST /api/dtr/approve`
- `POST /api/dtr/reject`

Additional admin/supervisor dashboard and management endpoints are also included.

## Testing

```bash
cd backend
php artisan test
```

Coverage includes:

- Authentication
- Student DTR time-in/time-out
- Supervisor DTR approval/rejection

## Production Deployment

Deployment templates and step-by-step guide are available at:

- `docs/DEPLOYMENT.md`
- `deploy/nginx/`
- `deploy/systemd/`
- `scripts/deploy-backend.sh`
- `scripts/deploy-frontend.sh`
