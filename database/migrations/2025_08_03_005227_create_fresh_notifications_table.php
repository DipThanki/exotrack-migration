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
        // Drop the existing notifications table if it exists
        Schema::dropIfExists('notifications');

        // Create fresh notifications table with all necessary columns
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->uuid('from_user_id');
            $table->unsignedInteger('push_type')->default(0);
            $table->string('title', 150)->nullable();
            $table->longText('message')->nullable();
            $table->boolean('read')->default(false);
            $table->string('object_id', 191)->nullable();
            $table->longText('object_type')->nullable();
            $table->longText('extra')->nullable();
            $table->timestamps();

            // Add indexes for better performance
            $table->index('user_id');
            $table->index('read');
            $table->index('created_at');

            // Add foreign key constraints
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('from_user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
