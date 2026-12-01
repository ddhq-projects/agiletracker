<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The reference module owns its own tables; a disabled module never loads
     * this file, so the table only appears once it is enabled and migrated.
     */
    public function up(): void
    {
        Schema::create('example_notes', function (Blueprint $table): void {
            $table->id();
            $table->string('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('example_notes');
    }
};
