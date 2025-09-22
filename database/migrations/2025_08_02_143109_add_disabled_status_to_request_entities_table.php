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
        // Drop the existing enum column and recreate it with the new values
        Schema::table('request_entities', function (Blueprint $table) {
            $table->dropColumn('status');
        });
        
        Schema::table('request_entities', function (Blueprint $table) {
            $table->enum('status', ['draft', 'pending', 'approved', 'rejected', 'disabled'])->default('draft')->after('financial_authority');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert to the original enum values
        Schema::table('request_entities', function (Blueprint $table) {
            $table->dropColumn('status');
        });
        
        Schema::table('request_entities', function (Blueprint $table) {
            $table->enum('status', ['draft', 'pending', 'approved', 'rejected'])->default('draft')->after('financial_authority');
        });
    }
};
