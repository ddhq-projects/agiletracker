<?php

declare(strict_types=1);

namespace App\Hooks;

/**
 * The catalogue of extension points the core declares.
 *
 * These names are public API: a module registers a filter on one of them and
 * the core calls it. Renaming a constant or its value is a breaking change,
 * and `hooks:list` plus the architecture test keep this list honest — every
 * constant here is called from `app/` at least once.
 *
 * Naming: `{domain}.{object}.{point}` in lower case. A module's own points must
 * start with the module name, for example `time-tracking.entry.saved`.
 */
final class HookPoints
{
    /**
     * Narrow the item table query.
     *
     * filter(Builder $query, ?User $user): Builder
     * Called from: App\Filament\Resources\Items\ItemResource::getEloquentQuery()
     * Contract: may narrow the result; changing the columns is not supported.
     * The access restriction (ItemAccess::scopeVisibleTo()) is applied after,
     * so no filter can reveal an item the user may not see.
     */
    public const string ITEMS_TABLE_QUERY = 'items.table.query';

    /**
     * Add, remove or reorder the item table columns.
     *
     * filter(array $columns): array
     * Called from: App\Filament\Resources\Items\ItemResource::table()
     */
    public const string ITEMS_TABLE_COLUMNS = 'items.table.columns';

    /**
     * Add table filters to the item list.
     *
     * filter(array $filters): array
     * Called from: App\Filament\Resources\Items\ItemResource::table()
     */
    public const string ITEMS_TABLE_FILTERS = 'items.table.filters';

    /**
     * Add fields to the item form.
     *
     * filter(array $components): array
     * Called from: App\Filament\Resources\Items\ItemResource::form()
     * Contract: the module owns persistence of its own fields (a mutator or
     * the item's `meta` column); the core only renders them.
     */
    public const string ITEMS_FORM_SCHEMA = 'items.form.schema';

    /**
     * Add sections to the item infolist (the read-only item card).
     *
     * filter(array $components): array
     * Called from: App\Filament\Resources\Items\ItemResource::infolist()
     */
    public const string ITEMS_INFOLIST_SCHEMA = 'items.infolist.schema';

    /**
     * Extend the attributes the global search looks at.
     *
     * filter(array $attributes): array
     * Called from: App\Filament\Resources\Items\ItemResource::getGloballySearchableAttributes()
     */
    public const string ITEMS_GLOBAL_SEARCH_ATTRIBUTES = 'items.global_search.attributes';

    /**
     * Add widgets to the dashboard.
     *
     * filter(array $widgets): array
     * Called from: App\Filament\Pages\Dashboard::getWidgets()
     */
    public const string DASHBOARD_WIDGETS = 'dashboard.widgets';

    /**
     * Add permission names to the catalogue the seeder installs.
     *
     * filter(list<string> $permissions): list<string>
     * Called from: Database\Seeders\RolesAndPermissionsSeeder::run()
     * Contract: the module also owns granting its permissions to roles.
     */
    public const string PERMISSIONS_CATALOG = 'permissions.catalog';

    /**
     * Every declared hook name, in catalogue order.
     *
     * @return list<string>
     */
    public static function names(): array
    {
        return array_values((new \ReflectionClass(self::class))->getConstants());
    }
}
