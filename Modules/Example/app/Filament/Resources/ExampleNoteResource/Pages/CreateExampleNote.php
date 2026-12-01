<?php

declare(strict_types=1);

namespace Modules\Example\Filament\Resources\ExampleNoteResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Example\Filament\Resources\ExampleNoteResource;

class CreateExampleNote extends CreateRecord
{
    protected static string $resource = ExampleNoteResource::class;
}
