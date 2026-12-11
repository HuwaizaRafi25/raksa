<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('volcanoes', function (Blueprint $table) {
            // Primary Key memakai kode 3 huruf resmi PVMBG, misal 'MER' (Merapi)
            $table->string('code', 10)->primary();
            $table->unsignedInteger('smithsonian_id')->nullable()->index();
            $table->string('name', 100)->index();
            $table->string('province', 120)->nullable();
            $table->string('regency', 150)->nullable();
            $table->decimal('lat', 9, 6);
            $table->decimal('lon', 9, 6);
            $table->integer('elevation_m')->default(0);
            $table->unsignedTinyInteger('activity_level')->index(); // 1..4
            $table->string('status_label', 40); // Verbatim resmi PVMBG
            $table->date('status_since')->nullable();
            $table->string('timezone', 32)->default('Asia/Jakarta');
            $table->boolean('has_vona')->default(false);
            $table->string('latest_var_notice', 32)->nullable();
            $table->json('latest_var_json')->nullable();
            // Hasil ekstrak regex rekomendasi (bukan pengubah status resmi)
            $table->decimal('parsed_radius_km', 5, 2)->nullable();
            $table->timestamp('official_published_at')->nullable();
            $table->timestamp('synced_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('volcanoes');
    }
};