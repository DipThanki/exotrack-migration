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
        Schema::table('request_tracks', function (Blueprint $table) {
            // Only add action_at since comment already exists
            if (!Schema::hasColumn('request_tracks', 'action_at')) {
                $table->timestamp('action_at')->nullable()->after('comment');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('request_tracks', function (Blueprint $table) {
            $table->dropColumn(['action_at']);
        });
    }
};
