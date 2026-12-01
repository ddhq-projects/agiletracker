---
title: "Modules and hooks (module system)"
status: done
completed: 2026-12-01
rfc: ../rfc/archive/2026-05-30-plugin-system.md
---

# Spec: Modules and hooks

Feature-level work lives in `Modules/` as ordinary Laravel packages on
`nwidart/laravel-modules` 13, and the core exposes a small set of named
extension points. There are still only two extension systems in the
application: Laravel events (actions and domain facts are events) and Filament
render hooks for markup. The single new mechanism is the named filter with a
priority.

## What was done

### Runtime

- `composer.json` requires `nwidart/laravel-modules:^13`, allows the
  `wikimedia/composer-merge-plugin` and includes `Modules/*/composer.json` in
  `extra.merge-plugin.include`. A module declares its own PSR-4, so the root
  `composer.json` is never edited when a module appears.
- `config/modules.php` is published and tuned: `stubs.enabled => true` with
  `stubs.path => base_path('stubs/modules')`, `skip_broken_modules => true`, and
  the file activator's `statuses-file` read from
  `MODULES_STATUSES_FILE` with `base_path('modules_statuses.json')` as default.
- Only the customised `stubs/modules/scaffold/provider.stub` is kept; every
  other stub falls back to the package's own copy (`Stub::getPath()` falls back
  file by file), so package updates are not fought.
- The generated provider extends `Nwidart\Modules\Support\ModuleServiceProvider`,
  declares `$name`/`$nameLower`, and contains a live (inert) example filter plus a
  commented render-hook example.
- `modules_statuses.json` is committed and empty: `Modules/Example` has no entry,
  which means disabled. Only the package writes status, through
  `module:enable|disable` or `Module::enable()/disable()`.
- `Modules/Example` is the reference module: its own route (`GET /examples`), its
  own model + migration (`example_notes`), a main-panel resource
  (`ExampleNoteResource`), a settings-panel page (`ExampleModuleSettings`), a
  panel plugin declared in `module.json`, a filter on `items.table.columns` and a
  render hook scoped to `ListItems`.
- `.gitignore` covers `Modules/*/node_modules`, `Modules/*/vendor`,
  `Modules/*/dist` and the scratch test status file.

### Hook layer

- `App\Hooks\HookManager` (singleton, `App\Providers\HookServiceProvider`) is
  the registry:

  ```php
  Hook::addFilter(string $name, callable $listener, int $priority = 10, int $acceptedArgs = 1): void;
  Hook::filter(string $name, mixed $value, mixed ...$args): mixed;
  Hook::filterArray(string $name, array $value, mixed ...$args): array;
  Hook::hasFilter(string $name): bool;
  Hook::removeFilter(string $name, callable $listener): void;
  Hook::action(string $name, mixed ...$args): void;        // Event::dispatch()
  Hook::addAction(string $name, callable $listener): void; // Event::listen()
  ```

- Semantics: a lower priority runs first and equal priorities keep the
  registration order; a listener receives the value first and up to
  `acceptedArgs - 1` extra arguments; a `null` return leaves the value
  untouched; with no listeners `filter()` returns the input; a listener
  exception is rethrown in `local`/`testing` and reported (chain continues) in
  production. The manager is stateless between requests, so Octane is safe.
- Actions are Laravel events, not a second bus: `Event::fake()`, queued
  listeners, wildcards and broadcasting work unchanged. Actions deliberately
  have no priorities — if order matters, it is a filter.
- `@action('name', $arg)` renders nothing and runs the hook; `@filter('name',
  $value, $arg)` renders the filtered value escaped. HTML goes through render
  hooks or `Hook::filter()` in PHP, never through `@filter`.
- `php artisan hooks:list` prints the catalogue with listener counts and
  priorities, plus any hook a module declared on its own.
- `App\Hooks\HookPoints` is the catalogue with phpdoc per constant (arguments,
  contract, call site). Names are `{domain}.{object}.{point}`; a module's own
  points must start with the module name.

### Core extension points

| Hook | Call site |
|---|---|
| `items.table.query` | `ItemResource::getEloquentQuery()` |
| `items.table.columns` / `items.table.filters` | `ItemResource::table()` |
| `items.form.schema` / `items.infolist.schema` | `ItemResource::form()` / `infolist()` |
| `items.global_search.attributes` | `ItemResource::getGloballySearchableAttributes()` |
| `dashboard.widgets` | `Dashboard::getWidgets()` |
| `permissions.catalog` | `RolesAndPermissionsSeeder::run()` |

No action-type points were added: item facts already arrive as Eloquent events
(`Item::created|updated|deleted`) and module status changes as the package's
`modules.{name}.enabled|disabled` events.

### Filament bridge and administration

- `App\Filament\Concerns\RegistersModuleComponents` is used by both panel
  providers. The main panel discovers `Modules/*/app/Filament/{Resources,Pages,Widgets}`,
  the settings panel discovers `Modules/*/app/Filament/Settings/{Resources,Pages}`;
  a missing folder is normal, and a failing module is reported and skipped so
  the panel stays up. Panel plugins are read from `module.json`
  (`{"filament": {"plugins": [...]}}`) and registered on the panel.
- The main panel declares the `Modules` navigation group last, after
  `Collections`, so modules never displace core groups.
- `App\Filament\Settings\Pages\ModulesPage` at `/settings/modules` lists every
  discovered module with version, description, status, priority and path,
  offers Enable/Disable with a confirmation, shows a module README in a modal,
  reports broken modules with the reason and their switch disabled, warns when
  routes are cached (a status change then needs `php artisan optimize`), and
  states that a switch takes effect on the next request. A failed status write
  (read-only filesystem) is a notification, never a 500.
- `PermissionName::ModulesManage = 'modules.manage'` gates the page. It is not
  part of `PermissionName::forRole()`, so only `admin` (via `Gate::before`)
  reaches it; the settings panel's `canAccessPanel()` remains a second layer.

### Test infrastructure

- `phpunit.xml` sets `MODULES_STATUSES_FILE` to
  `storage/framework/testing/modules_statuses.json`.
- `Tests\TestCase::createApplication()` writes the fixture (`Example` enabled)
  to that file before boot, and `useModuleStatuses()` reboots the application
  with another set, re-running `migrate` for the fresh in-memory database. The
  committed `modules_statuses.json` is never touched by the suite.

## Key decisions

- **The package owns module state.** Enable/disable, discovery, generators,
  migrations and translations come from `nwidart/laravel-modules`; the
  application adds only the filter registry and the Filament bridge.
- **`Module::allEnabled()` is the single source of truth for "what is on".**
  The Filament bridge and the hook catalogue never keep a second list.
- **The access invariant is enforced structurally, not by ordering.** See the
  deviation below: a filter cannot reveal a restricted item even if it appends
  a top-level `OR`.
- **`@filter` escapes.** A listener that returns markup would otherwise be an
  XSS door behind a plausible name.
- **`filterArray()` at Filament call sites.** A listener returning a scalar
  would break a schema or a table with an unclear `TypeError`; the helper keeps
  the original array instead.

## Deviations from RFC

- **`stubs.enabled` had to be turned on.** The RFC only mentioned `stubs.path`,
  but the package reads a custom stub path only when `stubs.enabled === true`.
  With it on, only the customized provider stub is kept and every other file
  falls back to the package's own copy.
- **`items.table.query` no longer applies `scopeVisibleTo()` to the filtered
  builder.** A filter mutates the builder it is given, so a top-level `orWhere`
  became a sibling of the access group (`1 = 1 OR id = X AND (access)`) and did
  reveal a restricted item — a test caught it. `ItemResource::getEloquentQuery()`
  now seals the filtered constraints in a subquery
  (`whereIn('items.id', $filtered->toBase()->select('items.id'))`) and applies
  `ItemAccess::scopeVisibleTo()` to the fresh outer query, so the access
  restriction is the only top-level `WHERE` the filter cannot reach.
- **The catalogue test scans `app/` and `database/`** — `permissions.catalog` is
  called from the seeder, which lives in `database/`.
- **`ModulesPage` renders a plain table in a Blade view** instead of a Filament
  table: the data is an array of modules, not an Eloquent query, and the page
  needs `wire:confirm`, a README modal and per-row toggles rather than a
  resource. It uses Filament's own Blade components inside the panel.
- **`PermissionName::ModulesManage` is a new catalogue entry** the RFC also
  introduced; the seeder now installs `modules.manage`, and it is granted to
  nobody but `admin`.
- **`Hook::filterArray()` was added** beyond the RFC's six methods, for the
  Filament call sites described above.

## Known limitations / next steps

- **Module permissions have no matrix UI.** `permissions.catalog` installs the
  names, but granting them to roles other than `admin` and cleaning orphans
  after a disable is still open.
- **The status file is the only activator.** A read-only filesystem or several
  nodes need a database activator; no migration path is described.
- **No compatibility check.** `module.json` is not validated against the app
  version or the hook catalogue, so an incompatible module is enabled anyway.
- **Assets stay shared.** A module does not ship its own Vite build, published
  assets or theme; it uses the core bundle.
- **No Filament generators inside modules.** `make:filament-resource` still
  writes into the app's panel folder; module classes are written by hand.
- **REST and delivery are out of scope.** Module resources do not join the
  Lomkit API discovery, and modules are installed as a folder plus
  `composer install` (no ZIP, no `module:install`, no updates, no signature).
- **No deprecation policy for hooks.** A hook cannot be marked deprecated, and
  `hooks:list` does not print a catalogue version.
