<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| The best result on each level: its stars (0 to 3) and its score. The level
| is named by its file's id (resources/levels/<id>.json), so the levels
| themselves stay in code and JSON.
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('level_results', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('level_id');
            $table->unsignedTinyInteger('best_stars')->default(0);
            $table->unsignedInteger('best_score')->default(0);
            $table->timestamps();
            $table->unique(['profile_id', 'level_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('level_results');
    }
};
