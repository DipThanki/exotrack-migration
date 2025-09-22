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
            // Add fields to track who added notes and when
            $table->uuid('notes_added_by_user_id')->nullable()->after('notes');
            $table->timestamp('notes_added_at')->nullable()->after('notes_added_by_user_id');
            
            // Add fields to track who approved coordinator review and when
            $table->uuid('validated_by_user_id')->nullable()->after('notes_added_at');
            $table->text('validated_by_signature')->nullable()->after('validated_by_user_id');
            $table->timestamp('validated_by_signature_date')->nullable()->after('validated_by_signature');
            
            // Add foreign key constraints
            $table->foreign('notes_added_by_user_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('validated_by_user_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('scheduling_sheets', function (Blueprint $table) {
            $table->dropForeign(['notes_added_by_user_id']);
            $table->dropForeign(['validated_by_user_id']);
            $table->dropColumn([
                'notes_added_by_user_id',
                'notes_added_at',
                'validated_by_user_id',
                'validated_by_signature',
                'validated_by_signature_date'
            ]);
        });
    }
};
