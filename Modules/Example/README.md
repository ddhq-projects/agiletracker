# Example module

The reference module. It is shipped **disabled**: the committed
`modules_statuses.json` has no entry for it, and a missing entry means disabled.

Enable it with `php artisan module:enable Example`, from `/settings/modules`, or
set `{"Example": true}` in the status file. A disabled module registers no
provider, no routes and no Filament components, so it costs nothing.

## What it demonstrates

- `app/Filament/Resources/ExampleNoteResource.php` — a resource discovered into
  the main panel, backed by the module's own `example_notes` table.
- `app/Filament/Settings/Pages/ExampleModuleSettings.php` — a page discovered
  into the settings panel only.
- `app/Providers/ExampleServiceProvider.php` — the two extension mechanisms:
  a filter on `items.table.columns` and a render hook scoped to the item list.
- `routes/web.php` — the module's own route, `GET /examples`.

## Constraints

- `module:disable` does not roll back migrations and does not delete data.
- Module Composer dependencies land in the shared `vendor/`.
- With cached routes a status change needs `php artisan optimize`.
