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
        Schema::create('oauth2_clients', function (Blueprint $table) {
            $table->id();
            $table->string('service');
            $table->string('service_slug')->unique();
            $table->string('client_id');
            $table->string('client_secret');
            $table->string('authorize_url');
            $table->string('access_token_url');
            $table->string('refresh_token_url');
            $table->string('revoke_token_url')->nullable();
            $table->text('scopes')->nullable();
            // Inline token storage
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->enum('status', ['active', 'revoked', 'expired'])->default('active');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('oauth2_clients');
    }
};
