<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| The hole skins the player owns, each once, with when it was unlocked. The
| skins themselves (config/gulp.php `skins`) stay in code.
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skin_unlocks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('skin_id');
            $table->timestamp('unlocked_at');
            $table->unique(['profile_id', 'skin_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skin_unlocks');
    }
};
