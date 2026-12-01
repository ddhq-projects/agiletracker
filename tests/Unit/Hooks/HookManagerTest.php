<?php

declare(strict_types=1);

use App\Hooks\Hook;
use App\Hooks\HookManager;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

uses(TestCase::class);

it('runs filters by ascending priority and keeps registration order on ties', function (): void {
    $calls = [];

    Hook::addFilter('test.order', function (string $value) use (&$calls): string {
        $calls[] = 'late';

        return $value.'late';
    }, priority: 20);

    Hook::addFilter('test.order', function (string $value) use (&$calls): string {
        $calls[] = 'first';

        return $value.'-first';
    }, priority: 5);

    Hook::addFilter('test.order', function (string $value) use (&$calls): string {
        $calls[] = 'second';

        return $value.'-second';
    }, priority: 5);

    $result = Hook::filter('test.order', 'start');

    expect($calls)->toBe(['first', 'second', 'late'])
        ->and($result)->toBe('start-first-secondlate');
});

it('passes exactly the declared number of arguments', function (): void {
    $received = null;

    Hook::addFilter('test.args', function (string $value, string $extra = 'missing', string $never = 'missing') use (&$received): string {
        $received = [$value, $extra, $never];

        return $value;
    }, acceptedArgs: 2);

    Hook::filter('test.args', 'value', 'extra', 'third');

    expect($received)->toBe(['value', 'extra', 'missing']);
});

it('keeps the value when a listener returns null', function (): void {
    Hook::addFilter('test.null', fn (string $value): ?string => null);
    Hook::addFilter('test.null', fn (string $value): string => $value.'!');

    expect(Hook::filter('test.null', 'value'))->toBe('value!');
});

it('returns the input untouched when nothing listens', function (): void {
    expect(Hook::filter('test.empty', 'value'))->toBe('value')
        ->and(Hook::hasFilter('test.empty'))->toBeFalse();
});

it('tracks and removes listeners', function (): void {
    $listener = fn (string $value): string => $value.'!';

    Hook::addFilter('test.remove', $listener);

    expect(Hook::hasFilter('test.remove'))->toBeTrue()
        ->and(Hook::filter('test.remove', 'value'))->toBe('value!');

    Hook::removeFilter('test.remove', $listener);

    expect(Hook::hasFilter('test.remove'))->toBeFalse()
        ->and(Hook::filter('test.remove', 'value'))->toBe('value');
});

it('rethrows a listener failure in testing and keeps the last good value', function (): void {
    Hook::addFilter('test.throws', function (): never {
        throw new RuntimeException('boom');
    });

    expect(fn (): mixed => Hook::filter('test.throws', 'value'))->toThrow(RuntimeException::class, 'boom');
});

it('logs a listener failure in production and continues the chain', function (): void {
    Log::spy();
    $this->app['env'] = 'production';

    Hook::addFilter('test.production', function (): never {
        throw new RuntimeException('boom');
    });
    Hook::addFilter('test.production', fn (string $value): string => $value.'-survived');

    expect(Hook::filter('test.production', 'value'))->toBe('value-survived');

    Log::shouldHaveReceived('error');
});

it('dispatches actions as Laravel events', function (): void {
    Event::fake();

    Hook::action('test.action', 'payload');

    Event::assertDispatched('test.action');
});

it('registers an action listener through the facade', function (): void {
    $received = null;

    Hook::addAction('test.action.listen', function (string $value) use (&$received): void {
        $received = $value;
    });

    Hook::action('test.action.listen', 'payload');

    expect($received)->toBe('payload');
});

it('compiles the action and filter directives', function (): void {
    $calls = 0;

    Hook::addFilter('test.blade', fn (string $value): string => strtoupper($value).'<b>');
    Hook::addAction('test.blade.action', function () use (&$calls): void {
        $calls++;
    });

    $rendered = Blade::render(
        "@action('test.blade.action')@filter('test.blade', \$value)",
        ['value' => 'abc'],
    );

    expect($rendered)->toBe('ABC&lt;b&gt;')
        ->and($calls)->toBe(1);
});

it('resolves the manager as a singleton', function (): void {
    expect(app(HookManager::class))->toBe(app(HookManager::class));
});
