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
        // Enable pg_trgm extension for fuzzy search
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
        
        Schema::create('folders', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('name_normalized');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->jsonb('metadata')->default('{}');
            
            // Foreign key constraint
            $table->foreign('parent_id')->references('id')->on('folders')->onDelete('cascade');
            
            // Basic indexes
            $table->index('parent_id');
        });
        
        // Add constraints and advanced indexes using raw SQL
        DB::statement('ALTER TABLE folders ADD CONSTRAINT folders_name_not_empty CHECK (length(trim(name)) > 0)');
        DB::statement('CREATE UNIQUE INDEX folders_parent_name_unique ON folders (parent_id, lower(name)) WHERE parent_id IS NOT NULL');
        DB::statement('CREATE INDEX folders_metadata_gin ON folders USING GIN (metadata jsonb_path_ops)');
        DB::statement('CREATE INDEX folders_name_trgm ON folders USING GIN (lower(name) gin_trgm_ops)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('folders');
    }
};
