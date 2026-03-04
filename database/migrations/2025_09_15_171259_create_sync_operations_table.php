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
        Schema::create('sync_operations', function (Blueprint $table) {
            $table->id();
            $table->string('operation_type'); // 'all_forms', 'fields_sections', 'single_form', 'pull_files'
            $table->string('operation_id')->unique(); // Unique identifier for this specific operation
            $table->unsignedBigInteger('user_id');
            $table->string('status')->default('pending'); // 'pending', 'running', 'completed', 'failed'
            $table->json('metadata')->nullable(); // Additional data like form_id, record_id, etc.
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['operation_type', 'status']);
            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sync_operations');
    }
};