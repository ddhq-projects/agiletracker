<?php

declare(strict_types=1);

namespace App\Filament\Resources\GroupResource\Pages;

use App\Filament\Resources\GroupResource;
use App\Filament\Settings\Resources\GroupResource\Pages\CreateGroup as SettingsCreateGroup;

class CreateGroup extends SettingsCreateGroup
{
    protected static string $resource = GroupResource::class;
}
