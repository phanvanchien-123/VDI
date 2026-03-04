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
        Schema::create('employee_field_mappings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('zoho_field_id')->nullable();
            $table->string('local_field')->nullable();
            $table->string('local_field_type')->nullable();
            $table->boolean('is_required')->default(false);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->foreign('zoho_field_id')->references('id')->on('zoho_people_fields')->onDelete('cascade');
        });
    }

    /** 
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_field_mappings');
    }
};



