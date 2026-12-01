<?php

declare(strict_types=1);

namespace App\Hooks;

use Illuminate\Support\Facades\Facade;

/**
 * The public API modules use to extend the core.
 *
 * Filters transform a value in priority order; actions are Laravel events.
 *
 * @method static void addFilter(string $name, callable $listener, int $priority = 10, int $acceptedArgs = 1)
 * @method static mixed filter(string $name, mixed $value, mixed ...$args)
 * @method static array<array-key, mixed> filterArray(string $name, array $value, mixed ...$args)
 * @method static bool hasFilter(string $name)
 * @method static void removeFilter(string $name, callable $listener)
 * @method static void action(string $name, mixed ...$args)
 * @method static void addAction(string $name, callable $listener)
 * @method static array<string, list<array{listener: callable, priority: int, acceptedArgs: int}>> registered()
 * @method static list<array{listener: callable, priority: int, acceptedArgs: int}> listeners(string $name)
 *
 * @see HookManager
 */
final class Hook extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return HookManager::class;
    }
}
