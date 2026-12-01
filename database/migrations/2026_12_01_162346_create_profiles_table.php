<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| The player's profile: one row, kept on the phone. Coins, XP, the skins
| owned and the one worn, the switches in Settings, the chosen mode and the
| stars won on each level.
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('coins')->default(0);
            $table->unsignedInteger('xp')->default(0);
            $table->json('owned_skins');
            $table->string('equipped_skin');
            $table->boolean('sound')->default(true);
            $table->boolean('music')->default(true);
            $table->boolean('haptics')->default(true);
            $table->string('quality')->default('auto');
            $table->string('mode')->default('timed');
            $table->json('level_stars');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
