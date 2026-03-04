<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('files', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('checksum_sha256');
            $table->unsignedBigInteger('replaces')->nullable()->after('is_active');
            $table->unsignedBigInteger('replaced_by')->nullable()->after('replaces');
            $table->integer('version_number')->default(1)->after('replaced_by');
            $table->string('modifile_time')->nullable()->after('version_number');
            $table->foreign('replaces')->references('id')->on('files')->onDelete('set null');
            $table->foreign('replaced_by')->references('id')->on('files')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('files', function (Blueprint $table) {
            $table->dropForeign(['replaces']);
            $table->dropForeign(['replaced_by']);
            $table->dropColumn(['is_active', 'replaces', 'replaced_by', 'version_number']);
        });
    }
};
