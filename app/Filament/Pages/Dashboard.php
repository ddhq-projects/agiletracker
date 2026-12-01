<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\ItemResource;
use App\Filament\Widgets\FavoritesWidget;
use App\Filament\Widgets\InboxWidget;
use App\Filament\Widgets\SentWidget;
use App\Hooks\Hook;
use App\Hooks\HookPoints;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-home';

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?int $navigationSort = -2;

    public function getWidgets(): array
    {
        return Hook::filterArray(HookPoints::DASHBOARD_WIDGETS, [
            FavoritesWidget::class,
            InboxWidget::class,
            SentWidget::class,
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('newItem')
                ->label('New Item')
                ->icon('heroicon-o-plus')
                ->url(ItemResource::getUrl('create')),
        ];
    }
}
