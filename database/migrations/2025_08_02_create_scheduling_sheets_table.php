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
        Schema::create('scheduling_sheets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('fo_number')->unique();
            $table->uuid('prepared_by_user_id');
            $table->timestamp('submission_date')->nullable();
            $table->string('processing_status')->default('Ready for Authorization');
            $table->integer('total_requests')->default(0);
            $table->decimal('dgi_total', 15, 2)->default(0);
            $table->decimal('dgda_total', 15, 2)->default(0);
            $table->decimal('dgrad_total', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->longText('html_content')->nullable();
            $table->string('pdf_path')->nullable();
            $table->boolean('is_finalized')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('prepared_by_user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['fo_number', 'created_at']);
        });

        // Pivot table for many-to-many relationship between scheduling_sheets and requests
        Schema::create('scheduling_sheet_requests', function (Blueprint $table) {
            $table->uuid('scheduling_sheet_id');
            $table->uuid('request_id');
            $table->timestamps();

            $table->primary(['scheduling_sheet_id', 'request_id']);
            $table->foreign('scheduling_sheet_id')->references('id')->on('scheduling_sheets')->onDelete('cascade');
            $table->foreign('request_id')->references('id')->on('requests')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scheduling_sheet_requests');
        Schema::dropIfExists('scheduling_sheets');
    }
};
