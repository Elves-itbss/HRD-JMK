# JMK HR Beta

A Laravel 13 workspace for employee records, attendance, and monthly salary tracking. Each registered account manages its own private directory.

## First local setup

Install PHP 8.3 or later with PDO SQLite, Composer 2, Node.js 22.12 or later, and npm. From a fresh checkout, run

```sh
composer setup
php artisan serve
```

Open http://localhost:8000 and register an account. Add an employee before entering attendance or payroll.

Run `composer setup` only on a fresh installation. It creates the local environment, generates an application key, prepares SQLite, migrates the database, and builds assets. Keep your existing application key when updating an installation.

## Configuration

The defaults in `.env.example` use Jakarta time (`APP_TIMEZONE=Asia/Jakarta`) and Indonesian rupiah (`HR_CURRENCY=IDR`). Changing currency does not convert existing amounts. Payroll uses the base salary at first save plus bonuses minus manual deductions.

Keep .env, database files, and HR exports private. Disable debug mode and restrict registration before deploying with real employee data.

## Development

Run `composer dev` for development or `npm run build` to rebuild static assets. Run `php artisan test` after building assets. Tests use an in-memory SQLite database.
