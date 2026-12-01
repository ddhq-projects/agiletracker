<?php

declare(strict_types=1);

namespace Modules\Example\Filament\Settings\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * A settings-panel page a module contributes. The core discovers the
 * `Filament/Settings` folder into the settings panel only.
 */
class ExampleModuleSettings extends Page
{
    protected string $view = 'example::filament.settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static UnitEnum|string|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Example module';

    protected static ?int $navigationSort = 110;

    protected static ?string $slug = 'example-module';

    protected static ?string $title = 'Example module';
}
