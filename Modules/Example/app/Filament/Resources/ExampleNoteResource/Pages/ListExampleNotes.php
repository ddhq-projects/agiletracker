<?php

declare(strict_types=1);

namespace Modules\Example\Filament\Resources\ExampleNoteResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Example\Filament\Resources\ExampleNoteResource;

class ListExampleNotes extends ListRecords
{
    protected static string $resource = ExampleNoteResource::class;
}
