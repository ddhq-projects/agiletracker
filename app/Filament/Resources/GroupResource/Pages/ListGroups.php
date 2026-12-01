<?php

declare(strict_types=1);

namespace App\Filament\Resources\GroupResource\Pages;

use App\Filament\Resources\GroupResource;
use App\Filament\Settings\Resources\GroupResource\Pages\ListGroups as SettingsListGroups;

class ListGroups extends SettingsListGroups
{
    protected static string $resource = GroupResource::class;
}
