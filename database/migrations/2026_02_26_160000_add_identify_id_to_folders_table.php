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
        Schema::table('folders', function (Blueprint $table) {
            $table->string('identify_id', 500)->nullable()->after('name_normalized');
        });

        DB::statement('CREATE UNIQUE INDEX folders_identify_id_unique ON folders (identify_id) WHERE identify_id IS NOT NULL');

        // Set identify_id for root folder if exists
        DB::statement("UPDATE folders SET identify_id = 'root' WHERE parent_id IS NULL AND name = '/'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS folders_identify_id_unique');

        Schema::table('folders', function (Blueprint $table) {
            $table->dropColumn('identify_id');
        });
    }
};
