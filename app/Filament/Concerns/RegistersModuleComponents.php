<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use Filament\Panel;
use Nwidart\Modules\Contracts\RepositoryInterface;
use Nwidart\Modules\Module;
use RuntimeException;
use Throwable;

/**
 * Registers the Filament components and panel plugins an enabled module ships.
 *
 * The core stays the only UI kernel: a module brings ordinary resources,
 * pages and widgets, discovered into the existing panels, never its own
 * layout, theme or asset pipeline.
 */
trait RegistersModuleComponents
{
    /**
     * Discover the module components under `Filament/<directory>` and register
     * the plugins the module declares in `module.json`.
     *
     * A broken module must not take a panel down, so every module is handled
     * on its own and a failure is logged and skipped.
     *
     * @param  string  $directory  '' for the main panel, 'Settings' for the settings panel.
     */
    protected function registerModuleComponents(Panel $panel, string $directory = ''): void
    {
        foreach ($this->enabledModules() as $module) {
            try {
                $this->discoverModuleComponents($panel, $module, $directory);
            } catch (Throwable $exception) {
                report($exception);
            }

            $this->registerModulePlugins($panel, $module);
        }
    }

    /**
     * @return list<Module>
     */
    private function enabledModules(): array
    {
        if (! $this->app->bound(RepositoryInterface::class)) {
            return [];
        }

        return array_values($this->app->make(RepositoryInterface::class)->allEnabled());
    }

    private function discoverModuleComponents(Panel $panel, Module $module, string $directory): void
    {
        $relative = $directory === '' ? 'Filament' : 'Filament/'.$directory;
        $base = $module->getAppPath().'/'.$relative;
        $namespace = 'Modules\\'.$module->getName().'\\Filament'.($directory === '' ? '' : '\\'.str_replace('/', '\\', $directory));

        // A module does not need a UI to exist, so a missing folder is expected.
        if (is_dir($base.'/Resources')) {
            $panel->discoverResources(in: $base.'/Resources', for: $namespace.'\\Resources');
        }

        if (is_dir($base.'/Pages')) {
            $panel->discoverPages(in: $base.'/Pages', for: $namespace.'\\Pages');
        }

        if (is_dir($base.'/Widgets')) {
            $panel->discoverWidgets(in: $base.'/Widgets', for: $namespace.'\\Widgets');
        }
    }

    /**
     * `module.json` may name panel plugins: `{"filament": {"plugins": ["..."]}}`.
     * The package does not split the dotted key, so read it as one value.
     */
    private function registerModulePlugins(Panel $panel, Module $module): void
    {
        $filament = $module->get('filament');

        if (! is_array($filament) || ! is_array($filament['plugins'] ?? null)) {
            return;
        }

        foreach ($filament['plugins'] as $plugin) {
            if (! is_string($plugin) || ! class_exists($plugin)) {
                report(new RuntimeException(
                    "Module [{$module->getName()}] declares a Filament plugin that does not exist: ".var_export($plugin, true),
                ));

                continue;
            }

            try {
                $panel->plugin(app($plugin));
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
