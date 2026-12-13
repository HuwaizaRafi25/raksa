<?php

declare(strict_types=1);

namespace App\Services\Alerts;

/**
 * Langkah pada alarm, diurutkan dari yang menyelamatkan nyawa. Dipakai peringatan sungguhan dan simulasi.
 * Rujukan: buku saku BNPB, antisipasi gempa BMKG, Ready.gov (gempa), USGS (longsor), IVHHN (abu).
 */
final class AlertSteps
{
    // Alarm datang beberapa menit sesudah gempa, jadi langkah pertama berlaku bila guncangan masih terasa.
    public const QUAKE = [
        'Bila masih berguncang: merunduk, lindungi kepala, berpegangan.',
        'Setelah berhenti, keluar dengan hati-hati lewat tangga, bukan lift. Matikan kompor dan listrik bila aman.',
        'Waspadai gempa susulan, jangan masuk bangunan retak. Di pantai, segera ke tempat tinggi.',
    ];

    public const TSUNAMI = [
        'BERPOTENSI TSUNAMI: segera jauhi pantai dan sungai, naik ke tempat tinggi. Jangan menunggu air surut.',
        'Bila bisa, jalan kaki. Ajak keluarga dan tinggalkan barang yang memperlambat.',
        'Tetap di tempat tinggi sampai BMKG atau BPBD menyatakan aman. Gelombang bisa datang lagi.',
    ];

    public const ERUPTION = [
        'Jauhi lembah dan sungai yang berhulu di gunung.',
        'Saat hujan abu, tetap di dalam rumah. Tutup pintu, jendela, dan penampung air.',
        'Bila harus keluar, pakai masker N95 atau masker yang rapat, dan kacamata pelindung.',
    ];

    public const LEVEL_RISE = [
        'Ikuti arahan evakuasi PVMBG dan BPBD setempat.',
        'Jauhi lembah dan sungai yang berhulu di gunung.',
        'Siapkan tas siaga, masker, dan kendaraan sekarang.',
    ];

    public const RAIN_SLOPE = [
        'Jauhi tebing curam, sungai yang berhulu di gunung, dan jembatan rendah.',
        'Waspadai retakan tanah, air yang tiba-tiba keruh, atau suara gemuruh. Bila muncul, segera pergi.',
        'Bila rumahmu di bawah lereng, pindah dulu ke tempat aman selama hujan lebat.',
    ];
}
