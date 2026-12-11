<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weather_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('target_key', 64)->unique(); // Contoh: 'volcano:MER' atau 'grid:-7.542,110.442'
            $table->decimal('lat', 9, 6);
            $table->decimal('lon', 9, 6);
            $table->decimal('rain_1h_mm', 6, 2)->default(0);
            $table->decimal('rain_24h_mm', 7, 2)->default(0);
            $table->decimal('wind_speed_kmh', 6, 2)->default(0);
            $table->unsignedSmallInteger('wind_from_deg')->default(0);
            $table->integer('elevation_m')->nullable();
            $table->decimal('slope_deg', 5, 2)->nullable();
            $table->string('source', 40); // 'open-meteo' atau 'bmkg'
            $table->timestamp('fetched_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weather_snapshots');
    }
};