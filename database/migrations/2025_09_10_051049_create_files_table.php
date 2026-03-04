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
        Schema::create('files', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('folder_id');
            $table->string('name');
            $table->string('name_normalized');
            $table->string('mime_type')->nullable();
            $table->bigInteger('size_bytes')->nullable();
            $table->string('storage_uri');
            $table->string('checksum_sha256')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->jsonb('metadata')->default('{}');
            
            // Foreign key constraint
            $table->foreign('folder_id')->references('id')->on('folders')->onDelete('cascade');
            
            // Basic indexes
            $table->index('folder_id');
        });
        
        // Add constraints and advanced indexes using raw SQL
        DB::statement('ALTER TABLE files ADD CONSTRAINT files_name_not_empty CHECK (length(trim(name)) > 0)');
        DB::statement('ALTER TABLE files ADD CONSTRAINT files_size_positive CHECK (size_bytes IS NULL OR size_bytes >= 0)');
        // DB::statement('CREATE UNIQUE INDEX files_folder_name_unique ON files (folder_id, lower(name))');
        DB::statement('CREATE INDEX files_metadata_gin ON files USING GIN (metadata jsonb_path_ops)');
        DB::statement('CREATE INDEX files_name_trgm ON files USING GIN (lower(name) gin_trgm_ops)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('files');
    }
};
