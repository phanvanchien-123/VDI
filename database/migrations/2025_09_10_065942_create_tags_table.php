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
        Schema::create('tags', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('name_normalized');
            $table->text('description')->nullable();
            $table->string('color_hex', 6)->nullable();
            $table->jsonb('metadata')->default('{}');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        // Add constraints and indexes using raw SQL
        DB::statement('ALTER TABLE tags ADD CONSTRAINT tags_name_not_empty CHECK (length(trim(name)) > 0)');
        DB::statement('ALTER TABLE tags ADD CONSTRAINT tags_color_hex_format CHECK (color_hex IS NULL OR color_hex ~ \'^[0-9A-Fa-f]{6}$\')');
        DB::statement('CREATE UNIQUE INDEX tags_name_unique ON tags (lower(name))');
        DB::statement('CREATE INDEX tags_name_trgm ON tags USING GIN (lower(name) gin_trgm_ops)');
        DB::statement('CREATE INDEX tags_metadata_gin ON tags USING GIN (metadata jsonb_path_ops)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tags');
    }
};