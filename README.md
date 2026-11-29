# Room Booking System

PHP + MariaDB room/classroom booking system.

## Structure

- `actions/`: POST handlers for auth, bookings, rooms, and holidays.
- `includes/`: config, database connection, session, auth, helpers, CSRF, language, and settings.
- `views/`: reusable UI fragments for dashboard, admin, bookings, and layout alerts.
- `assets/`: CSS, JS placeholders, and images used by the PHP pages.
- `database/`: schema, seed data, and migrations.
- `storage/`: generated exports and logs.

Main pages stay in the root for now: `dashboard.php`, `admin.php`, `book.php`,
`my_bookings.php`, `login.php`, `register.php`, `logout.php`, and schedule pages.

## Database

Connection settings live in `includes/config.php` and can be overridden with:

```text
DB_HOST
DB_USER
DB_PASS
DB_NAME
```

Migrations are in `database/migrations/`.

Run the local launcher from the project root outside `htdocs`:

```powershell
.\تشغيل-المشروع.bat
```

Then open:

```text
http://127.0.0.1:8000/login.php
```

## Test Account

The current seed data includes admin users such as:

```text
ali@hie.edu / 123456
```
