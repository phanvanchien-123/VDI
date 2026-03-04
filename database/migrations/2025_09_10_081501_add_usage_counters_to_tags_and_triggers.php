<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Add counters and constraints to tags
        DB::statement("ALTER TABLE tags ADD COLUMN IF NOT EXISTS usage_count_total BIGINT NOT NULL DEFAULT 0");
        DB::statement("ALTER TABLE tags ADD COLUMN IF NOT EXISTS usage_count_files BIGINT NOT NULL DEFAULT 0");
        DB::statement("ALTER TABLE tags ADD COLUMN IF NOT EXISTS usage_count_folders BIGINT NOT NULL DEFAULT 0");
        DB::statement("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'tags_usage_nonneg') THEN ALTER TABLE tags ADD CONSTRAINT tags_usage_nonneg CHECK (usage_count_total >= 0 AND usage_count_files >= 0 AND usage_count_folders >= 0); END IF; END $$;");
        DB::statement("CREATE INDEX IF NOT EXISTS idx_tags_usage_total_desc ON tags (usage_count_total DESC, id)");

        // Ensure seek index on files
        DB::statement("CREATE INDEX IF NOT EXISTS idx_files_created_at_id ON files (created_at DESC, id DESC)");

        // Trigger functions for counters (statement-level NEW TABLE / OLD TABLE)
        DB::statement(<<<SQL
CREATE OR REPLACE FUNCTION tg_update_tag_usage_on_file_tags() RETURNS trigger AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        UPDATE tags t
        SET usage_count_files = usage_count_files + s.cnt,
            usage_count_total = usage_count_total + s.cnt,
            updated_at = now()
        FROM (
            SELECT tag_id, COUNT(*) AS cnt FROM "NEW TABLE" GROUP BY tag_id
        ) s
        WHERE t.id = s.tag_id;
    ELSIF TG_OP = 'DELETE' THEN
        UPDATE tags t
        SET usage_count_files = usage_count_files - s.cnt,
            usage_count_total = usage_count_total - s.cnt,
            updated_at = now()
        FROM (
            SELECT tag_id, COUNT(*) AS cnt FROM "OLD TABLE" GROUP BY tag_id
        ) s
        WHERE t.id = s.tag_id;
    END IF;
    RETURN NULL;
END;
$$ LANGUAGE plpgsql;
SQL);

        DB::statement("DROP TRIGGER IF EXISTS trg_update_tag_usage_on_file_tags_ins ON file_tags");
        DB::statement("CREATE TRIGGER trg_update_tag_usage_on_file_tags_ins AFTER INSERT ON file_tags REFERENCING NEW TABLE AS \"NEW TABLE\" FOR EACH STATEMENT EXECUTE FUNCTION tg_update_tag_usage_on_file_tags()");
        DB::statement("DROP TRIGGER IF EXISTS trg_update_tag_usage_on_file_tags_del ON file_tags");
        DB::statement("CREATE TRIGGER trg_update_tag_usage_on_file_tags_del AFTER DELETE ON file_tags REFERENCING OLD TABLE AS \"OLD TABLE\" FOR EACH STATEMENT EXECUTE FUNCTION tg_update_tag_usage_on_file_tags()");

        DB::statement(<<<SQL
CREATE OR REPLACE FUNCTION tg_update_tag_usage_on_folder_tags() RETURNS trigger AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        UPDATE tags t
        SET usage_count_folders = usage_count_folders + s.cnt,
            usage_count_total = usage_count_total + s.cnt,
            updated_at = now()
        FROM (
            SELECT tag_id, COUNT(*) AS cnt FROM "NEW TABLE" GROUP BY tag_id
        ) s
        WHERE t.id = s.tag_id;
    ELSIF TG_OP = 'DELETE' THEN
        UPDATE tags t
        SET usage_count_folders = usage_count_folders - s.cnt,
            usage_count_total = usage_count_total - s.cnt,
            updated_at = now()
        FROM (
            SELECT tag_id, COUNT(*) AS cnt FROM "OLD TABLE" GROUP BY tag_id
        ) s
        WHERE t.id = s.tag_id;
    END IF;
    RETURN NULL;
END;
$$ LANGUAGE plpgsql;
SQL);

        DB::statement("DROP TRIGGER IF EXISTS trg_update_tag_usage_on_folder_tags_ins ON folder_tags");
        DB::statement("CREATE TRIGGER trg_update_tag_usage_on_folder_tags_ins AFTER INSERT ON folder_tags REFERENCING NEW TABLE AS \"NEW TABLE\" FOR EACH STATEMENT EXECUTE FUNCTION tg_update_tag_usage_on_folder_tags()");
        DB::statement("DROP TRIGGER IF EXISTS trg_update_tag_usage_on_folder_tags_del ON folder_tags");
        DB::statement("CREATE TRIGGER trg_update_tag_usage_on_folder_tags_del AFTER DELETE ON folder_tags REFERENCING OLD TABLE AS \"OLD TABLE\" FOR EACH STATEMENT EXECUTE FUNCTION tg_update_tag_usage_on_folder_tags()");

        // One-time backfill
        DB::statement(<<<SQL
UPDATE tags t
SET usage_count_files = COALESCE(ft.cnt, 0),
    usage_count_folders = COALESCE(fd.cnt, 0),
    usage_count_total = COALESCE(ft.cnt, 0) + COALESCE(fd.cnt, 0)
FROM (SELECT tag_id, COUNT(*) AS cnt FROM file_tags GROUP BY tag_id) ft
FULL OUTER JOIN (SELECT tag_id, COUNT(*) AS cnt FROM folder_tags GROUP BY tag_id) fd ON ft.tag_id = fd.tag_id
WHERE t.id = COALESCE(ft.tag_id, fd.tag_id);
SQL);
    }

    public function down(): void
    {
        // Drop triggers and functions
        DB::statement("DROP TRIGGER IF EXISTS trg_update_tag_usage_on_file_tags_ins ON file_tags");
        DB::statement("DROP TRIGGER IF EXISTS trg_update_tag_usage_on_file_tags_del ON file_tags");
        DB::statement("DROP FUNCTION IF EXISTS tg_update_tag_usage_on_file_tags()");

        DB::statement("DROP TRIGGER IF EXISTS trg_update_tag_usage_on_folder_tags_ins ON folder_tags");
        DB::statement("DROP TRIGGER IF EXISTS trg_update_tag_usage_on_folder_tags_del ON folder_tags");
        DB::statement("DROP FUNCTION IF EXISTS tg_update_tag_usage_on_folder_tags()");

        // Remove counters and index (optional reverse)
        DB::statement("DROP INDEX IF EXISTS idx_tags_usage_total_desc");
        DB::statement("ALTER TABLE tags DROP COLUMN IF EXISTS usage_count_total");
        DB::statement("ALTER TABLE tags DROP COLUMN IF EXISTS usage_count_files");
        DB::statement("ALTER TABLE tags DROP COLUMN IF EXISTS usage_count_folders");
        DB::statement("ALTER TABLE tags DROP CONSTRAINT IF EXISTS tags_usage_nonneg");

        // Keep files seek index; do not drop in down by default
    }
};
