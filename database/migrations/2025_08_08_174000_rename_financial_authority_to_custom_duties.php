<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('request_entities', function (Blueprint $table) {
            // First, drop the enum constraint if it exists and recreate as string to allow data migration
            $table->string('custom_duties')->nullable()->change();
        });

        // Data migration: Copy financial_authority data to custom_duties where custom_duties is null
        DB::statement("UPDATE request_entities SET custom_duties = financial_authority WHERE custom_duties IS NULL AND financial_authority IS NOT NULL");
        
        Schema::table('request_entities', function (Blueprint $table) {
            // Remove the old financial_authority column
            $table->dropColumn('financial_authority');
            
            // Now change custom_duties to enum with the allowed values
            // Note: We'll handle this as a string for now to avoid enum issues in migrations
            // The validation will be handled at the application level
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('request_entities', function (Blueprint $table) {
            // Re-add the financial_authority column
            $table->string('financial_authority')->nullable();
        });

        // Copy data back from custom_duties to financial_authority
        DB::statement("UPDATE request_entities SET financial_authority = custom_duties WHERE custom_duties IS NOT NULL");

        Schema::table('request_entities', function (Blueprint $table) {
            // Change custom_duties back to just string
            $table->string('custom_duties')->nullable()->change();
        });
    }
};
