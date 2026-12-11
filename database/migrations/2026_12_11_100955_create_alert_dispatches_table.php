<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alert_dispatches', function (Blueprint $table) {
            $table->id();
            $table->uuid('device_uuid')->index();
            $table->string('event_fingerprint', 64); // SHA-256 dari domain + external_id + severity_code
            $table->json('matched_slots');
            $table->timestamp('dispatched_at')->useCurrent();

            // Kombinasi perangkat + sidik jari kejadian hanya boleh terkirim 1 kali
            $table->unique(['device_uuid', 'event_fingerprint']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alert_dispatches');
    }
};