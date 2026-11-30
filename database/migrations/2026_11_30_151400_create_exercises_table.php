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
        // A drill or tactic from the coachboard submodule, as library.json has it.
        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            $table->string('lang');
            $table->string('slug');
            $table->string('type');
            $table->string('title');
            $table->string('category');
            // The age groups, youngest first: ["u12", "u14"].
            $table->jsonb('ages');
            $table->string('level');
            $table->text('summary');
            // The lists of the item (goal, organization, coaching points…).
            $table->jsonb('details');
            $table->jsonb('board');
            // As the export wrote it with encode(): never built here.
            $table->text('link');
            // The path of the item's page on handballcoachboard.com, after the language.
            $table->string('canonical_path');
            // Set when the item is gone from library.json. The row stays, so
            // what refers to it (saved trainings, in step 5) stays whole.
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->unique(['lang', 'slug']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exercises');
    }
};
