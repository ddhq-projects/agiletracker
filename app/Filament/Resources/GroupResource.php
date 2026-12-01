<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\GroupResource\Pages\CreateGroup;
use App\Filament\Resources\GroupResource\Pages\EditGroup;
use App\Filament\Resources\GroupResource\Pages\ListGroups;
use App\Filament\Settings\Resources\GroupResource as SettingsGroupResource;
use BackedEnum;
use UnitEnum;

/**
 * The group directory of the main panel. The form, the table and the
 * composition sync are inherited from the settings resource, so there is one
 * implementation of group management; this class only moves it into the
 * everyday navigation, next to the other collections. Every role reads the
 * list, while the create, edit and delete actions stay behind the shared
 * `GroupPolicy` (`groups.manage`).
 */
class GroupResource extends SettingsGroupResource
{
    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-user-group';

    protected static UnitEnum|string|null $navigationGroup = 'Collections';

    protected static ?int $navigationSort = 5;

    public static function getPages(): array
    {
        return [
            'index' => ListGroups::route('/'),
            'create' => CreateGroup::route('/create'),
            'edit' => EditGroup::route('/{record}/edit'),
        ];
    }
}
