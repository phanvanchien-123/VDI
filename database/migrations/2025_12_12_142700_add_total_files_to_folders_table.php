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
            $table->unsignedInteger('total_files')->default(0)->after('metadata');
        });

        // Initialize total_files for existing folders using recursive CTE
        DB::statement("
            WITH RECURSIVE folder_tree AS (
                -- Base case: count files directly in each folder
                SELECT
                    f.id,
                    f.parent_id,
                    COALESCE(file_counts.file_count, 0) as direct_files
                FROM folders f
                LEFT JOIN (
                    SELECT folder_id, COUNT(*) as file_count
                    FROM files
                    WHERE is_active = true
                    GROUP BY folder_id
                ) file_counts ON f.id = file_counts.folder_id
            ),
            -- Calculate total files for each folder (including subfolders)
            folder_totals AS (
                SELECT
                    ft.id,
                    ft.direct_files + COALESCE(
                        (
                            WITH RECURSIVE descendants AS (
                                SELECT id FROM folders WHERE parent_id = ft.id
                                UNION ALL
                                SELECT f.id FROM folders f
                                INNER JOIN descendants d ON f.parent_id = d.id
                            )
                            SELECT COALESCE(SUM(
                                (SELECT COUNT(*) FROM files WHERE folder_id = descendants.id AND is_active = true)
                            ), 0)
                            FROM descendants
                        ),
                        0
                    ) as total_files
                FROM folder_tree ft
            )
            UPDATE folders
            SET total_files = folder_totals.total_files
            FROM folder_totals
            WHERE folders.id = folder_totals.id
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('folders', function (Blueprint $table) {
            $table->dropColumn('total_files');
        });
    }
};
