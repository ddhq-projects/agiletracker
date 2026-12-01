<?php

declare(strict_types=1);

namespace Modules\Example\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The reference module's own model. It lives next to the module's migration
 * and never enters the core's `app/` tree.
 */
class ExampleNote extends Model
{
    protected $table = 'example_notes';

    protected $fillable = ['body'];
}
