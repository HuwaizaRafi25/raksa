<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hazard_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->enum('domain', [
                'volcano_ven',
                'volcano_vona',
                'landslide',
                'earthquake_magma',
                'earthquake_bmkg',
                'press_release',
            ])->index();
            $table->string('external_id', 100);
            $table->string('volcano_code', 10)->nullable()->index();
            $table->string('title', 255);
            $table->string('severity_code', 32)->nullable();
            $table->decimal('lat', 9, 6)->nullable();
            $table->decimal('lon', 9, 6)->nullable();
            $table->decimal('metric_primary', 10, 2)->nullable();   // Tinggi kolom abu (m) / Magnitudo
            $table->decimal('metric_secondary', 10, 2)->nullable(); // Kedalaman (km) / Amplitudo (mm)
            $table->boolean('tsunami_potential')->default(false);
            $table->boolean('is_hoax_clarification')->default(false)->index();
            $table->json('polygon_geojson')->nullable();            // Poligon CAP VEN / Sektor Abu
            $table->text('summary_text')->nullable();
            $table->longText('recommendation_text')->nullable();
            $table->string('photo_url', 500)->nullable();
            $table->string('source_label', 80);                     // 'MAGMA Indonesia, PVMBG' / 'BMKG'
            $table->string('source_url', 500)->nullable();
            $table->json('raw_payload');
            $table->timestamp('official_published_at')->index();
            $table->timestamp('synced_at')->useCurrent();
            $table->timestamps();

            // Mencegah duplikasi data saat proses sync berjalan berkala (upsert)
            $table->unique(['domain', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hazard_events');
    }
};