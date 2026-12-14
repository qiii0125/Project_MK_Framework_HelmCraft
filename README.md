# HelmCraft Order Management & API Telemetry Platform

Full-stack Laravel 12 application for a custom helmet repaint studio (`HelmCraft`) that combines a session-authenticated workshop console, Sanctum-protected REST APIs, and middleware-driven Four Golden Signals observability (Latency, Traffic, Errors, Saturation).

## Interface Preview

### Workshop Order Console & Radial Orbital Menu

| Desktop Orders Ledger (`/helmcraft`) | Radial Orbital Navigation Menu |
|---|---|
| ![Orders Desktop](docs/screenshots/orders-desktop.png) | ![Orbital Menu Open](docs/screenshots/orbital-menu-open.png) |

### Live API Telemetry Workbench & Mobile Reflow

| Four Golden Signals Console (`/monitoring`) | Mobile Reflow (`375px`) |
|---|---|
| ![Monitoring Desktop](docs/screenshots/monitoring-desktop.png) | ![Orders Mobile](docs/screenshots/orders-mobile.png) |

## System Architecture

```mermaid
flowchart LR
    WebUser["Admin Studio (Web)"] -->|Session + CSRF| WebCtrl["PesananController"]
    ApiClient["REST Client / QA Runner"] -->|Sanctum Bearer Token| Mw["ApiMonitoringMiddleware"]
    Mw --> ApiCtrl["PesananApiController / AuthController"]
    Mw -->|Latency, RAM, HTTP Status| ApiLog[("api_logs + api_monitoring.log")]
    WebCtrl --> DB[("pesanan_helm")]
    ApiCtrl --> DB
    MonitorUI["Monitoring Workbench (/monitoring)"] -->|Poll /api/monitoring/*| TelSvc["TelemetryService"]
    TelSvc --> ApiLog
```

## Key Engineering & Security Highlights

- **Workshop Order Operations (`/helmcraft`):** jQuery + AJAX live search, status filtering, 100-page pagination (`1,000` seeded dummy orders via `HelmcraftSeeder`), 1-click inline AJAX status progression (`PATCH /helmcraft/{id}/status`), AJAX delete with live KPI recalculation (`Antri`, `Proses`, `Selesai`, Omzet), validated helmet photo upload with MIME-derived extension & old-file cleanup, and formula-injection-safe CSV export (`GET /helmcraft/export`).
- **Four Golden Signals Middleware (`ApiMonitoringMiddleware` + `TelemetryService`):** Captures latency (ms), PHP peak memory saturation (MB and %), HTTP status classes, and sanitized error messages on `/api/*` routes while excluding `/api/monitoring/*` from self-logging. Computes time-windowed aggregates (`15m`, `1h`, `24h`, `all`) and bounded P50/P95/P99 percentiles without loading unbounded rows into PHP memory.
- **Security Hardening:**
  - Safe DOM construction (`document.createElement` + `textContent`) in the monitoring UI to prevent Stored XSS from crafted request paths or error messages.
  - Auth rate limiting (`throttle:10,1`) on `/login`, `/api/login`, and `/api/register`.
  - Destructive log clearing (`DELETE /api/monitoring/logs` and `DELETE /monitoring/logs`) restricted to authenticated callers.
  - Shared `FormRequest` validation (`StorePesananRequest`, `UpdatePesananRequest`), clamped `per_page` bounds (`1..100`), numeric route constraints, and CSV spreadsheet formula neutralization.
- **Pastel Paint-Swatch Atelier UI & Radial Orbital Menu (`DESIGN.md`):** Zero render-blocking Tailwind CDN; served via a bespoke WCAG AA verified CSS token stylesheet (`public/css/helmcraft.css`) with asymmetric pastel cards (sage, peach, lavender, sky, rose), a minimal top bar, and a solar-system radial orbital menu with Escape close and `prefers-reduced-motion` support.

## API & QA Documentation

- **OpenAPI 3.0 Specification:** [`docs/openapi.yaml`](docs/openapi.yaml)
- **Postman QA Suite (with test assertions):** [`docs/postman_collection.json`](docs/postman_collection.json)
- **Design Direction & Tokens:** [`DESIGN.md`](DESIGN.md)

| Method | Endpoint | Auth | Description |
|---|---|---|---|
| `POST` | `/api/register` | Public (`10/min`) | Register account and issue Sanctum token |
| `POST` | `/api/login` | Public (`10/min`) | Authenticate and issue Sanctum token |
| `GET` | `/api/me` | Bearer | Return authenticated user profile |
| `POST` | `/api/logout` | Bearer | Revoke current access token |
| `GET` | `/api/pesanan` | Public | Paginated order list (`cari`, `status`, `per_page` 1..100) |
| `GET` | `/api/pesanan/{id}` | Public | Fetch single order detail (`PesananResource`) |
| `POST` | `/api/pesanan` | Bearer | Create a new helmet repaint order |
| `PUT` | `/api/pesanan/{id}` | Bearer | Partially or fully update an order |
| `DELETE` | `/api/pesanan/{id}` | Bearer | Delete an order |
| `GET` | `/api/monitoring/metrics` | Public | Aggregate Four Golden Signals (`?window=15m\|1h\|24h\|all`) |
| `GET` | `/api/monitoring/logs` | Public | Paginated audit log (`?status_group=2xx\|4xx\|5xx`, `?search=`) |
| `DELETE` | `/api/monitoring/logs` | Bearer | Clear recorded database and file telemetry logs |

## Local Setup

1. Install PHP dependencies and initialize local environment:

```bash
composer install
cp .env.example .env
php artisan key:generate
```

2. Create the SQLite database file (or configure MySQL in `.env`), then migrate and seed **1,000 dummy helmet orders** plus the local admin account:

```bash
touch database/database.sqlite
php artisan migrate --seed
```

Seeded local admin credentials:
- Email: `admin@helmcraft.test`
- Password: `password123`

3. Start the local server:

```bash
php artisan serve
```

- Workshop console: `http://127.0.0.1:8000/helmcraft`
- Monitoring workbench: `http://127.0.0.1:8000/monitoring`

## Automated Testing

The PHPUnit suite (26 tests, 178 assertions) runs against in-memory SQLite and covers unit percentile/health boundary logic, Sanctum auth & rate limiting, order CRUD & pagination clamping, jQuery AJAX endpoints, 1,000-row database seeding, upload security & cleanup, CSV formula neutralization, XSS rendering safety, and telemetry log authorization:

```bash
php artisan test
```
