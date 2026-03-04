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
        Schema::create('zoho_people_forms', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('form_link_name');
            $table->string('form_name');
            $table->string('form_description')->nullable();
            $table->boolean('iscustom')->default(false);
            $table->boolean('isVisible')->default(false);
            $table->boolean('is_sync_enabled')->default(false);
            $table->timestamp('last_sync_at')->nullable();
            $table->integer('last_sync_records_count')->nullable();
            $table->string('last_sync_status')->nullable(); // success, failed, in_progress
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('zoho_people_forms');
    }
};
