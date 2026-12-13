<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('villages_kemendagri', function (Blueprint $table) {
            $table->string('adm4_code', 15)->primary(); // Contoh: '34.04.17.2004'
            $table->string('village_name', 100)->index();
            $table->string('district_name', 100)->index();
            $table->string('regency_name', 100)->index();
            $table->string('province_name', 80);
            // Kolom gabungan nama desa + kecamatan + kabupaten + provinsi untuk pencarian kilat
            $table->string('search_text', 300);

            // SQLite (test) tidak mendukung FULLTEXT.
            if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                $table->fullText('search_text');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('villages_kemendagri');
    }
};