<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\MainPanelProvider;
use App\Providers\Filament\SettingsPanelProvider;
use App\Providers\HookServiceProvider;

return [
    AppServiceProvider::class,
    HookServiceProvider::class,
    MainPanelProvider::class,
    SettingsPanelProvider::class,
];
