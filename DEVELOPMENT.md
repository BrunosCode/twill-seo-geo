# Development Guide

## Requirements

- PHP 8.2+
- Composer
- Node.js (for the Twill asset build)

## Setup

```bash
composer install
# Build the workbench: SQLite DB, migrations, admin user, Twill assets
composer build
```

## Running the dev server

```bash
composer serve
```

The admin is at `http://localhost:8000/admin`, credentials `test@test.test` / `test@test.test`. The SEO checklist is at `/admin/seo/status`.

To reset the database, delete `vendor/orchestra/testbench-core/laravel/database/database.sqlite` and run `composer build` again.

## Commands

```bash
composer test       # Pest
composer analyse    # PHPStan (Larastan)
composer format     # Pint
composer lint       # Pint + PHPStan
php vendor/bin/testbench <command>   # artisan in the workbench
```

Tests render the admin pages with a stand-in for Twill's layout (`tests/Fixtures/views`), because the real one needs the built Twill assets.

PHPStan also analyses `tests/Fixtures`: it checks a trait only in the context of the classes that use it, and the package's repository traits are used only there.

## Dependencies

`composer.lock` is not committed. Never install a release younger than 7 days: start from a lock whose versions are older (for example the one of TwillTranslationHandler) and update single packages.

## Structure

```
src/
├── Core/                           # No Twill here: enforced by tests/ArchTest.php
│   ├── Status/                     # SEO checklist: Feature, BaseFeature, Check,
│   │                               # Coverage, FeatureRegistry, StatusReport
│   └── Robots/                     # RobotsFeature, RobotsController
├── Http/Controllers/
│   └── SeoStatusController.php     # Admin checklist page
└── TwillSeoGeoServiceProvider.php  # Config, views, routes, navigation

config/seo-geo.php                  # Features and models
resources/views/status/             # Checklist page
workbench/                          # Dev environment (orchestra/testbench)
```

`Core` must not depend on Twill or on the rest of the package, so it can become a Laravel package of its own (`brunoscode/laravel-seo-geo`) when a project without Twill needs it.

## Adding a feature

1. Create the feature under `src/Core/<Name>/` (or outside `Core` when it needs Twill), extending `BaseFeature`.
2. Add its entry to `config/seo-geo.php`, with `enabled`, `class` and its options.
3. Register its routes in `TwillSeoGeoServiceProvider` only when the feature is enabled.
4. Test the behaviour and every check, passing and failing.
