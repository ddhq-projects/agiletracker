<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

it('keeps the reference module disabled in the committed status file', function (): void {
    $statuses = json_decode((string) file_get_contents(base_path('modules_statuses.json')), true);

    expect($statuses)->toBeArray()
        ->and($statuses)->not->toHaveKey('Example');
});

it('reports the reference module as disabled without an entry in the status file', function (): void {
    $this->useModuleStatuses([]);

    Artisan::call('module:list');

    expect(Artisan::output())
        ->toContain('[Disabled] Example');
});

it('serves the module page only while the module is enabled', function (): void {
    $this->useModuleStatuses([]);
    $this->get('/examples')->assertNotFound();

    $this->useModuleStatuses(['Example' => true]);
    $this->actingAs(User::factory()->create())
        ->get('/examples')
        ->assertOk()
        ->assertSee('Example');
});

it('skips a module with a broken module.json and reports it as broken', function (): void {
    $path = base_path('Modules/Broken');

    try {
        File::ensureDirectoryExists($path);
        file_put_contents($path.'/module.json', '{ "name": "Broken", oops }');

        $this->refreshApplication();

        Artisan::call('module:list');

        expect(Artisan::output())
            ->toContain('[Broken] Broken')
            ->toContain('Syntax error');

        expect($this->get('/')->status())->toBeLessThan(500);
    } finally {
        File::deleteDirectory($path);

        $this->refreshApplication();
    }
});

it('migrates and rolls back a module migration', function (): void {
    DB::table('migrations')->where('migration', 'like', '%_create_example_notes_table')->delete();
    Schema::dropIfExists('example_notes');

    Artisan::call('module:migrate', ['module' => ['Example']]);

    expect(Schema::hasTable('example_notes'))->toBeTrue();

    Artisan::call('module:migrate-rollback', ['module' => ['Example']]);

    expect(Schema::hasTable('example_notes'))->toBeFalse();
});
