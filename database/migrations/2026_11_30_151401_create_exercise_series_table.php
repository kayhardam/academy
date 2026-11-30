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
        // Which exercises a series has, and in what order. The name is Laravel's
        // own for the two models (alphabetical), so the relations need no table name.
        Schema::create('exercise_series', function (Blueprint $table) {
            // A series that is deleted takes its links with it.
            $table->foreignId('series_id')->constrained()->cascadeOnDelete();
            // An exercise is archived, never deleted: deleting one that is
            // still in a series is a mistake, and the database refuses it.
            $table->foreignId('exercise_id')->constrained()->restrictOnDelete();
            // 1 for the first exercise of the series.
            $table->integer('position');

            // One exercise per place in a series...
            $table->primary(['series_id', 'position']);
            // ...and each exercise once per series. Exercise first, so this
            // index also finds the series of an exercise.
            $table->unique(['exercise_id', 'series_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exercise_series');
    }
};
