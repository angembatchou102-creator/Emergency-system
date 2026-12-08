# Hospital Emergency Management System

This project is a modular PHP + MySQL emergency management application for hospital reception, triage, doctor workflows, and administrator controls.

## Included modules
- `login.php` – secure login and role-based routing
- `intake.php` – reception intake and patient admission queue
- `triage.php` – vital signs capture and ESI priority evaluation
- `bed_management.php` – bed occupancy map and assignment workflow
- `doctor_dashboard.php` – active casualty list and consultation notes
- `reports.php` – triage, intake, discharge, and response analytics
- `admin_users.php` – staff management and bed configuration
- `includes/db.php` – PDO database access layer
- `includes/auth.php` – session and authorization helpers
- `includes/layout.php` – reusable UI shell

## Database setup
1. Create MySQL/MariaDB database and import `schema.sql`.
2. Ensure the database credentials match your local environment or set these environment variables:
   - `DB_HOST`
   - `DB_PORT`
   - `DB_NAME`
   - `DB_USER`
   - `DB_PASS`

Example:
```bash
mysql -u root -p < schema.sql
```

## Run locally
```bash
php -S localhost:8000
```
Then open:
- http://localhost:8000/login.php

## Demo accounts
- admin / `Admin@123`
- triage_nurse / `Triage@123`
- doctor / `Doctor@123`
- reception / `Reception@123`

> For a production deployment, replace the seed password hashes with proper values generated via `password_hash()` and secure your server configuration.
