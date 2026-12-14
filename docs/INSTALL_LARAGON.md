# Detailed Laragon Installation

## 1. PHP

Use PHP 8.2 or newer. In Laragon, select a compatible PHP version and restart Laragon.

## 2. Place project

Extract the project under your Laragon web root, e.g. `C:\laragon\www\shipment-management-system`.

## 3. Composer

Open Laragon Terminal in the project folder and run `composer install`.

PhpSpreadsheet requires common PHP extensions including GD, mbstring, XML and ZIP. Enable `gd`, `mbstring`, `pdo_mysql`, `xml`, `fileinfo` and `zip` before running Composer.

For the documented upload limits, set the active CLI and web-server `php.ini` to at least:

- `upload_max_filesize = 32M`
- `post_max_size = 32M`
- `memory_limit = 512M`
- `max_execution_time = 300`

Restart Laragon after changing PHP configuration and confirm with `php tools/check_requirements.php`.

## 4. Environment

Copy `.env.example` to `.env` and set:

- `APP_URL=http://shipment-management-system.test`
- `DB_DATABASE=shipment_management`
- `DB_USERNAME=root` (or your database user)
- `DB_PASSWORD=` according to your MySQL configuration
- `DB_CONNECTION=mysql`
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://your-production-host`
- `SESSION_SECURE_COOKIE=true`
- a unique `INITIAL_ADMIN_PASSWORD` before the first seed

## 5. Database

Create the database with HeidiSQL/phpMyAdmin/Laragon, then run:

- `php artisan key:generate`
- `php artisan migrate --seed`

For a production release, install pinned dependencies and cache the application:

- `composer install --no-dev --optimize-autoloader`
- `php artisan optimize`

## 6. First login

Set `INITIAL_ADMIN_EMAIL` and a unique `INITIAL_ADMIN_PASSWORD` before the first seed. Seeding refuses to create an administrator without an explicit password and never resets an existing administrator to a default credential.

## 7. Import your historical workbooks

Use Legacy Excel Import → Analyze Workbook. Review warnings/errors first. Commit only after checking the preview.

## 8. Scheduler

Run the scheduler during local testing or configure the normal Laravel scheduler on the production server. The scheduled command scans storage, DO and detention dates.

On Windows, register a Scheduled Task that runs `php artisan schedule:run` from the project directory every minute. The deployment checker verifies the resulting scheduler heartbeat.

## 9. Production operations

Terminate TLS at the web server or trusted proxy, schedule `php artisan schedule:run` every minute, configure database and private-document backups, configure log rotation and retention, and use a real mail transport for deadline notifications.
