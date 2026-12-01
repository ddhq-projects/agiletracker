<?php

declare(strict_types=1);

namespace Modules\Example\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;

/**
 * A panel plugin a module declares in `module.json` when it needs to change
 * the panel itself (navigation, middleware, colours) rather than add a page.
 */
class ExamplePlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'example';
    }

    public function register(Panel $panel): void
    {
        //
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
