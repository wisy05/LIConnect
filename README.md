# LIConnect

LIConnect is a web system for managing university industrial training (*Latihan Industri*, LI): applications, placements, logbooks, supervisor visits, expense claims and evaluations, all in one place.

It has five portals, one for each role:

| Portal | Who uses it | What they do |
|---|---|---|
| Student | Students | Apply for positions, upload documents, fill in the logbook, submit progress reports, request a placement change |
| Company | Company HR | Post positions, decide on applications, confirm placements |
| Supervisor | Company supervisors | Verify logbooks, evaluate students |
| Lecturer | Faculty supervisors (SVF) | Review reports, record visits, submit expense claims |
| Admin | Faculty LI administrators | Manage users and companies, allocate SVFs by state, approve placements and claims |

**Built with:** Laravel 13, PHP 8.3, Blade, Tailwind CSS 4, Vite 8 and Microsoft SQL Server.

---

## Requirements

| Software | Version | Notes |
|---|---|---|
| PHP | 8.3 or newer | [Laragon](https://laragon.org/) is an easy way to get PHP on Windows |
| Composer | 2.x | |
| Node.js | 20.19+ or 22.12+ | Includes npm |
| SQL Server | Express edition is enough | [Download](https://www.microsoft.com/sql-server/sql-server-downloads) |
| ODBC Driver for SQL Server | 17 or 18 | [Download](https://learn.microsoft.com/sql/connect/odbc/download-odbc-driver-for-sql-server) |
| PHP drivers for SQL Server | Must match your PHP version | [Download](https://learn.microsoft.com/sql/connect/php/download-drivers-php-sql-server) |

### Enable the PHP extensions

1. Run `php -v` and `php -i` to find your PHP version and whether **Thread Safety** is enabled.
2. Copy the matching `php_sqlsrv` and `php_pdo_sqlsrv` DLL files into PHP's `ext` folder. Use the `ts` files if Thread Safety is enabled, or `nts` if not.
3. Add them to `php.ini`, using the exact file names you copied. For PHP 8.3 thread safe:

   ```ini
   extension=php_sqlsrv_83_ts_x64
   extension=php_pdo_sqlsrv_83_ts_x64
   ```

4. In the same file, make sure `fileinfo`, `gd`, `mbstring`, `openssl`, `zip`, `pdo_sqlite` and `sqlite3` are enabled. The last two are only used by the automated tests.
5. Check the result. Both `sqlsrv` and `pdo_sqlsrv` should be listed:

   ```bash
   php -m
   ```

---

## Installation

### 1. Get the code

```bash
git clone https://github.com/wisy05/LIConnect.git
cd LIConnect
```

### 2. Install the dependencies

```bash
composer install
npm install
```

### 3. Create the environment file

```bash
cp .env.example .env
php artisan key:generate
```

In Windows Command Prompt, use `copy` instead of `cp`.

### 4. Create the database

Create an empty database named `LIConnect` in SQL Server Management Studio, or run:

```bash
sqlcmd -S "localhost\SQLEXPRESS" -E -C -Q "CREATE DATABASE LIConnect"
```

### 5. Check the database settings

The default `.env` connects to a local SQL Server Express instance with Windows Authentication:

```ini
DB_CONNECTION=sqlsrv
DB_HOST=localhost\SQLEXPRESS
DB_PORT=
DB_DATABASE=LIConnect
DB_USERNAME=
DB_PASSWORD=
DB_TRUST_SERVER_CERTIFICATE=true
```

- Keep `DB_PORT` empty when you use a named instance such as `\SQLEXPRESS`.
- To use a SQL Server login instead, fill in `DB_USERNAME` and `DB_PASSWORD`.

### 6. Create the tables and demo data

```bash
php artisan migrate --seed
```

Run this once, on an empty database. To create the tables without demo data, leave out `--seed`.

> **Warning:** `php artisan migrate:fresh` deletes every table and all data. Do not run it on a database you want to keep.

### 7. Build the frontend

```bash
npm run build
```

### 8. Start the application

```bash
php artisan serve
```

Open <http://localhost:8000>.

---

## Demo accounts

These accounts exist only if you seeded the database.

| Role | Email | Password |
|---|---|---|
| Company | `hr@nexora.example.my` | `password` |
| Company supervisor | `farah.lim@nexora.example.my` | `password` |
| Lecturer (SVF) | `safiza@utem.example.my` | `abcd1234` |
| Admin | `ameer@utem.example.my` | `password` |

For a student, register a new account (the email must end with `@student.utem.edu.my`), or use any seeded student account, such as `b032520043@student.utem.edu.my`. Every seeded student uses the password `abcd1234`.

### Empty FTMK accounts

Use these to test the whole workflow from the start. They have no positions, applications or placements yet. The password for all of them is `abcd1234`.

| Role | Email |
|---|---|
| Student | `ftmk.student@liconnect.test` |
| Company | `ftmk.company@liconnect.test` |
| Company supervisor | `ftmk.supervisor@liconnect.test` |
| Lecturer (SVF) | `ftmk.lecturer@liconnect.test` |
| Admin | `ftmk.admin@liconnect.test` |

To add only these accounts to a database you already have:

```bash
php artisan db:seed --class=FtmkDummySeeder
```

> The demo passwords are public. Do not seed demo data on a live server.

---

## Development

Start the development processes, including Vite with live reload:

```bash
php artisan dev
```

### Emails

Emails, such as password reset links, are not sent by default. They are written to `storage/logs/laravel.log`. Set the `MAIL_*` values in `.env` to send real emails.

### Scheduled task

Positions past their application deadline are closed every day at 00:05. Keep the scheduler running for this to happen:

```bash
php artisan schedule:work
```

You can also close them manually with `php artisan positions:close-expired`.

### Tests

The tests use an in-memory SQLite database, so they never touch your SQL Server data.

```bash
php artisan test
```

### Project structure

| Path | Contents |
|---|---|
| `routes/modules/` | One route file per portal |
| `app/Http/Controllers/` | Controllers, grouped by portal |
| `app/Support/` | Business rules, such as `SupervisorAllocation` (SVF quota) and `ClaimPolicy` (claim capping by state) |
| `resources/views/` | Blade views, grouped by portal |
| `database/diagrams/` | Entity relationship diagram (ERD) and services diagram |

---

## Troubleshooting

| Problem | Solution |
|---|---|
| `could not find driver` | The SQL Server extensions are not loaded. Check `php -m`, then restart the terminal and web server. |
| `This extension requires the Microsoft ODBC Driver for SQL Server` | Install ODBC Driver 17 or 18. |
| Cannot connect to `localhost\SQLEXPRESS` | Check that the **SQL Server (SQLEXPRESS)** and **SQL Server Browser** services are running. |
| `Cannot open database "LIConnect"` | Create the database first (step 4), and check that your Windows user can access it. |
| `certificate chain was issued by an authority that is not trusted` | Set `DB_TRUST_SERVER_CERTIFICATE=true` in `.env` (local use only). |
| `No application encryption key has been specified` | Run `php artisan key:generate`. |
| `Vite manifest not found` | Run `npm run build`. |
| `.env` changes have no effect | Run `php artisan config:clear`. |
