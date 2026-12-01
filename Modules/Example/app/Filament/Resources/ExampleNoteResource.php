<?php

declare(strict_types=1);

namespace Modules\Example\Filament\Resources;

use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Example\Filament\Resources\ExampleNoteResource\Pages\CreateExampleNote;
use Modules\Example\Filament\Resources\ExampleNoteResource\Pages\ListExampleNotes;
use Modules\Example\Models\ExampleNote;
use UnitEnum;

/**
 * A resource a module contributes to the main panel. It is an ordinary
 * Filament resource: the core discovers it and the theme is the core's.
 */
class ExampleNoteResource extends Resource
{
    protected static ?string $model = ExampleNote::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static UnitEnum|string|null $navigationGroup = 'Modules';

    protected static ?string $navigationLabel = 'Example notes';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('body')
                ->label('Note')
                ->required()
                ->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('body')
                ->label('Note')
                ->searchable(),

            TextColumn::make('created_at')
                ->label('Created')
                ->dateTime(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExampleNotes::route('/'),
            'create' => CreateExampleNote::route('/create'),
        ];
    }
}
