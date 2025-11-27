# Visitor Photo Slideshow

A real-time, privacy-conscious Visitor Photo Slideshow built with **PHP 8+**, **SQLite**, and **Vanilla JavaScript**. Visitors register with their display name, grant explicit public display consent, receive a unique returning-visitor code (`VST-XXXXXXXX`), and upload photos that appear automatically on a full-screen Smart TV or kiosk display.

## Technology Stack & Rationale
- **PHP 8.1+**: Zero external Composer dependencies, native multipart upload handling, `finfo` magic-byte inspection, and PDO database support.
- **SQLite 3 (WAL mode)**: Single-file relational database requiring zero daemon setup while supporting concurrent visitor uploads safely.
- **Vanilla HTML/CSS/ES6 JS**: Lightweight, zero-build frontend with real-time upload progress bars (`XMLHttpRequest`) and non-blocking slideshow polling (`fetch`).

## Setup & Running Locally
1. Copy `.env.example` to `.env` and update `ADMIN_PASSWORD`:
   ```bash
   cp .env.example .env
   ```
2. Ensure PHP 8.1+ has `pdo_sqlite`, `fileinfo`, and `gd` extensions enabled.
3. Start the built-in PHP server from the project root:
   ```bash
   php -S 0.0.0.0:8000 -t public
   ```
4. Open the interfaces:
   - **Visitor Upload Portal:** `http://localhost:8000/index.php`
   - **Smart TV Live Slideshow:** `http://localhost:8000/slideshow.php`
   - **Admin Moderation Panel:** `http://localhost:8000/admin.php`
5. Run automated verification tests:
   ```bash
   php tests/run_tests.php
   ```
