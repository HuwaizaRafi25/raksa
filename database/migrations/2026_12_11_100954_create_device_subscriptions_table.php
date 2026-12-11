<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_subscriptions', function (Blueprint $table) {
            $table->uuid('device_uuid')->primary();
            $table->enum('platform', ['android', 'web'])->default('android');
            $table->json('watch_points'); // Maks. 5 titik: [{"slot":1,"lat":...,"lon":...}]
            $table->decimal('min_quake_mag', 3, 1)->default(5.0);
            $table->unsignedTinyInteger('alert_rain_slope_min')->default(4);
            $table->timestamp('last_seen_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_subscriptions');
    }
};