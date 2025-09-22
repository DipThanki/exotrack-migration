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
        Schema::create('request_addresses', function (Blueprint $table) {
            $table->id();
            $table->uuid('request_id');
            $table->uuid('address_id');
            $table->timestamps();

            // Foreign key constraints
            $table->foreign('request_id')->references('id')->on('requests')->onDelete('cascade');
            $table->foreign('address_id')->references('id')->on('addresses')->onDelete('cascade');

            // Ensure unique combinations
            $table->unique(['request_id', 'address_id']);
            
            // Index for better query performance
            $table->index(['request_id']);
            $table->index(['address_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('request_addresses');
    }
};
