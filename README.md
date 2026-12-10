# MySQL to Laravel Migrations

Convert an existing MySQL database into Laravel migrations from your browser.

## Overview

Moving a project to Laravel usually means reverse engineering its database into migrations. This web application does that for you: upload a SQL dump, pick the tables you want, and download ready-to-use migration files as a zip.

It is built with Laravel 13 and uses [kitloong/laravel-migrations-generator](https://github.com/kitloong/laravel-migrations-generator) to write the migrations.

## Features

- User registration, login and password reset
- Upload a `.sql` dump file
- Choose which tables to convert
- Download the migrations as a zip, including separate foreign key migrations
- Migrations use Laravel's default index and foreign key names, and are not tied to a database connection

## Requirements

- PHP 8.3 or later, with the `pdo_mysql` and `zip` extensions and the [extensions Laravel needs](https://laravel.com/docs/deployment#server-requirements)
- [Composer](https://getcomposer.org)
- MySQL 8

## Installation

```bash
git clone https://github.com/vizrex/MySQL-to-Laravel-Migrations.git
cd MySQL-to-Laravel-Migrations/mysql-to-laravel-migrations
composer setup
```

`composer setup` installs the dependencies, creates `.env` and generates the application key.

### Create the databases

The application needs two databases:

| Database | Holds |
|---|---|
| `mysql_to_laravel` | User accounts |
| `mysql_to_laravel_temp` | Uploaded dumps, while they are being processed. **Everything in it is deleted.** |

> [!WARNING]
> The SQL in an uploaded file is executed on your MySQL server. The user for the temporary database must have no access to anything else. Never use `root`, and never grant it global privileges.

```sql
CREATE DATABASE mysql_to_laravel;
CREATE DATABASE mysql_to_laravel_temp;

CREATE USER 'mysql_to_laravel'@'localhost' IDENTIFIED BY 'choose-a-password';
GRANT ALL PRIVILEGES ON mysql_to_laravel.* TO 'mysql_to_laravel'@'localhost';

CREATE USER 'mysql_to_laravel_temp'@'localhost' IDENTIFIED BY 'choose-another-password';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, ALTER, INDEX, REFERENCES,
      LOCK TABLES, CREATE VIEW, SHOW VIEW
    ON mysql_to_laravel_temp.* TO 'mysql_to_laravel_temp'@'localhost';
```

Put the two passwords in `.env` (`DB_PASSWORD` and `TEMP_DB_PASSWORD`), then create the tables and start the application:

```bash
php artisan migrate
php artisan serve
```

Open <http://localhost:8000> and register an account.

## Configuration

Settings live in `.env`.

| Variable | Default | Description |
|---|---|---|
| `DB_*` | `mysql_to_laravel` | The application's own database |
| `TEMP_DB_HOST`, `TEMP_DB_PORT` | `127.0.0.1`, `3306` | Server for the temporary database |
| `TEMP_DB_DATABASE` | `mysql_to_laravel_temp` | Temporary database. Must not be shared with anything else |
| `TEMP_DB_USERNAME`, `TEMP_DB_PASSWORD` | `mysql_to_laravel_temp`, empty | User limited to the temporary database |
| `DUMP_MAX_UPLOAD_KB` | `10240` | Largest dump accepted, in kilobytes |
| `MAIL_*` | `log` mailer | Used for password reset emails |

PHP's `upload_max_filesize` (2 MB by default) and `post_max_size` must be at least as large as `DUMP_MAX_UPLOAD_KB`.

### Deploying to a server

- Point the web server's document root at the `public/` directory. Never serve the project directory itself, as that would expose `.env`.
- Make `storage/` and `bootstrap/cache/` writable by the web server.
- Set `APP_ENV=production` and `APP_URL`, keep `APP_DEBUG=false`, and run `php artisan optimize`.
- Anyone who can reach the application can register and run SQL in the temporary database. Restrict access if it is not meant to be public.

## Usage

1. Export your database structure. Data is not needed:

   ```bash
   mysqldump --no-data --skip-triggers --set-gtid-purged=OFF --no-tablespaces \
       -u your_user -p your_database > schema.sql
   ```

2. Log in and upload `schema.sql`.
3. Select the tables you want.
4. Click **Generate migrations** and unzip the download into your project's `database/migrations` directory.
5. Review the files, then run `php artisan migrate`.

## Testing

Create one more database for the integration tests, which empty it as they run:

```sql
CREATE DATABASE mysql_to_laravel_test;
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, ALTER, INDEX, REFERENCES,
      LOCK TABLES, CREATE VIEW, SHOW VIEW
    ON mysql_to_laravel_test.* TO 'mysql_to_laravel_temp'@'localhost';
```

```bash
composer test            # needs the pdo_sqlite extension
vendor/bin/pint --test   # code style
```

The tests that need MySQL are skipped if the database cannot be reached.

## Known limitations

- Only tables are converted. Views, stored procedures, functions and triggers are not.
- The dump must describe a single database, without `CREATE DATABASE` or `USE` statements or database-qualified table names. Do not export with `--databases` or `--all-databases`.
- `DELIMITER` blocks are not supported, so export without triggers and routines.
- Each statement must end with a semicolon at the end of a line, as `mysqldump` writes it.
- Views defined by another MySQL user cannot be imported by the restricted user. Leave them out with `--ignore-table=your_database.view_name`.
- Tables with a comma or a dot in their name cannot be converted, and a table named `migrations` is skipped.
- Dumps are processed one at a time. Concurrent users wait their turn.

## License

[GNU General Public License v3.0](LICENSE)

## Credits

Migrations are generated by [kitloong/laravel-migrations-generator](https://github.com/kitloong/laravel-migrations-generator). Version 1 used [Xethron/migrations-generator](https://github.com/Xethron/migrations-generator).

## About Vizrex

We have begun to gradually open-source the tools and utilities that we develop for in-house use. Your contributions and feedback are warmly welcomed! You can view our other open-source projects on our [GitHub page](https://github.com/Vizrex).

To know more about us, [visit our website](http://vizrex.com) or find us on [Facebook](https://facebook.com/VizrexPakistan), [Twitter](https://twitter.com/VizrexPakistan) and [LinkedIn](https://www.linkedin.com/company/vizrex).
