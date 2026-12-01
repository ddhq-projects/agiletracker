<?php

declare(strict_types=1);

use App\Enums\RoleName;
use App\Filament\Resources\ItemResource;
use App\Filament\Settings\Pages\ModulesPage;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\PanelRegistry;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Modules\Example\Filament\Resources\ExampleNoteResource;
use Modules\Example\Filament\Resources\ExampleNoteResource\Pages\ListExampleNotes;

function moduleStatuses(): array
{
    $path = (string) ($_ENV['MODULES_STATUSES_FILE'] ?? $_SERVER['MODULES_STATUSES_FILE'] ?? '');

    return json_decode((string) file_get_contents($path), true) ?: [];
}

// ─── Component discovery ────────────────────────────────────────────────────

it('discovers a module resource into the main panel', function (): void {
    actingAsRole(RoleName::Admin);

    $this->get(ExampleNoteResourceUrl())->assertOk();

    Livewire::test(ListExampleNotes::class)->assertOk();
});

it('discovers a module page into the settings panel only', function (): void {
    actingAsRole(RoleName::Admin);

    $this->get('/settings/example-module')->assertOk();

    // The page is registered in the settings panel, not in the main one.
    expect(Route::has('filament.settings.pages.example-module'))->toBeTrue()
        ->and(Route::has('filament.main.pages.example-module'))->toBeFalse();
});

it('closes the module settings page without the modules.manage permission', function (): void {
    actingAsRole(RoleName::Manager);

    $this->get('/settings/example-module')->assertForbidden();
});

it('registers a panel plugin a module declares in module.json', function (): void {
    // The panel is built while the application boots, so read it from the registry.
    $panel = app(PanelRegistry::class)->get('main');

    expect($panel->hasPlugin('example'))->toBeTrue();
});

// ─── Render hook scoping ────────────────────────────────────────────────────

it('renders a module render hook only on the page it is scoped to', function (): void {
    actingAsRole(RoleName::Admin);

    $this->get(ItemResource::getUrl('index'))
        ->assertOk()
        ->assertSee('This banner comes from the', false);

    $this->get('/')
        ->assertOk()
        ->assertDontSee('This banner comes from the', false);
});

// ─── Modules page ───────────────────────────────────────────────────────────

it('lists the discovered modules on the modules page', function (): void {
    actingAsRole(RoleName::Admin);

    $this->get('/settings/modules')
        ->assertOk()
        ->assertSee('Example')
        ->assertSee('1.0.0')
        ->assertSee('Enabled')
        ->assertSee('Modules/Example');
});

it('is closed without the modules.manage permission', function (): void {
    actingAsRole(RoleName::Manager);

    $this->get('/settings/modules')->assertForbidden();
});

it('enables and disables a module through the status file', function (): void {
    actingAsRole(RoleName::Admin);

    Livewire::test(ModulesPage::class)
        ->call('disable', 'Example')
        ->assertNotified('Example disabled');

    expect(moduleStatuses()['Example'])->toBeFalse();

    Livewire::test(ModulesPage::class)
        ->call('enable', 'Example')
        ->assertNotified('Example enabled');

    expect(moduleStatuses()['Example'])->toBeTrue();
});

it('warns about cached routes on the modules page', function (): void {
    actingAsRole(RoleName::Admin);

    $this->app->instance('routes.cached', true);

    $this->get('/settings/modules')
        ->assertOk()
        ->assertSee('php artisan optimize');
});

it('shows a broken module with its reason and keeps the panel up', function (): void {
    $path = base_path('Modules/Broken');

    try {
        File::ensureDirectoryExists($path);
        file_put_contents($path.'/module.json', '{ "name": "Broken", oops }');

        $this->useModuleStatuses(['Example' => true]);
        $this->seed(RolesAndPermissionsSeeder::class);
        actingAsRole(RoleName::Admin);

        $this->get('/settings/modules')
            ->assertOk()
            ->assertSee('Broken')
            ->assertSee('Syntax error');
    } finally {
        File::deleteDirectory($path);

        $this->useModuleStatuses(['Example' => true]);
    }
});

function ExampleNoteResourceUrl(): string
{
    return ExampleNoteResource::getUrl('index');
}
