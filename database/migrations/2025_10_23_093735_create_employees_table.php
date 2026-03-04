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
        Schema::create('employees', function (Blueprint $table) {
            $table->bigInteger('id')->primary();
            $table->char('code')->nullable();
            $table->char('first_name')->nullable();
            $table->char('email')->nullable();
            $table->char('role')->nullable();
            $table->string('role_id')->nullable();
            $table->char('department_name')->nullable();
            $table->string('department_id')->nullable();
            $table->char('designation_name')->nullable();
            $table->string('designation_id')->nullable();
            $table->char('report_to_name')->nullable();
            $table->string('report_to_id')->nullable();
            $table->char('location_name')->nullable();
            $table->string('location_id')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
