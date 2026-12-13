<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Asal data (host sumber). Baris lama tanpa asal disembunyikan sampai sinkron ulang,
        // supaya data dari server tiruan tidak tercampur dengan data resmi.
        Schema::table('volcanoes', function (Blueprint $table) {
            $table->string('origin', 120)->nullable()->index();
            // null = tingkat belum diketahui (belum ada laporan resmi yang terbaca).
            $table->unsignedTinyInteger('activity_level')->nullable()->change();
        });

        Schema::table('hazard_events', function (Blueprint $table) {
            $table->string('origin', 120)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('hazard_events', function (Blueprint $table) {
            $table->dropIndex(['origin']);
            $table->dropColumn('origin');
        });

        Schema::table('volcanoes', function (Blueprint $table) {
            $table->dropIndex(['origin']);
            $table->dropColumn('origin');
        });
    }
};
