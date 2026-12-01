<?php

declare(strict_types=1);

namespace Modules\Example\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class ExampleController extends Controller
{
    /**
     * The single page the reference module exposes.
     */
    public function __invoke(): View
    {
        return view('example::index');
    }
}
