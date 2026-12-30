# Lodging Reservation Management System

A full-stack PHP 8.2 web application for managing lodge rooms, add-on accommodations, customer reservations, and guest inquiries, backed by **Cloudflare D1 (SQLite)** over its REST API and containerized for **Render (Docker)** deployment.

## Features

- **Public Portal & Room Search**: Browse featured rooms, search rooms by name or description (`?page=rooms&q=...`), view room photo carousels, read lodge policies, and submit contact inquiries.
- **Customer Accounts & Reservations**: Register/login with bcrypt-hashed passwords, check room availability (with overlap prevention), calculate nightly + accommodation totals server-side, view reservation status, cancel active bookings, and update account profiles.
- **Admin Dashboard**: Role-protected dashboard showing live counts (active rooms, accommodations, pending bookings, unread inquiries), plus full CRUD for Rooms (with multi-image upload), Accommodations, Bookings (approve/cancel/complete/delete), Inquiries (view/read/delete), System Info/Branding, and Admin Profile.
- **Health Check Endpoint**: `/health.php` verifies live Cloudflare D1 connectivity and returns HTTP `200` JSON (`{"status":"ok","database":"connected"}`).

## Tech Stack

- **Backend**: PHP 8.2 (Apache)
- **Database**: Cloudflare D1 (SQLite) via REST API (`/query` with `?` parameter bindings & atomic `batch()`)
- **Frontend**: Bootstrap 4, AdminLTE 3, jQuery, DataTables, Summernote, SweetAlert2, FontAwesome
- **Deployment**: Docker (`php:8.2-apache`) + `render.yaml`

## Project Structure

- `index.php`, `portal.php`, `rooms.php`, `view_room.php`, `book_form.php`, `my_account.php`, `edit_account.php` — Public & customer views
- `admin/` — Role-protected admin dashboard and CRUD modules
- `classes/` — `DBConnection.php`, `SystemSettings.php`, `Login.php`, `Master.php`, `Users.php`
- `includes/` — `env.php`, `D1Client.php`, `security.php`
- `schema.sql` — Cloudflare D1 SQLite schema and initial seed data
- `health.php` — Database connectivity health endpoint
- `Dockerfile`, `.dockerignore`, `render.yaml`, `.htaccess` — Container, security, and Render config

## Default Seed Accounts

| Role | Username | Password | Login URL |
| :--- | :--- | :--- | :--- |
| Administrator | `admin` | `admin123` | `/admin/login.php` |
| Customer | `jsmith` | `user123` | `/` (Login modal) |

> **Security Note**: Change seeded passwords immediately after deploying to production.

## Local Setup

1. Copy `.env.example` to `.env` and fill in your Cloudflare D1 credentials (supports either `CF_*` or `CLOUDFLARE_*` prefixes):
   ```env
   CF_ACCOUNT_ID=your_cloudflare_account_id
   CF_API_TOKEN=your_cloudflare_api_token
   CF_D1_DATABASE_ID=your_cloudflare_d1_database_id
   APP_ENV=local
   APP_TIMEZONE=Asia/Manila
   ```
2. Apply `schema.sql` to your Cloudflare D1 database (via Wrangler CLI or Cloudflare D1 REST API).
3. Start the local PHP server from the repository root:
   ```bash
   php -S 127.0.0.1:8000
   ```
4. Verify `http://127.0.0.1:8000/health.php` returns `{"status":"ok","database":"connected"}` and open `http://127.0.0.1:8000/`.

## Deploying on Render (Docker)

1. Push this repository to GitHub (`main` branch).
2. In the Render Dashboard, create a **New Web Service** (or **Blueprint** using `render.yaml`) connected to your GitHub repository with **Runtime: Docker**.
3. Set the required environment variables under **Environment**:
   - `CF_ACCOUNT_ID`
   - `CF_API_TOKEN`
   - `CF_D1_DATABASE_ID`
   - `APP_ENV=production`
   - `APP_TIMEZONE=Asia/Manila`
4. Set Health Check Path to `/health.php` and deploy.

## Security Measures

- **Bcrypt Passwords**: All user and admin accounts use `password_hash()` and `password_verify()`.
- **Parameterized SQLite Queries**: All D1 queries use `?` positional bindings via `D1Client`.
- **Role & Session Enforcement**: Admin pages and AJAX endpoints enforce `require_admin()`, customer actions enforce `require_login()` and ownership checks, and session cookies use `HttpOnly`, `SameSite=Lax`, and proxy-aware `Secure`.
- **Strict Routing & Path Safety**: Public and admin `?page=` parameters use strict allowlists; image deletions validate paths inside `uploads/`; `.htaccess` blocks HTTP access to `.env`, `schema.sql`, `includes/`, `render.yaml`, and `Dockerfile`.
