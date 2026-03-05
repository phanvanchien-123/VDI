<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('file_download_runs', function (Blueprint $table) {
            $table->id();
            $table->string('type', 32); // 'sync_form' | 'pull_record'
            $table->string('form_link_name');
            $table->string('record_id')->nullable();
            $table->string('form_name')->nullable();
            $table->string('form_id')->nullable(); // for markSyncCompleted
            $table->unsignedInteger('total_records')->nullable(); // for sync_form
            $table->unsignedInteger('expected_count');
            $table->unsignedInteger('processed_count')->default(0);
            $table->unsignedBigInteger('user_id');
            $table->timestamps();

            $table->index(['type', 'form_link_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('file_download_runs');
    }
};
