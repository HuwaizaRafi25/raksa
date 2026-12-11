<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('upstream_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 32)->unique()->default('magma');
            $table->text('access_token_encrypted');
            $table->timestamp('expired_at')->nullable();
            $table->unsignedSmallInteger('days_remaining')->nullable();
            $table->timestamp('last_login_at')->nullable();
            // Kunci keras minimal now()->addMinutes(65) setiap kali login dipanggil
            $table->timestamp('locked_until')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('upstream_tokens');
    }
};