<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Example\Http\Controllers\ExampleController;

Route::middleware(['web', 'auth'])->group(function (): void {
    Route::get('examples', ExampleController::class)->name('example.page');
});
