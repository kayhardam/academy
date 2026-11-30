<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // A series from content/series/<lang>/<slug>.md, as library.json has it.
        Schema::create('series', function (Blueprint $table) {
            $table->id();
            $table->string('lang');
            $table->string('slug');
            $table->string('title');
            $table->text('summary');
            // The age groups, youngest first: ["u12", "u14"].
            $table->jsonb('ages');
            // The order on the site, lowest first. Unique in library.json, not
            // here: two series may swap places in one import.
            $table->integer('position');
            $table->timestamps();

            $table->unique(['lang', 'slug']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('series');
    }
};
