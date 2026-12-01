<?php

declare(strict_types=1);

namespace Modules\Example\Providers;

use App\Filament\Resources\ItemResource\Pages\ListItems;
use App\Hooks\Hook;
use App\Hooks\HookPoints;
use Filament\Support\Facades\FilamentView;
use Filament\Tables\Columns\TextColumn;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Nwidart\Modules\Support\ModuleServiceProvider;

class ExampleServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Example';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'example';

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    /**
     * The reference module's two extension mechanisms: a filter that changes
     * what the core asks for, and a render hook that adds markup to a page.
     */
    public function boot(): void
    {
        parent::boot();

        Hook::addFilter(HookPoints::ITEMS_TABLE_COLUMNS, static fn (array $columns): array => [
            ...$columns,
            TextColumn::make('created_at')
                ->label('Added by Example')
                ->date()
                ->toggleable(isToggledHiddenByDefault: true),
        ]);

        FilamentView::registerRenderHook(
            PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER,
            static fn (): View => view('example::banner'),
            scopes: [ListItems::class],
        );
    }
}
