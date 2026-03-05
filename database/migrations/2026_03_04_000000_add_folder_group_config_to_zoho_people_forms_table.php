<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('zoho_people_forms', function (Blueprint $table) {
            $table->string('folder_group_mode')
                ->nullable()
                ->after('last_sync_status');

            $table->string('folder_group_field_id')
                ->nullable()
                ->after('folder_group_mode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('zoho_people_forms', function (Blueprint $table) {
            $table->dropColumn(['folder_group_mode', 'folder_group_field_id']);
        });
    }
};

