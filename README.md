# AsgardCRM Scaffolding

A minimal, ready-to-run Laravel 13 app that installs [`fazzinipierluigi/asgardcrm`](https://github.com/fazzinipierluigi/AsgardCRM) — the entity/workflow CRM engine — and gets you a working login screen, install wizard, and admin panel with no extra wiring. Analogous to Breeze/Jetstream: clone it, `composer install`, migrate, and go.

The package provides login (classic + SAML + social), the install/update wizard, admin CRUD for users/roles/login-providers, and the whole entity/workflow/calendar/documenti/webmail engine. This repo only supplies what has to stay host-owned: the `User` model, the sidebar/dashboard layout, and bootstrap wiring.

## Install

```bash
composer install
cp .env.example .env
php artisan key:generate
```

By default `DB_CONNECTION=sqlite` against `database/database.sqlite` (create it with `touch database/database.sqlite` if missing).

Icons render as inline SVG from `@tabler/icons`, installed by this app (the package doesn't ship its own copy for runtime use):

```bash
npm install @tabler/icons
```

Migrate and seed one admin user (`admin` / `password`):

```bash
php artisan migrate
php artisan db:seed
```

```bash
php artisan serve
```

Log in at `/login` with `admin` / `password`. First request also self-heals the install-wizard gate (`crm.installed` middleware) once it sees an existing `users` row, so you don't have to walk through `/install` manually after seeding by hand — though the real wizard works too, on a fresh empty database.

## What lives where

- **`app/Models/User.php`** — implements `Fazzinipierluigi\AsgardCRM\Contracts\CrmUser`. Change this if your own app needs a different user shape; the package only ever talks to it through the contract + `config('crm.user_model')`.
- **`resources/views/layouts/`** — `base.blade.php` (sidebar, topbar, entity menu) and `admin.blade.php` (admin section) are host-owned by design: the package's own admin/entity views `@extend('layouts.admin')`/`@extend('layouts.base')` expecting them to exist here, unprefixed. Adapt them freely — logo, colors, menu structure are yours to own.
- **`routes/web.php`** — just `/` (redirects to login) and `/dashboard`. Everything else (`/login`, `/install`, `/admin/*`, entity/workflow/calendar/documenti/mail routes) comes from the package.
- **`bootstrap/app.php`** — applies the package's `crm.installed`/`crm.up-to-date` middleware aliases to the `web` group, and exempts the SAML ACS callback from CSRF (the IdP POSTs with no token from this app). `ApplyUserPreferences` (locale-from-user-setting) is pushed onto `web` by the package itself — nothing to wire here.
- **`database/seeders/DatabaseSeeder.php`** — one admin user, no demo data. The package ships its own demo entity seeders (`Fazzinipierluigi\AsgardCRM\Database\Seeders\*EntitySeeder`) if you want a populated Clienti/Fatture/Preventivi/etc. environment — call them explicitly, they're not wired into this seeder.
- **`database/migrations/`** — published from the package (`crm-migrations`, `crm-migrations-users` tags) and committed here, same reasoning as Breeze: no extra `vendor:publish` step needed after cloning.
- **`public/vendor/crm/`, `public/hugerte/`** — the package's own pre-built Vite output and HugeRTE runtime assets (`crm-assets` tag), committed for the same reason.

## Tests

```bash
php artisan test
```

`tests/Feature/AuthenticationTest.php` covers: guest redirect, login success/failure, dashboard access, and a protected package route (`/admin/entities`) with and without the admin role (403 via `just-a-gate`'s `acl` middleware).

## Updating the package

This repo's `composer.json` points `fazzinipierluigi/asgardcrm` at a local path repository (`../AsgardCRM`, expects the package repo checked out as a sibling directory) via `@dev`. Once the package is tagged and published, switch to a version constraint instead.
