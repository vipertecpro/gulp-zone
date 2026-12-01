<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| A best result is kept per mode as well as per level: Timed and Solo play the
| same city for different scores, and Levels keeps its stars apart from both.
| Rows made before this are Levels results.
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('level_results', function (Blueprint $table): void {
            $table->string('mode')->default('levels')->after('profile_id');
            $table->dropUnique(['profile_id', 'level_id']);
            $table->unique(['profile_id', 'mode', 'level_id']);
        });
    }

    public function down(): void
    {
        Schema::table('level_results', function (Blueprint $table): void {
            $table->dropUnique(['profile_id', 'mode', 'level_id']);
            $table->unique(['profile_id', 'level_id']);
            $table->dropColumn('mode');
        });
    }
};
