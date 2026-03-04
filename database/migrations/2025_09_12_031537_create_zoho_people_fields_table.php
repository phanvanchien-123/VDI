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
        Schema::create('zoho_people_fields', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('form_id');
            $table->unsignedBigInteger('tabular_section_id')->nullable();
            $table->string('field_name');
            $table->string('field_label');
            $table->string('field_type');
            $table->string('field_maxlength')->nullable();
            $table->string('field_maxsize')->nullable();
            $table->string('field_autofillvalue')->default("");
            $table->boolean('ismandatory')->default(false);

            $table->foreign('form_id')->references('id')->on('zoho_people_forms')->onDelete('cascade');
            $table->foreign('tabular_section_id')->references('id')->on('zoho_people_tabular_sections')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('zoho_people_fields');
    }
};
