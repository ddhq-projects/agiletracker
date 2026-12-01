<?php

declare(strict_types=1);

use App\Enums\ItemVisibility;
use App\Enums\RoleName;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\ItemResource;
use App\Filament\Resources\ItemResource\Pages\CreateItem;
use App\Filament\Resources\ItemResource\Pages\ListItems;
use App\Hooks\Hook;
use App\Hooks\HookPoints;
use App\Models\Item;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Livewire\GlobalSearch;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\Support\HookTestWidget;

// ─── items.table.query ───────────────────────────────────────────────────────

it('lets a query filter narrow the item table', function (): void {
    actingAsUser();

    $mine = Item::factory()->create(['title' => 'Visible item']);

    Hook::addFilter(HookPoints::ITEMS_TABLE_QUERY, fn (Builder $query): Builder => $query->where('title', 'like', 'Visible%'));

    Livewire::test(ListItems::class)
        ->assertCanSeeTableRecords([$mine]);
});

it('never lets a query filter reveal a restricted item', function (): void {
    $other = actingAsUser();
    $owner = User::factory()->create();

    $hidden = Item::factory()->restricted()->create([
        'reporter_id' => $owner->getKey(),
        'title' => 'Hidden item',
    ]);
    $visible = Item::factory()->create(['title' => 'Public item']);

    Hook::addFilter(
        HookPoints::ITEMS_TABLE_QUERY,
        fn (Builder $query): Builder => $query->whereRaw('1 = 1')->orWhere('items.id', $hidden->getKey()),
    );

    Livewire::test(ListItems::class)
        ->assertCanSeeTableRecords([$visible])
        ->assertCanNotSeeTableRecords([$hidden]);

    expect($other->can('view', $hidden))->toBeFalse();
});

// ─── items.table.columns / items.table.filters ──────────────────────────────

it('adds a table column through the columns filter', function (): void {
    actingAsUser();

    Hook::addFilter(HookPoints::ITEMS_TABLE_COLUMNS, fn (array $columns): array => [
        ...$columns,
        TextColumn::make('hook_column')->label('Hook column'),
    ]);

    Livewire::test(ListItems::class)
        ->assertTableColumnExists('hook_column');
});

it('adds a table filter through the filters filter', function (): void {
    actingAsUser();

    Hook::addFilter(HookPoints::ITEMS_TABLE_FILTERS, fn (array $filters): array => [
        ...$filters,
        Filter::make('hook_filter')->label('Hook filter'),
    ]);

    Livewire::test(ListItems::class)
        ->assertTableFilterExists('hook_filter');
});

// ─── items.form.schema / items.infolist.schema ──────────────────────────────

it('adds a form field through the form schema filter', function (): void {
    actingAsRole(RoleName::Admin);

    Hook::addFilter(HookPoints::ITEMS_FORM_SCHEMA, fn (array $components): array => [
        ...$components,
        TextInput::make('hook_field')->label('Hook field'),
    ]);

    Livewire::test(CreateItem::class)
        ->assertFormFieldExists('hook_field');
});

it('adds a section to the item card through the infolist filter', function (): void {
    $user = actingAsRole(RoleName::Admin);

    $item = Item::factory()->create([
        'reporter_id' => $user->getKey(),
        'visibility' => ItemVisibility::Public,
    ]);

    Hook::addFilter(HookPoints::ITEMS_INFOLIST_SCHEMA, fn (array $components): array => [
        ...$components,
        Section::make('Hook section')
            ->schema([TextEntry::make('title')]),
    ]);

    $this->get(ItemResource::getUrl('view', ['record' => $item]))
        ->assertOk()
        ->assertSee('Hook section');
});

// ─── items.global_search.attributes ─────────────────────────────────────────

it('finds an item through an attribute added to the global search', function (): void {
    actingAsUser();

    $item = Item::factory()->create([
        'title' => 'Ordinary title',
        'meta' => ['hook_search' => 'needleword'],
    ]);

    expect(ItemResource::getGloballySearchableAttributes())->toBe(['title', 'description']);

    Hook::addFilter(HookPoints::ITEMS_GLOBAL_SEARCH_ATTRIBUTES, fn (array $attributes): array => [
        ...$attributes,
        'meta',
    ]);

    Livewire::test(GlobalSearch::class)
        ->set('search', 'needleword')
        ->assertSee($item->title);
});

// ─── dashboard.widgets ──────────────────────────────────────────────────────

it('adds a widget to the dashboard', function (): void {
    actingAsUser();

    Hook::addFilter(HookPoints::DASHBOARD_WIDGETS, fn (array $widgets): array => [
        ...$widgets,
        HookTestWidget::class,
    ]);

    expect(app(Dashboard::class)->getWidgets())->toContain(HookTestWidget::class);

    $this->get('/')->assertOk();

    Livewire::test(HookTestWidget::class)->assertSee('Hook widget');
});

// ─── permissions.catalog ────────────────────────────────────────────────────

it('installs a permission added to the catalogue by the seeder', function (): void {
    Hook::addFilter(HookPoints::PERMISSIONS_CATALOG, fn (array $permissions): array => [
        ...$permissions,
        'hook.demo',
    ]);

    $this->seed(RolesAndPermissionsSeeder::class);

    expect(Permission::query()->where('name', 'hook.demo')->exists())->toBeTrue();
});
