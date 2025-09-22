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
        Schema::table('scheduling_sheets', function (Blueprint $table) {
            $table->string('ministerial_sub_status')->nullable()->after('processing_status');
            $table->json('request_approvals')->nullable()->after('ministerial_sub_status'); // Store individual request approval states
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('scheduling_sheets', function (Blueprint $table) {
            $table->dropColumn(['ministerial_sub_status', 'request_approvals']);
        });
    }
};
