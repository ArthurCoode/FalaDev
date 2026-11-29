<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The hint given for a turn, so asking again (or reloading) shows the
     * same one instead of generating another.
     */
    public function up(): void
    {
        Schema::table('interview_turns', function (Blueprint $table) {
            $table->text('hint')->nullable()->after('hint_used');
        });
    }

    public function down(): void
    {
        Schema::table('interview_turns', function (Blueprint $table) {
            $table->dropColumn('hint');
        });
    }
};
