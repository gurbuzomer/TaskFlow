# Test_Setup

**Summary:** Tests run with PHPUnit through `composer test`. The command uses PHP 8.4 inside the Sail container, the same version as CI and production. The database is an in-memory sqlite database and does not touch the development MySQL database.
**Libraries:** PHPUnit 11, Laravel testing
**Links:** [[Index]], [[Application]], [[Task_Flow]], [[Taxonomy]]

## Command

From the project root:

```
composer test
```

The command clears the config cache in the running `laravel.test` container, then runs `php artisan test`. Suites live under `tests/Unit` and `tests/Feature`. `phpunit.xml` forces `DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:`.

## Limit

The app runs on Sail. `composer test` does not call the PHP on the Windows PATH. The container must be up. Migrations and `php artisan optimize` also run inside Sail. Running `optimize` on the host caches Windows paths and takes down the Sail site described in [[Application]].
