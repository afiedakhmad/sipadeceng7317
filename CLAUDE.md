# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project overview

`sipadeceng` is a Laravel 13 app for managing design-request workflows (likely for a BPS — Badan Pusat Statistik — comms/humas team, judging by the `bps` color palette and print-header branding). It has grown well past the Laravel skeleton: domain code, Blade views, and tests are all in Indonesian, and variable/method/comment naming follows Indonesian terms throughout (`peran` = role, `permintaan` = request, `pemohon` = requester, `tugas` = task, `hasil` = result, `revisi` = revision, `kelola` = manage, `laporan` = report). Match this convention for new domain code — don't introduce English identifiers into `app/`, `routes/`, `resources/views/`, or `database/`.

Not a git repository (no `.git`) — don't assume `git` commands will work.

## Domain model

Four roles (`users.peran`, see [app/Models/User.php](app/Models/User.php) `PERAN` const and `role:` middleware):
- **pemohon** — service requester; creates `permintaan` (design requests) and approves/requests revisions on delivered results.
- **editor** — designer; works assigned requests via "Tugas Desain Saya", uploads `hasil_desain`.
- **admin** — Ketua Tim Humas; verifies/assigns incoming requests (`admin/kelola-permintaan`), manages users (`admin/pengguna`), and can also act as a pemohon on behalf of their team.
- **pimpinan** — leadership; read-only, views `laporan` (reports) and the read-only `kalender` (content calendar).

Role checks happen via the `role:peran1,peran2` route middleware ([app/Http/Middleware/EnsureUserHasRole.php](app/Http/Middleware/EnsureUserHasRole.php), aliased in [bootstrap/app.php](bootstrap/app.php)), not policies/gates. See [routes/web.php](routes/web.php) for which roles reach which route groups — the comments there explain *why* each role is included/excluded.

Central workflow entity is `Permintaan` ([app/Models/Permintaan.php](app/Models/Permintaan.php)), table `permintaan` (not the Laravel-guessed `permintaans` — `protected $table` is set explicitly). Its `status` enum drives the whole app: `diajukan` → `diverifikasi` → `dikerjakan` → `menunggu_persetujuan` → `selesai`. The array order of `Permintaan::STATUS` **is** the workflow order — `urutanStatus()` derives the stepper-UI step number from `array_search` over it, so don't reorder those keys casually. Related models: `HasilDesain` (uploaded design results), `Revisi` (revision requests), `KalenderKonten` (content calendar entries, one per `permintaan`), `AsetRepositori` (repository assets).

[app/View/Composers/NavigasiComposer.php](app/View/Composers/NavigasiComposer.php) injects nav badge counts and notification-bell items into every layout render based on the current user's role — check here first when nav counts look wrong, since no controller sets these explicitly.

## Environment (Laragon on Windows)

`php` and `npm` are **not on PATH**. Use the full binaries:

```powershell
$php = "C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe"   # PHP 8.3.30
$npm = "C:\laragon\bin\nodejs\node-v22\npm.cmd"                  # npm 10.9.4
```

All `php artisan ...` / `npm ...` commands below assume those paths.

## Commands

```powershell
# Full dev environment: serve + queue:listen + pail (logs) + vite, all in one TUI.
# On Windows this runs via `concurrently`; --inline for non-TTY output.
php artisan dev

# Individual processes if you need them separately
php artisan serve            # http://localhost:8000
php artisan queue:listen
php artisan pail             # tail application logs
npm run dev                  # vite dev server
npm run build                # production asset build

# Tests (composer test clears config first, then runs artisan test)
composer test
php artisan test
php artisan test --filter=ExampleTest          # single test / class
php artisan test tests/Feature/PermintaanTest.php # single file
php artisan test --testsuite=Unit              # Unit or Feature

# Formatting — Laravel Pint (no pint.json; uses the default `laravel` preset)
vendor/bin/pint
vendor/bin/pint --test        # check only, no writes

# Database
php artisan migrate
php artisan migrate:fresh --seed
```

`laravel/pao` is installed, so PHPUnit output is already agent-optimized — don't add extra formatting flags.

Feature test coverage is organized by role/module under `tests/Feature/` (`Admin/`, `Editor/`, `Auth/`), plus cross-cutting tests for theming (`ModeGelapTest`), layout (`LayoutSidebarTest`, `KerangkaAntarmukaTest`), and the approval flow (`PersetujuanTest`). When changing a `permintaan` status transition or a role's permitted routes, check for an existing test in the matching file before adding a new one.

## Architecture notes

**Laravel 13 conventions** — several patterns from older Laravel versions do not apply here:

- There is **no `app/Http/Kernel.php` and no `app/Console/Kernel.php`**. Middleware, exception handling, and routing are all configured fluently in [bootstrap/app.php](bootstrap/app.php); service providers are listed in [bootstrap/providers.php](bootstrap/providers.php). Console commands go in [routes/console.php](routes/console.php) or as `#[AsCommand]` classes in `app/Console/Commands/`.
- Models use **PHP attributes** rather than properties on `User` specifically: [app/Models/User.php](app/Models/User.php) declares `#[Fillable([...])]` and `#[Hidden([...])]` instead of `protected $fillable` / `$hidden`. Newer domain models (`Permintaan`, etc.) instead use the classic `protected $fillable = [...]` property — both styles coexist, follow whichever the model you're editing already uses.
- There is **no `routes/api.php`**. Run `php artisan install:api` to add API routing + Sanctum before writing API endpoints. Exception rendering already returns JSON for `api/*` and `expectsJson()` requests (see `withExceptions` in `bootstrap/app.php`).
- Health check endpoint is registered at `/up`.

**Persistence** — SQLite at `database/database.sqlite` (committed to the working tree). Cache, queue, and session all use **database drivers**, so their tables come from the `0001_01_01_*` migrations; changing `CACHE_STORE`/`QUEUE_CONNECTION`/`SESSION_DRIVER` in `.env` changes which of those tables matter. Tests override everything to in-memory/array drivers via [phpunit.xml](phpunit.xml) (`DB_DATABASE=:memory:`), so tests never touch the SQLite file.

**Frontend** — Blade + Alpine.js + **Tailwind CSS v3** (Laravel Breeze-style stack, via [tailwind.config.js](tailwind.config.js) + [postcss.config.js](postcss.config.js); `resources/css/app.css` uses `@tailwind base/components/utilities`, not the v4 `@import "tailwindcss"` syntax). `@tailwindcss/vite` (v4) is present in `package.json` but unused — `vite.config.js` only wires `laravel-vite-plugin`; don't "fix" this by adding it, it would conflict with the v3 setup actually in use.
  - Dark mode is `class`/attribute-based (`darkMode: ['selector', '[data-theme="dark"]']`), toggled via a `data-theme="dark"` attribute on `<html>`, not `prefers-color-scheme`.
  - The entire color palette is centralized as CSS custom properties in [resources/css/app.css](resources/css/app.css) (`:root` for light, `[data-theme='dark']` for dark, and a third override block under `@media print`), named by *role* (`--bg-kartu`, `--teks-redup`) not by raw color. `tailwind.config.js` maps Tailwind classes like `bg-bps-blue` onto these variables via `rgb(var(--x) / <alpha-value>)`, which is why brand-color variables are stored as bare RGB channel triples (`"27 117 187"`), not hex. When adding a new themed color, add the variable in both `:root` and `[data-theme='dark']`, then map it in `tailwind.config.js`.
  - The Laporan (reports) page is exported via the browser's native print dialog (Save as PDF), not a PDF library — its donut chart uses CSS `conic-gradient`, which libraries like dompdf don't support. Print-only styling lives in the `@media print` block at the bottom of `app.css`.
  - Entry points `resources/css/app.css` and `resources/js/app.js` are wired in [vite.config.js](vite.config.js), which also self-hosts the Instrument Sans font via the `bunny` plugin — pull it into a layout with the `@fonts` Blade directive. Views should guard `@vite(...)` the way [resources/views/welcome.blade.php](resources/views/welcome.blade.php) does, or run `npm run build` first.
