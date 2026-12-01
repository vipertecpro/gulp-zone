<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| The player's profile: one row, kept on the phone. Coins, XP, the skin worn
| and the mode last picked, the switches in Settings, and a version that goes
| up with every save (what online sync compares, see docs/ONLINE.md). The
| stars won and the skins unlocked have tables of their own.
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('coins')->default(0);
            $table->unsignedInteger('xp')->default(0);
            $table->string('equipped_skin');
            $table->string('mode')->default('timed');
            // Settings.
            $table->boolean('sound')->default(true);
            $table->boolean('music')->default(true);
            $table->boolean('haptics')->default(true);
            $table->string('quality')->default('auto');
            $table->unsignedInteger('version')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
