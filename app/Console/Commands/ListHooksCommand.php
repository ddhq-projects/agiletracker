<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Hooks\HookManager;
use App\Hooks\HookPoints;
use Illuminate\Console\Command;
use ReflectionClass;

class ListHooksCommand extends Command
{
    protected $signature = 'hooks:list';

    protected $description = 'List the core hook catalog with the listeners registered on each.';

    public function handle(HookManager $hooks): int
    {
        $declared = HookPoints::names();

        $this->table(
            ['Constant', 'Hook', 'Listeners', 'Priorities'],
            array_map(static function (string $constant, string $name) use ($hooks): array {
                $listeners = $hooks->listeners($name);

                return [
                    'HookPoints::'.$constant,
                    $name,
                    (string) count($listeners),
                    implode(', ', array_map(static fn (array $listener): int => $listener['priority'], $listeners)),
                ];
            }, array_keys((new ReflectionClass(HookPoints::class))->getConstants()), $declared),
        );

        $custom = array_diff(array_keys($hooks->registered()), $declared);

        if ($custom !== []) {
            $this->newLine();
            $this->table(
                ['Hook (module)', 'Listeners', 'Priorities'],
                array_map(static function (string $name) use ($hooks): array {
                    $listeners = $hooks->listeners($name);

                    return [
                        $name,
                        (string) count($listeners),
                        implode(', ', array_map(static fn (array $listener): int => $listener['priority'], $listeners)),
                    ];
                }, $custom),
            );
        }

        return self::SUCCESS;
    }
}
