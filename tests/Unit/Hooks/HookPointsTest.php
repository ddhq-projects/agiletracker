<?php

declare(strict_types=1);

use App\Hooks\HookPoints;
use Illuminate\Support\Facades\File;
use ReflectionClass;
use Tests\TestCase;

uses(TestCase::class);

it('calls every declared hook point from the application at least once', function (): void {
    $sources = collect([app_path(), database_path()])
        ->flatMap(static fn (string $path): array => File::allFiles($path))
        ->reject(static fn (SplFileInfo $file): bool => $file->getFilename() === 'HookPoints.php')
        ->map(static fn (SplFileInfo $file): string => (string) $file->getContents())
        ->implode("\n");

    $missing = array_filter(
        array_keys((new ReflectionClass(HookPoints::class))->getConstants()),
        static fn (string $constant): bool => ! str_contains($sources, 'HookPoints::'.$constant),
    );

    expect($missing)->toBe([]);
});

it('names every hook point in the documented shape', function (): void {
    foreach (HookPoints::names() as $name) {
        expect($name)->toMatch('/^[a-z0-9]+(\.[a-z0-9_]+){1,}$/');
    }
});
