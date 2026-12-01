<?php

declare(strict_types=1);

namespace App\Filament\Settings\Pages;

use App\Enums\PermissionName;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Artisan;
use Nwidart\Modules\Contracts\RepositoryInterface;
use Nwidart\Modules\Module;
use Throwable;
use UnitEnum;

/**
 * Enables and disables modules from the settings panel.
 *
 * The package owns the status file, so the page only calls the module's own
 * enable()/disable(). Providers and routes are registered at boot, which means
 * the change applies on the next request — the page says so instead of
 * pretending otherwise.
 */
class ModulesPage extends Page
{
    protected string $view = 'filament.settings.modules';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static UnitEnum|string|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Modules';

    protected static ?int $navigationSort = 101;

    protected static ?string $slug = 'modules';

    protected static ?string $title = 'Modules';

    public ?string $readmeTitle = null;

    public ?string $readmeBody = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can(PermissionName::ModulesManage->value) === true;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return parent::shouldRegisterNavigation() && static::canAccess();
    }

    /**
     * Every discovered module with the facts the page shows.
     *
     * @return list<array{name: string, version: string, description: string, status: string, priority: int, path: string, hasReadme: bool}>
     */
    public function getModules(): array
    {
        $modules = [];

        foreach ($this->repository()->all() as $module) {
            $description = $module->getDescription();
            $version = $module->get('version');

            $modules[] = [
                'name' => $module->getName(),
                'version' => is_string($version) && $version !== '' ? $version : '—',
                'description' => $description !== '' ? $description : '—',
                'status' => $module->isEnabled() ? 'Enabled' : 'Disabled',
                'priority' => (int) ($module->get('priority') ?? 0),
                'path' => str_replace(base_path().DIRECTORY_SEPARATOR, '', $module->getPath()),
                'hasReadme' => is_file($module->getPath().'/README.md'),
            ];
        }

        usort($modules, static fn (array $left, array $right): int => $left['name'] <=> $right['name']);

        return $modules;
    }

    /**
     * Modules the package skipped because their module.json or a provider is
     * broken, with the reason. Their toggle is disabled.
     *
     * @return array<string, string>
     */
    public function getBrokenModules(): array
    {
        return $this->repository()->getBrokenModules();
    }

    public function enable(string $name): void
    {
        $this->toggle($name, enabled: true);
    }

    public function disable(string $name): void
    {
        $this->toggle($name, enabled: false);
    }

    public function openReadme(string $name): void
    {
        $module = $this->repository()->find($name);
        $path = $module?->getPath().'/README.md';

        $this->readmeTitle = $module?->getName() ?? $name;
        $this->readmeBody = is_string($path) && is_file($path)
            ? (string) file_get_contents($path)
            : 'This module ships no README.';

        $this->dispatch('open-modal', id: 'module-readme');
    }

    private function toggle(string $name, bool $enabled): void
    {
        $module = $this->repository()->find($name);

        if (! $module instanceof Module) {
            Notification::make()->danger()->title('Module not found')->send();

            return;
        }

        try {
            $enabled ? $module->enable() : $module->disable();
        } catch (Throwable $exception) {
            report($exception);

            // A read-only status file must not become a 500.
            Notification::make()
                ->danger()
                ->title('Could not change the module status')
                ->body($exception->getMessage())
                ->send();

            return;
        }

        Artisan::call('filament:clear-cached-components');

        Notification::make()
            ->success()
            ->title($enabled ? "{$module->getName()} enabled" : "{$module->getName()} disabled")
            ->body('The module boots on the next request.')
            ->send();
    }

    private function repository(): RepositoryInterface
    {
        return app(RepositoryInterface::class);
    }
}
