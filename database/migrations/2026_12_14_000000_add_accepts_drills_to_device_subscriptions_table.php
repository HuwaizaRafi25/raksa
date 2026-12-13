<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('device_subscriptions', function (Blueprint $table): void {
            $table->boolean('accepts_drills')->default(false)->after('alert_rain_slope_min');
        });
    }

    public function down(): void
    {
        Schema::table('device_subscriptions', function (Blueprint $table): void {
            $table->dropColumn('accepts_drills');
        });
    }
};
