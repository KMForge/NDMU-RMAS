# Laragon and MySQL on Windows

Use Laragon with MySQL 8.4 LTS and PHP with `pdo_mysql`, `gd`, and `zip` enabled. Open Laragon Terminal for PHP, Composer, Node, and npm. Set the Apache or Nginx site's document root to `C:\NDMU-RMAS\public` and enable Laravel URL rewriting. Set `APP_URL` to the address users will open.

Start MySQL in Laragon. Create a database with the `utf8mb4` character set and a dedicated account restricted to that database. Keep MySQL bound to loopback when Laravel is on the same server. The account needs schema privileges during migrations and trigger privileges for database backups and restores. Set `DB_USERNAME` and `DB_PASSWORD` in `.env`. For Windows web processes, set these to the full paths for the selected MySQL version if the tools are absent from Apache or Nginx's PATH.

```dotenv
BACKUP_MYSQLDUMP_BINARY="C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqldump.exe"
BACKUP_MYSQL_BINARY="C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe"
```

## Fresh installation

Copy `.env.example` to `.env` if needed. Use `APP_ENV=production` and `APP_DEBUG=false` on a shared server. Set `ADMIN_EMAIL` and `ADMIN_PASSWORD` for the initial administrator, then run `scripts/setup.ps1` from Laragon Terminal. Verify the login and run `php artisan system-backup:create` before opening the site to users. If you enable database queues or scheduled backups, run the queue worker and Laravel scheduler separately from Apache or Nginx.

## Moving existing records

Keep the previous deployment, database backup, and private files available until the migration is validated. Preserve the original `APP_KEY`. Build the schema on an empty MySQL database using `php artisan migrate --force`. Transfer the records separately, preserving primary keys, timestamps, and relationships. Validate row counts, administrator access, and document downloads before changing the live database settings. Copy `storage/app/private` if documents were stored locally. Existing Supabase Storage objects can be accessed using the same storage configuration.

PostgreSQL backup archives require PostgreSQL to restore. For MySQL recovery, use archives created from the intended MySQL database. MySQL schema statements commit independently, so the app stays in maintenance mode if a MySQL restore fails after it starts. Recover from the pre-restore archive before running `php artisan up`.

For an existing PostgreSQL deployment, explicitly configure `DB_CONNECTION=pgsql` and its connection settings in `.env`.
