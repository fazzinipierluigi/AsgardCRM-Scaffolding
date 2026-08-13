# AsgardCRM Scaffolding

A minimal, ready-to-run Laravel 13 host for the `fazzinipierluigi/asgardcrm` package (sibling repo, expected checked out at `../AsgardCRM`, required here via a `path` composer repository). This repo is the reference consumer used to verify the package end-to-end — it owns almost nothing itself: the `User` model, the sidebar/dashboard layout, `bootstrap/app.php`'s middleware wiring, and that's essentially it. Login, the install/update wizard, admin CRUD (Users/Roles/Login-providers), and the whole entity/workflow/calendar/documenti/webmail engine all come from the package.

## What's host-owned here vs package-owned

- **`app/Models/User.php`** — implements `Fazzinipierluigi\AsgardCRM\Contracts\CrmUser`. This is the one thing that can *never* live in the package (see the package's own `CLAUDE.md`) — change it freely for a different user shape, the package only ever talks to it through the contract + `config('crm.user_model')`.
- **`resources/views/layouts/base.blade.php` / `admin.blade.php`** — sidebar, topbar, entity menu, admin section wrapper. The package's own views `@extend('layouts.admin')`/`@extend('layouts.base')` unprefixed, expecting a host to supply them. Logo, colors, menu structure are yours to own; don't expect the package to ship or override these.
- **`bootstrap/app.php`** — applies the `crm.installed`/`crm.up-to-date` router aliases (registered by `AsgardCRMServiceProvider`, not auto-applied — see the package's `CLAUDE.md`) and the SAML ACS CSRF exception. `ApplyUserPreferences` is *not* wired here on purpose — the package pushes it onto the `web` group itself.
- **`routes/web.php`** — just `/` and `/dashboard`. Everything else (`/login`, `/install`, `/admin/*`, entity/workflow/calendar/documenti/mail routes) comes from the package via `AsgardCRMServiceProvider::boot()`.
- **Published, committed migrations/assets** (`database/migrations/`, `public/vendor/crm/`, `public/hugerte/`, `lang/`) — these are `vendor:publish`'d copies of package output, committed here Breeze/Jetstream-style so a fresh clone works with no extra step. If the package changes something that affects these, republish and recommit them here (see "Keeping in sync" below) — don't hand-edit them.

## Keeping in sync with the package

This repo tracks `fazzinipierluigi/asgardcrm` via a local `path` repository, not a version tag — a path repo doesn't auto-refresh. After changing package code in `../AsgardCRM`:

```bash
composer update fazzinipierluigi/asgardcrm --no-interaction
```

If the change affects published output, re-run the relevant tag(s) and commit the result here:

```bash
php artisan vendor:publish --tag=crm-config --force
php artisan vendor:publish --tag=crm-migrations --force
php artisan vendor:publish --tag=crm-migrations-users --force
php artisan vendor:publish --tag=crm-assets --force
php artisan vendor:publish --tag=crm-lang --force
```

Then `php artisan migrate` and a real end-to-end HTTP check (`php artisan serve` + `curl`, not just the test suite) before trusting the change — this app is the thing that catches package bugs invisible to the package's own standalone Testbench suite (host-only view/route interactions, real Vite asset resolution, real Laravel bootstrap ordering).

## Known trap: `storage/installed`

The `crm.installed` middleware self-heals (stamps `storage/installed` the first time it sees an existing `users` row) but the marker file itself must **never** be committed — a tracked `storage/installed` would make every fresh clone skip the install wizard from the first checkout, which happened once by accident during this repo's initial verification and was removed. It's gitignored now; if you touch install-wizard-related code and manually create the marker for testing, don't `git add` it.

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite   # DB_CONNECTION=sqlite by default
npm install @tabler/icons        # icons render as inline SVG from here, package doesn't ship its own copy
php artisan migrate
php artisan db:seed              # one admin user, admin/password
php artisan serve
```

Demo entity data (Clienti, Fatture, Preventivi, Ticket, etc.) is *not* seeded by default — the 14 `Fazzinipierluigi\AsgardCRM\Database\Seeders\*EntitySeeder` classes live in the package; call them from `database/seeders/DatabaseSeeder.php` if you want them.

## Testing

Standard Laravel/Pest — `php artisan test` or `vendor/bin/pest`. `tests/Feature/AuthenticationTest.php` covers guest redirect, login ok/ko, dashboard access, an admin route with/without the admin role, logout.

## Pint

If you've modified any PHP files: `vendor/bin/pint --dirty --format agent` before finalizing.
