<?php

declare(strict_types=1);

namespace App\Providers;

use App\Hooks\HookBladeDirectives;
use App\Hooks\HookManager;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\Compilers\BladeCompiler;

class HookServiceProvider extends ServiceProvider
{
    /**
     * The registry is a singleton: providers add their listeners to it in
     * boot(), the core reads them whenever it calls a hook.
     */
    public function register(): void
    {
        $this->app->singleton(HookManager::class);
    }

    public function boot(): void
    {
        $this->callAfterResolving('blade.compiler', function (BladeCompiler $blade): void {
            $this->app->make(HookBladeDirectives::class)->register($blade);
        });
    }
}
