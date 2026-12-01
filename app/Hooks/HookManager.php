<?php

declare(strict_types=1);

namespace App\Hooks;

use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\Event;
use Throwable;

/**
 * The registry behind the `Hook` facade.
 *
 * Filters transform a value, in a well-defined order; actions are plain
 * Laravel events. The manager holds nothing per request beyond the listeners
 * themselves, which providers register in boot(), so it is safe under Octane.
 */
final class HookManager
{
    /**
     * Registered filters, keyed by hook name and kept in execution order.
     *
     * @var array<string, list<array{listener: callable, priority: int, acceptedArgs: int}>>
     */
    private array $filters = [];

    public function __construct(private readonly Container $container) {}

    /**
     * Register a filter for the given hook.
     *
     * A lower priority runs earlier; listeners with the same priority run in
     * the order they were registered.
     */
    public function addFilter(string $name, callable $listener, int $priority = 10, int $acceptedArgs = 1): void
    {
        $this->filters[$name][] = [
            'listener' => $listener,
            'priority' => $priority,
            'acceptedArgs' => max(1, $acceptedArgs),
        ];

        // usort() is stable, so equal priorities keep the registration order.
        usort(
            $this->filters[$name],
            static fn (array $left, array $right): int => $left['priority'] <=> $right['priority'],
        );
    }

    /**
     * Pass the value through every filter of the given hook.
     *
     * A listener that returns null leaves the value untouched, so a forgotten
     * return never erases data. With no listeners the value comes back as is.
     */
    public function filter(string $name, mixed $value, mixed ...$args): mixed
    {
        foreach ($this->filters[$name] ?? [] as $entry) {
            // The value is always the first argument, so acceptedArgs - 1 extra
            // arguments follow it.
            $arguments = array_slice($args, 0, $entry['acceptedArgs'] - 1);

            try {
                $result = $entry['listener']($value, ...$arguments);
            } catch (Throwable $exception) {
                $this->fail($exception);

                continue;
            }

            if ($result !== null) {
                $value = $result;
            }
        }

        return $value;
    }

    /**
     * Pass an array through a filter, ignoring a listener that returns anything
     * else. Used by the Filament call sites, where a stray scalar would break
     * the schema or the table.
     *
     * @param  array<array-key, mixed>  $value
     * @return array<array-key, mixed>
     */
    public function filterArray(string $name, array $value, mixed ...$args): array
    {
        $result = $this->filter($name, $value, ...$args);

        return is_array($result) ? $result : $value;
    }

    /**
     * Whether the hook has at least one filter registered.
     */
    public function hasFilter(string $name): bool
    {
        return ($this->filters[$name] ?? []) !== [];
    }

    /**
     * Remove every registration of the given listener on the hook.
     */
    public function removeFilter(string $name, callable $listener): void
    {
        $this->filters[$name] = array_values(array_filter(
            $this->filters[$name] ?? [],
            static fn (array $entry): bool => $entry['listener'] !== $listener,
        ));

        if ($this->filters[$name] === []) {
            unset($this->filters[$name]);
        }
    }

    /**
     * Dispatch an action. An action is a Laravel event, not a second bus.
     *
     * @param  array<int, mixed>  $args
     */
    public function action(string $name, mixed ...$args): void
    {
        Event::dispatch($name, $args);
    }

    /**
     * Listen to an action. Same thing as Event::listen().
     */
    public function addAction(string $name, callable $listener): void
    {
        Event::listen($name, $listener);
    }

    /**
     * Every hook name that currently has filters, with the listener count.
     *
     * @return array<string, list<array{listener: callable, priority: int, acceptedArgs: int}>>
     */
    public function registered(): array
    {
        $registered = $this->filters;

        ksort($registered);

        return $registered;
    }

    /**
     * The filters registered on one hook, in execution order.
     *
     * @return list<array{listener: callable, priority: int, acceptedArgs: int}>
     */
    public function listeners(string $name): array
    {
        return $this->filters[$name] ?? [];
    }

    /**
     * A broken listener must not take the page down in production, but its
     * failure has to stay visible while developing and in tests.
     */
    private function fail(Throwable $exception): void
    {
        if ($this->container->environment(['local', 'testing'])) {
            throw $exception;
        }

        report($exception);
    }
}
