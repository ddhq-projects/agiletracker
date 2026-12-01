<?php

declare(strict_types=1);

namespace Tests\Support;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class HookTestWidget extends StatsOverviewWidget
{
    /**
     * A widget a module could contribute; it renders one stat with a fixed
     * label so a test can look for it on the dashboard.
     *
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        return [
            Stat::make('Hook widget', '42'),
        ];
    }
}
