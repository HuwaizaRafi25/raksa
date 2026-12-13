<?php

declare(strict_types=1);

namespace App\Services\Magma;

use App\Models\HazardEvent;
use App\Models\Volcano;
use App\Services\External\ExternalDataClient;
use App\Services\Security\HtmlSanitizerService;
use App\Services\Upstream\DataOrigin;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use SimpleXMLElement;
use Throwable;

class MagmaSyncService
{
    private const STATUS_LABELS = [
        1 => 'Level I (Normal)',
        2 => 'Level II (Waspada)',
        3 => 'Level III (Siaga)',
        4 => 'Level IV (Awas)',
    ];

    public function __construct(
        private readonly MagmaClient $magma,
        private readonly ExternalDataClient $external,
        private readonly HtmlSanitizerService $sanitizer
    ) {}

    /**
     * Sinkronisasi daftar master 127 gunung api (`/api/v2/volcano/list`).
     *
     * @return array{synced: int, ok: bool}
     */
    public function syncVolcanoList(): array
    {
        $res = $this->magma->getVolcanoList();
        if (! $res['ok'] || ! is_array($res['data'])) {
            return ['synced' => 0, 'ok' => false];
        }

        // Plain JSON array tanpa wrapper `data`
        $rows = array_is_list($res['data']) ? $res['data'] : ($res['data']['data'] ?? []);
        $count = 0;

        foreach ($rows as $row) {
            if (! is_array($row) || empty($row['ga_code'])) {
                continue;
            }

            $code = strtoupper(trim((string) $row['ga_code']));
            $level = $this->parseLevel($row['ga_status'] ?? null);
            $coords = $this->sanitizeCoords($row['ga_lat_gapi'] ?? null, $row['ga_lon_gapi'] ?? null);
            if ($coords === null) {
                continue;
            }

            $sinceDate = $row['since']['date'] ?? null;
            $timezone = $row['since']['timezone'] ?? 'Asia/Jakarta';

            Volcano::anyOrigin()->updateOrCreate(
                ['code' => $code],
                [
                    'smithsonian_id' => isset($row['smithsonian_id']) ? (int) $row['smithsonian_id'] : null,
                    'name' => (string) ($row['ga_nama_gapi'] ?? $code),
                    'province' => $row['ga_prov_gapi'] ?? null,
                    'regency' => $row['ga_kab_gapi'] ?? null,
                    'lat' => $coords['lat'],
                    'lon' => $coords['lon'],
                    'elevation_m' => (int) round((float) ($row['ga_elev_gapi'] ?? 0)),
                    // Status resmi PVMBG (Read-Only Verbatim, Pasal 8.2)
                    'activity_level' => $level,
                    'status_label' => $level !== null ? self::STATUS_LABELS[$level] : null,
                    'status_since' => $this->parseDateOnly($sinceDate),
                    'timezone' => is_string($timezone) && $timezone !== '' ? $timezone : 'Asia/Jakarta',
                    'has_vona' => (bool) ($row['has_vona'] ?? false),
                    'synced_at' => $this->syncedAt($res),
                    'origin' => DataOrigin::primary(),
                ]
            );
            $count++;
        }

        return ['synced' => $count, 'ok' => true];
    }

    /**
     * Sinkronisasi laporan aktivitas terbaru VAR seluruh gunung (`/api/v2/volcano/var`).
     *
     * @return array{synced: int, ok: bool}
     */
    public function syncVolcanoVar(): array
    {
        $res = $this->magma->getVolcanoVarLatest();
        if (! $res['ok'] || ! is_array($res['data'])) {
            return ['synced' => 0, 'ok' => false];
        }

        // Plain JSON array tanpa wrapper `data`
        $rows = array_is_list($res['data']) ? $res['data'] : ($res['data']['data'] ?? []);
        $count = 0;

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $ga = $row['gunung_api'] ?? [];
            $lap = $row['laporan_terakhir'] ?? [];
            $code = strtoupper(trim((string) ($ga['code'] ?? '')));
            if ($code === '') {
                continue;
            }

            $level = $this->parseLevel($ga['status'] ?? null);
            $coords = $this->sanitizeCoords(
                $ga['koordinat']['latitude'] ?? null,
                $ga['koordinat']['longitude'] ?? null
            );

            $visualDesc = $this->sanitizer->toPlainText($lap['visual']['deskripsi'] ?? null);
            $visualOther = $this->sanitizer->toPlainText($lap['visual']['lainnya'] ?? null);
            // Decode entitas HTML suhu (mis. 25.0-31.0&deg;C -> 25.0-31.0°C) sesuai API.md
            $climaDesc = $this->sanitizer->toPlainText($lap['klimatologi']['deskripsi'] ?? null);
            $rekomendasiVerbatim = $this->sanitizer->toPlainText($lap['rekomendasi'] ?? null);

            $rawGempa = is_array($lap['gempa']['deskripsi'] ?? null) ? $lap['gempa']['deskripsi'] : [];
            $parsedGempa = $this->parseVarSeismicity($rawGempa);

            $noticeNumber = (string) ($lap['noticenumber'] ?? '');
            $publishedAt = $this->parseVarPublishedAt($noticeNumber, $lap['tanggal'] ?? null);

            $varJson = [
                'noticenumber' => $noticeNumber,
                'tanggal' => $lap['tanggal'] ?? null,
                'dibuat_oleh' => $lap['dibuat_oleh'] ?? null,
                'visual' => [
                    'deskripsi' => $visualDesc,
                    'lainnya' => $visualOther,
                    'foto' => $lap['visual']['foto'] ?? null,
                ],
                'klimatologi' => [
                    'deskripsi' => $climaDesc,
                ],
                'seismicity_raw' => $rawGempa,
                'seismicity_parsed' => $parsedGempa,
                'recommendation_verbatim' => $rekomendasiVerbatim,
                'url' => $row['url'] ?? null,
            ];

            $attributes = [
                'name' => (string) ($ga['nama'] ?? $code),
                'elevation_m' => (int) round((float) ($ga['elevation'] ?? 0)),
                'activity_level' => $level,
                'status_label' => $level !== null ? self::STATUS_LABELS[$level] : null,
                'latest_var_notice' => $noticeNumber !== '' ? $noticeNumber : null,
                'latest_var_json' => $varJson,
                'parsed_radius_km' => Volcano::radiusIn($rekomendasiVerbatim),
                'official_published_at' => $publishedAt,
                'synced_at' => $this->syncedAt($res),
                'origin' => DataOrigin::primary(),
            ];

            if ($coords !== null) {
                $attributes['lat'] = $coords['lat'];
                $attributes['lon'] = $coords['lon'];
            }

            $existing = Volcano::anyOrigin()->find($code);
            if ($existing) {
                $existing->update($attributes);
            } elseif ($coords !== null) {
                Volcano::create(array_merge(['code' => $code], $attributes));
            }

            $count++;
        }

        return ['synced' => $count, 'ok' => true];
    }

    /**
     * Sinkronisasi laporan letusan VEN (`/api/v2/volcano/ven`) + ambil poligon CAP XML resmi.
     *
     * @return array{synced: int, newly_created_ids: array<int, string>, ok: bool}
     */
    public function syncVolcanoVen(int $pages = 1): array
    {
        $res = $this->fetchPages(fn (int $page): array => $this->magma->getVolcanoVen($page), $pages);
        if (! $res['ok'] || ! is_array($res['data'])) {
            return ['synced' => 0, 'newly_created_ids' => [], 'ok' => false];
        }

        $items = $res['data']['data'] ?? [];
        if (! is_array($items)) {
            return ['synced' => 0, 'newly_created_ids' => [], 'ok' => false];
        }

        $count = 0;
        $newIds = [];

        foreach ($items as $row) {
            if (! is_array($row) || empty($row['id'])) {
                continue;
            }

            $externalId = (string) $row['id'];
            $coords = $this->sanitizeCoords($row['latitude'] ?? null, $row['longitude'] ?? null);
            $visualText = $this->sanitizer->toPlainText($row['deskripsi']['visual'] ?? null);
            $instText = $this->sanitizer->toPlainText($row['deskripsi']['instrumental'] ?? null);
            $ashHeightM = $this->extractVenAshHeightM($visualText);
            $amplitudeMm = $this->extractVenAmplitudeMm($instText);

            // Ambil poligon CAP XML resmi PVMBG (jika tersedia) & balik lat,lon -> [lon,lat]
            $existing = HazardEvent::anyOrigin()->where('domain', 'volcano_ven')
                ->where('external_id', $externalId)
                ->first();

            $polygonGeoJson = $existing?->polygon_geojson;
            if ($polygonGeoJson === null) {
                $polygonGeoJson = $this->fetchCapVenPolygonGeoJson($externalId);
            }

            $publishedAt = $this->parseTimestamp(
                $row['iso_datetime'] ?? ($row['local_datetime'] ?? null),
                $row['time_zone'] ?? 'WIB'
            );

            $volcanoName = (string) ($row['nama_gunung_api'] ?? 'Gunung Api');
            $summary = trim(implode(' ', array_filter([$visualText, $instText])));

            if ($publishedAt === null) {
                continue;
            }

            $event = HazardEvent::anyOrigin()->updateOrCreate(
                [
                    'domain' => 'volcano_ven',
                    'external_id' => $externalId,
                ],
                [
                    'volcano_code' => ! empty($row['code_ga']) ? strtoupper((string) $row['code_ga']) : null,
                    'title' => "Erupsi Teramati: Gunung {$volcanoName}",
                    'severity_code' => $row['tingkat_aktivitas'] ?? null,
                    'lat' => $coords['lat'] ?? null,
                    'lon' => $coords['lon'] ?? null,
                    'metric_primary' => $ashHeightM ?? $existing?->metric_primary,
                    'metric_secondary' => $amplitudeMm ?? $existing?->metric_secondary,
                    'tsunami_potential' => false,
                    'is_hoax_clarification' => false,
                    'polygon_geojson' => $polygonGeoJson,
                    'summary_text' => $summary !== '' ? $summary : null,
                    'recommendation_text' => $this->sanitizer->toPlainText($row['rekomendasi'] ?? null),
                    'photo_url' => $row['foto'] ?? ($row['share']['photo'] ?? null),
                    'source_label' => config('raksa.attribution.primary_source'),
                    'source_url' => $row['share']['url'] ?? null,
                    'raw_payload' => [...($existing?->raw_payload ?? []), ...$row],
                    'official_published_at' => $publishedAt,
                    'synced_at' => $this->syncedAt($res),
                    'origin' => DataOrigin::primary(),
                ]
            );

            if ($event->wasRecentlyCreated) {
                $newIds[] = (string) $event->id;
            }
            $count++;
        }

        return ['synced' => $count, 'newly_created_ids' => $newIds, 'ok' => true];
    }

    /**
     * Sinkronisasi VONA (`/api/v2/volcano/vona`) dengan penanganan QUIRK terbalik vch_asl/vch_summit.
     *
     * @return array{synced: int, newly_created_ids: array<int, string>, ok: bool}
     */
    public function syncVolcanoVona(int $pages = 1): array
    {
        $res = $this->fetchPages(fn (int $page): array => $this->magma->getVolcanoVona($page), $pages);
        if (! $res['ok'] || ! is_array($res['data'])) {
            return ['synced' => 0, 'newly_created_ids' => [], 'ok' => false];
        }

        $items = $res['data']['data'] ?? [];
        if (! is_array($items)) {
            return ['synced' => 0, 'newly_created_ids' => [], 'ok' => false];
        }

        $count = 0;
        $newIds = [];

        foreach ($items as $row) {
            if (! is_array($row)) {
                continue;
            }

            $externalId = (string) ($row['noticenumber'] ?? $row['uuid'] ?? '');
            if ($externalId === '') {
                continue;
            }

            $volInfo = is_array($row['volcano_information'] ?? null) ? $row['volcano_information'] : [];
            $coords = $this->sanitizeCoords($volInfo['latitude'] ?? null, $volInfo['longitude'] ?? null);

            // QUIRK KRITIS Bab 3.2: Parse tinggi kolom abu di atas puncak dari `description` terlebih dahulu!
            $ashAboveSummitM = $this->parseVonaAshHeightAboveSummitM(
                description: (string) ($row['description'] ?? ''),
                vchAsl: isset($row['vch_asl']) ? (float) $row['vch_asl'] : null,
                vchSummit: isset($row['vch_summit']) ? (float) $row['vch_summit'] : null
            );

            $volcanoName = (string) ($row['volcano'] ?? ($volInfo['name'] ?? 'Gunung Api'));
            $colorCode = strtoupper((string) ($row['cu_code'] ?? 'UNKNOWN'));
            $publishedAt = $this->parseTimestamp($row['issued_utc'] ?? ($row['issued'] ?? null), 'UTC');

            if ($publishedAt === null) {
                continue;
            }

            $event = HazardEvent::anyOrigin()->updateOrCreate(
                [
                    'domain' => 'volcano_vona',
                    'external_id' => $externalId,
                ],
                [
                    'volcano_code' => ! empty($row['code_id']) ? strtoupper((string) $row['code_id']) : null,
                    'title' => "VONA {$colorCode}: Gunung {$volcanoName}",
                    'severity_code' => $colorCode,
                    'lat' => $coords['lat'] ?? null,
                    'lon' => $coords['lon'] ?? null,
                    'metric_primary' => $ashAboveSummitM,
                    'metric_secondary' => isset($volInfo['elevation']) ? (float) $volInfo['elevation'] : null,
                    'tsunami_potential' => false,
                    'is_hoax_clarification' => false,
                    'summary_text' => $this->sanitizer->toPlainText($row['description'] ?? ($row['vch_other'] ?? null)),
                    'recommendation_text' => $this->sanitizer->toPlainText($row['remarks'] ?? null),
                    'photo_url' => null,
                    'source_label' => config('raksa.attribution.primary_source'),
                    'source_url' => $row['share']['url'] ?? null,
                    'raw_payload' => [...(HazardEvent::anyOrigin()->where('domain', 'volcano_vona')->where('external_id', $externalId)->first()?->raw_payload ?? []), ...$row],
                    'official_published_at' => $publishedAt,
                    'synced_at' => $this->syncedAt($res),
                    'origin' => DataOrigin::primary(),
                ]
            );

            if ($event->wasRecentlyCreated) {
                $newIds[] = (string) $event->id;
            }
            $count++;
        }

        return ['synced' => $count, 'newly_created_ids' => $newIds, 'ok' => true];
    }

    /**
     * Sinkronisasi laporan gerakan tanah / longsor (`/api/v2/ground-movement`).
     * Menangani koordinat null & melengkapi ZKGT dari `my-location` (Bab 3.2 #5 & #6).
     *
     * @return array{synced: int, ok: bool}
     */
    public function syncGroundMovements(int $pages = 1): array
    {
        $res = $this->fetchPages(fn (int $page): array => $this->magma->getGroundMovements($page), $pages);
        if (! $res['ok'] || ! is_array($res['data'])) {
            return ['synced' => 0, 'ok' => false];
        }

        $items = $res['data']['data'] ?? [];
        if (! is_array($items)) {
            return ['synced' => 0, 'ok' => false];
        }

        $count = 0;

        foreach ($items as $row) {
            if (! is_array($row) || empty($row['id'])) {
                continue;
            }

            $externalId = (string) $row['id'];
            // QUIRK #5: Koordinat bisa null — tetap simpan laporan, hanya skip di peta
            $coords = $this->sanitizeCoords($row['latitude'] ?? null, $row['longitude'] ?? null);
            // Koordinat di luar Indonesia ditolak my-location (422). Laporannya tetap disimpan tanpa zona.
            if ($coords !== null && ($coords['lat'] < -11.5 || $coords['lat'] > 6.5 || $coords['lon'] < 94.5 || $coords['lon'] > 141.5)) {
                $coords = null;
            }

            // QUIRK #6: Lengkapi tingkat kerentanan ZKGT via my-location jika koordinat valid
            $zkgtLevel = null;
            if ($coords !== null) {
                $myLoc = $this->magma->getMyLocation($coords['lat'], $coords['lon']);
                if ($myLoc['ok'] && is_array($myLoc['data'])) {
                    $zkgtLevel = $myLoc['data']['data']['ground_movement']['unsur'] ?? null;
                }
            }

            $publishedAt = $this->parseTimestamp(
                $row['iso_datetime'] ?? ($row['local_datetime'] ?? null),
                $row['time_zone'] ?? 'WIB'
            );

            if ($publishedAt === null) {
                continue;
            }

            $detail = $this->groundMovementDetail($externalId, $row);

            HazardEvent::anyOrigin()->updateOrCreate(
                [
                    'domain' => 'landslide',
                    'external_id' => $externalId,
                ],
                [
                    'volcano_code' => null,
                    'title' => (string) ($row['judul'] ?? 'Kejadian Gerakan Tanah'),
                    'severity_code' => $zkgtLevel,
                    'lat' => $coords['lat'] ?? null,
                    'lon' => $coords['lon'] ?? null,
                    'metric_primary' => null,
                    'metric_secondary' => null,
                    'tsunami_potential' => false,
                    'is_hoax_clarification' => false,
                    'summary_text' => $this->sanitizer->sanitizeHtml($detail['deskripsi'] ?? $row['deskripsi'] ?? null),
                    'recommendation_text' => $this->sanitizer->sanitizeHtmlOrArray($detail['rekomendasi'] ?? $row['rekomendasi'] ?? null),
                    'photo_url' => $row['thumbnail'] ?? null,
                    'source_label' => config('raksa.attribution.primary_source'),
                    'source_url' => $row['share']['url'] ?? null,
                    'raw_payload' => array_merge($row, ['enriched_zkgt' => $zkgtLevel, 'detail' => $detail]),
                    'official_published_at' => $publishedAt,
                    'synced_at' => $this->syncedAt($res),
                    'origin' => DataOrigin::primary(),
                ]
            );

            $count++;
        }

        return ['synced' => $count, 'ok' => true];
    }

    /**
     * Daftar hanya memuat potongan laporan. Isi lengkap dan fotonya diambil sekali per laporan, lalu diulang bila laporannya diperbarui.
     *
     * @param  array<string, mixed>  $row
     * @return array{deskripsi: ?string, rekomendasi: array<int, string>, foto: array<int, string>}|null
     */
    private function groundMovementDetail(string $id, array $row): ?array
    {
        $stored = HazardEvent::anyOrigin()->where('domain', 'landslide')->where('external_id', $id)->first()?->raw_payload;
        if (is_array($stored['detail'] ?? null) && ($stored['updated_at'] ?? null) === ($row['updated_at'] ?? null)) {
            return $stored['detail'];
        }

        $res = $this->magma->getGroundMovementDetail($id);
        $data = $res['ok'] && is_array($res['data']['data'] ?? null) ? $res['data']['data'] : null;
        if ($data === null) {
            return $stored['detail'] ?? null;
        }
        $strings = static fn (mixed $list): array => array_values(array_filter(is_array($list) ? $list : [], is_string(...)));

        return [
            'deskripsi' => is_string($data['laporan']['deskripsi'] ?? null) ? $data['laporan']['deskripsi'] : null,
            'rekomendasi' => $strings($data['rekomendasi'] ?? null),
            'foto' => array_slice($strings($data['laporan']['foto_kejadian'] ?? null), 0, 8),
        ];
    }

    /**
     * Sinkronisasi kajian gempa bumi & tsunami resmi PVMBG (`/api/v2/earthquake-tsunami`).
     *
     * @return array{synced: int, newly_created_ids: array<int, string>, ok: bool}
     */
    public function syncEarthquakeMagma(int $pages = 1): array
    {
        $res = $this->fetchPages(fn (int $page): array => $this->magma->getEarthquakeTsunami($page), $pages);
        if (! $res['ok'] || ! is_array($res['data'])) {
            return ['synced' => 0, 'newly_created_ids' => [], 'ok' => false];
        }

        $items = $res['data']['data'] ?? [];
        if (! is_array($items)) {
            return ['synced' => 0, 'newly_created_ids' => [], 'ok' => false];
        }

        $count = 0;
        $newIds = [];

        foreach ($items as $row) {
            if (! is_array($row) || empty($row['id'])) {
                continue;
            }

            $coords = $this->sanitizeCoords($row['latitude'] ?? null, $row['longitude'] ?? null);
            $mag = isset($row['magnitude']) ? (float) $row['magnitude'] : null;
            $depth = isset($row['kedalaman']) ? (float) $row['kedalaman'] : null;
            $publishedAt = $this->parseTimestamp(
                $row['local_datetime'] ?? ($row['date'] ?? null),
                $row['time_zone'] ?? ($row['zone'] ?? 'WIB')
            );

            if ($publishedAt === null) {
                continue;
            }

            $event = HazardEvent::anyOrigin()->updateOrCreate(
                [
                    'domain' => 'earthquake_magma',
                    'external_id' => (string) $row['id'],
                ],
                [
                    'volcano_code' => null,
                    'title' => (string) ($row['judul'] ?? 'Kajian Gempa Bumi PVMBG'),
                    'severity_code' => $mag !== null ? 'M ' . number_format($mag, 1) : null,
                    'lat' => $coords['lat'] ?? null,
                    'lon' => $coords['lon'] ?? null,
                    'metric_primary' => $mag,
                    'metric_secondary' => $depth,
                    'tsunami_potential' => (bool) ($row['berpotensi_tsunami'] ?? false),
                    'is_hoax_clarification' => false,
                    'summary_text' => $this->sanitizer->sanitizeHtml($row['deskripsi'] ?? null),
                    'recommendation_text' => $this->sanitizer->sanitizeHtml($row['rekomendasi'] ?? null),
                    'photo_url' => $row['thumbnail'] ?? null,
                    'source_label' => config('raksa.attribution.primary_source'),
                    'source_url' => $row['share']['url'] ?? null,
                    'raw_payload' => $row,
                    'official_published_at' => $publishedAt,
                    'synced_at' => $this->syncedAt($res),
                    'origin' => DataOrigin::primary(),
                ]
            );

            if ($event->wasRecentlyCreated || $this->becameTsunami($event)) {
                $newIds[] = (string) $event->id;
            }
            $count++;
        }

        return ['synced' => $count, 'newly_created_ids' => $newIds, 'ok' => true];
    }

    /**
     * Sinkronisasi gempa bumi real-time pelengkap dari BMKG TEWS.
     *
     * @return array{synced: int, newly_created_ids: array<int, string>, ok: bool}
     */
    public function syncEarthquakeBmkg(): array
    {
        $sources = [
            $this->external->getBmkgAutoGempa(),
            $this->external->getBmkgGempaTerkini(),
            $this->external->getBmkgGempaDirasakan(),
        ];

        $rawQuakes = [];
        foreach ($sources as $res) {
            $fetchedAt = $this->syncedAt($res);
            if (! $res['ok'] || ! is_array($res['data'])) {
                continue;
            }

            $gempaNode = $res['data']['Infogempa']['gempa'] ?? null;
            if (! is_array($gempaNode)) {
                continue;
            }

            // autogempa mengembalikan 1 objek tunggal; gempaterkini/dirasakan mengembalikan list
            if (array_is_list($gempaNode)) {
                foreach ($gempaNode as $g) {
                    if (is_array($g)) {
                        $rawQuakes[] = $g + ['_fetched_at' => $fetchedAt];
                    }
                }
            } else {
                $rawQuakes[] = $gempaNode + ['_fetched_at' => $fetchedAt];
            }
        }

        $count = 0;
        $newIds = [];
        $baseTews = rtrim((string) config('raksa.external.bmkg_tews_base'), '/');

        // Tiga umpan memuat gempa yang sama dengan kolom berbeda (umpan "dirasakan" tanpa Potensi), jadi digabung dulu.
        $merged = [];
        foreach ($rawQuakes as $q) {
            $key = ($q['DateTime'] ?? '') . '|' . ($q['Coordinates'] ?? '');
            $merged[$key] = [...($merged[$key] ?? []), ...$q];
        }

        foreach ($merged as $q) {
            $dateTimeIso = (string) ($q['DateTime'] ?? '');
            $coordsRaw = (string) ($q['Coordinates'] ?? '');
            if ($dateTimeIso === '' || $coordsRaw === '') {
                continue;
            }

            $parts = explode(',', $coordsRaw);
            if (count($parts) !== 2) {
                continue;
            }
            $coords = $this->sanitizeCoords(trim($parts[0]), trim($parts[1]));
            if ($coords === null) {
                continue;
            }

            $externalId = 'bmkg-' . md5($dateTimeIso . '|' . $coordsRaw);
            // Kolom yang tidak ada di umpan kali ini diambil dari catatan sebelumnya.
            $q += HazardEvent::anyOrigin()->where('domain', 'earthquake_bmkg')->where('external_id', $externalId)->first()?->raw_payload ?? [];

            $mag = isset($q['Magnitude']) ? (float) $q['Magnitude'] : null;
            $depth = isset($q['Kedalaman']) ? (float) preg_replace('/[^0-9.]/', '', (string) $q['Kedalaman']) : null;
            $potensi = (string) ($q['Potensi'] ?? '');
            $isTsunami = str_contains(mb_strtolower($potensi), 'berpotensi tsunami')
                && ! str_contains(mb_strtolower($potensi), 'tidak berpotensi tsunami');

            $wilayah = (string) ($q['Wilayah'] ?? 'Wilayah Indonesia');
            $shakemap = ! empty($q['Shakemap']) ? "{$baseTews}/{$q['Shakemap']}" : null;

            $publishedAt = $this->parseTimestamp($dateTimeIso, 'UTC');

            if ($publishedAt === null) {
                continue;
            }

            $event = HazardEvent::anyOrigin()->updateOrCreate(
                [
                    'domain' => 'earthquake_bmkg',
                    'external_id' => $externalId,
                ],
                [
                    'volcano_code' => null,
                    'title' => ($mag !== null ? 'M ' . number_format($mag, 1) . ' - ' : '') . $wilayah,
                    'severity_code' => $mag !== null ? 'M ' . number_format($mag, 1) : null,
                    'lat' => $coords['lat'],
                    'lon' => $coords['lon'],
                    'metric_primary' => $mag,
                    'metric_secondary' => $depth,
                    'tsunami_potential' => $isTsunami,
                    'is_hoax_clarification' => false,
                    'summary_text' => trim(implode(' | ', array_filter([
                        $wilayah,
                        $potensi !== '' ? $potensi : null,
                        ! empty($q['Dirasakan']) ? 'Dirasakan: ' . $q['Dirasakan'] : null,
                    ]))),
                    'recommendation_text' => null,
                    'photo_url' => $shakemap,
                    'source_label' => 'BMKG (data.bmkg.go.id)',
                    'source_url' => 'https://inatews.bmkg.go.id',
                    'raw_payload' => array_diff_key($q, ['_fetched_at' => true]),
                    'official_published_at' => $publishedAt,
                    'synced_at' => $q['_fetched_at'],
                    'origin' => DataOrigin::BMKG,
                ]
            );

            if ($event->wasRecentlyCreated || $this->becameTsunami($event)) {
                $newIds[] = (string) $event->id;
            }
            $count++;
        }

        return ['synced' => $count, 'newly_created_ids' => $newIds, 'ok' => true];
    }

    private function becameTsunami(HazardEvent $event): bool
    {
        return $event->tsunami_potential && $event->wasChanged('tsunami_potential');
    }

    /**
     * Sinkronisasi Press Release & Klarifikasi Hoaks (`/api/v2/press-release`).
     *
     * @return array{synced: int, ok: bool}
     */
    public function syncPressReleases(): array
    {
        $res = $this->magma->getPressReleases(1, 20);
        if (! $res['ok'] || ! is_array($res['data'])) {
            return ['synced' => 0, 'ok' => false];
        }

        $items = $res['data']['data'] ?? [];
        if (! is_array($items)) {
            return ['synced' => 0, 'ok' => false];
        }

        $count = 0;

        foreach ($items as $row) {
            if (! is_array($row) || empty($row['id'])) {
                continue;
            }

            $title = (string) ($row['title'] ?? 'Press Release PVMBG');
            $route = (string) ($row['route'] ?? '');
            $tags = [];
            $summaryPlain = null;

            // Ambil detail jika terindikasi Hoaks/Klarifikasi atau belum tersimpan, agar tags & isi lengkap
            $isHoaxByTitle = preg_match('/\b(hoaks|hoax|klarifikasi|disinformasi|tidak benar)\b/i', $title) === 1;
            $existing = HazardEvent::anyOrigin()->where('domain', 'press_release')
                ->where('external_id', (string) $row['id'])
                ->first();

            $mergedRaw = $row;
            if ($route !== '' && ($isHoaxByTitle || $existing === null)) {
                $detail = $this->magma->getPressReleaseDetail($route);
                if ($detail['ok'] && is_array($detail['data']['data'] ?? null)) {
                    $d = $detail['data']['data'];
                    $tags = is_array($d['tags'] ?? null) ? $d['tags'] : [];
                    $summaryPlain = $this->sanitizer->toPlainText($d['content'] ?? null);
                    $mergedRaw = array_merge($row, [
                        'tags' => $tags,
                        'categories' => $d['categories'] ?? [],
                        'content_sanitized' => $this->sanitizer->sanitizeHtml($d['content'] ?? null),
                    ]);
                }
            } elseif ($existing && is_array($existing->raw_payload)) {
                $tags = is_array($existing->raw_payload['tags'] ?? null) ? $existing->raw_payload['tags'] : [];
                $summaryPlain = $existing->summary_text;
                $mergedRaw = array_merge($existing->raw_payload, $row);
            }

            $isHoaxByTag = false;
            foreach ($tags as $tag) {
                if (is_string($tag) && preg_match('/(hoaks|hoax|klarifikasi)/i', $tag) === 1) {
                    $isHoaxByTag = true;
                    break;
                }
            }

            $publishedAt = $this->parseTimestamp($row['date'] ?? null, 'UTC');

            if ($publishedAt === null) {
                continue;
            }

            HazardEvent::anyOrigin()->updateOrCreate(
                [
                    'domain' => 'press_release',
                    'external_id' => (string) $row['id'],
                ],
                [
                    'volcano_code' => ! empty($row['volcano']['code']) ? strtoupper((string) $row['volcano']['code']) : null,
                    'title' => $title,
                    'severity_code' => $row['letter_number'] ?? null,
                    'lat' => null,
                    'lon' => null,
                    'metric_primary' => null,
                    'metric_secondary' => null,
                    'tsunami_potential' => false,
                    'is_hoax_clarification' => $isHoaxByTitle || $isHoaxByTag,
                    'summary_text' => $summaryPlain,
                    'recommendation_text' => null,
                    'photo_url' => $row['thumbnail'] ?? null,
                    'source_label' => config('raksa.attribution.primary_source'),
                    'source_url' => $row['detail_url'] ?? null,
                    'raw_payload' => $mergedRaw,
                    'official_published_at' => $publishedAt,
                    'synced_at' => $this->syncedAt($res),
                    'origin' => DataOrigin::primary(),
                ]
            );

            $count++;
        }

        return ['synced' => $count, 'ok' => true];
    }

    /**
     * Sinkronisasi feed CAP publik resmi PVMBG (letusan & VONA). Tidak memerlukan login,
     * sehingga kabar letusan tetap masuk walaupun token MAGMA habis.
     *
     * @return array{synced: int, newly_created_ids: array<int, string>, ok: bool}
     */
    public function syncCapFeed(): array
    {
        $res = $this->magma->getCapFeed();
        $feed = $res['ok'] ? $this->parseXml($res['data']) : null;
        if ($feed === null) {
            return ['synced' => 0, 'newly_created_ids' => [], 'ok' => false];
        }

        $references = $this->ensureReferenceVolcanoes($this->syncedAt($res));
        $origin = DataOrigin::visible()[0];
        $count = 0;
        $newIds = [];

        foreach ($feed->xpath('//*[local-name()="entry"]/*[local-name()="id"]') ?: [] as $idNode) {
            if (preg_match('/^urn:magma:(ven|vona):([A-Za-z0-9-]{4,100})$/', trim((string) $idNode), $m) !== 1) {
                continue;
            }

            $domain = "volcano_{$m[1]}";
            $existing = HazardEvent::anyOrigin()->where('domain', $domain)->where('external_id', $m[2])->first();
            // Baris dari API berlogin belum punya rincian CAP (arah abu, durasi), jadi tetap dibaca sekali.
            if ($existing !== null && $existing->origin === $origin && ($existing->raw_payload['via'] ?? null) === 'cap') {
                $existing->update(['synced_at' => $this->syncedAt($res)]);
                $count++;

                continue;
            }

            $doc = $m[1] === 'ven' ? $this->magma->getCapVen($m[2]) : $this->magma->getCapVona($m[2]);
            $alert = $doc['ok'] ? $this->parseCapAlert($doc['data']) : null;
            if ($alert === null) {
                continue;
            }

            $volcano = $references->firstWhere('smithsonian_id', $alert['smithsonian_id']);
            $name = $volcano?->name ?? $alert['volcano_name'];
            $isVen = $m[1] === 'ven';
            $color = strtoupper((string) ($alert['parameters']['aviation_color_code'] ?? 'UNKNOWN'));
            $ash = (float) ($alert['parameters']['ash_height_m'] ?? 0);
            $amplitude = (float) ($alert['parameters']['amplitude_mm'] ?? 0);

            $event = HazardEvent::anyOrigin()->updateOrCreate(
                ['domain' => $domain, 'external_id' => $m[2]],
                [
                    'volcano_code' => $volcano?->code,
                    'title' => $isVen ? "Erupsi Teramati: Gunung {$name}" : "VONA {$color}: Gunung {$name}",
                    'severity_code' => $isVen ? mb_strimwidth((string) ($alert['parameters']['alert_level'] ?? ''), 0, 32) ?: null : $color,
                    'lat' => $volcano?->lat,
                    'lon' => $volcano?->lon,
                    // 0 pada CAP berarti kolom abu tidak teramati, bukan abu setinggi 0 meter.
                    'metric_primary' => $ash > 0 ? $ash : null,
                    'metric_secondary' => $amplitude > 0 ? $amplitude : null,
                    'tsunami_potential' => false,
                    'is_hoax_clarification' => false,
                    'polygon_geojson' => $isVen ? $this->capPolygonGeoJson($doc['data']) : null,
                    'summary_text' => $alert['description'],
                    'recommendation_text' => $alert['instruction'],
                    'photo_url' => null,
                    'source_label' => config('raksa.attribution.primary_source'),
                    'source_url' => $alert['web'],
                    'raw_payload' => [...($existing?->raw_payload ?? []), 'via' => 'cap', 'area' => $alert['area'], ...$alert['parameters']],
                    'official_published_at' => $alert['sent'],
                    'synced_at' => $this->syncedAt($res),
                    'origin' => $origin,
                ]
            );

            if ($event->wasRecentlyCreated) {
                $newIds[] = (string) $event->id;
            }
            if ($isVen && $volcano !== null) {
                $this->applyCapLevel($volcano, $alert);
            }
            $count++;
        }

        return ['synced' => $count, 'newly_created_ids' => $newIds, 'ok' => true];
    }

    /**
     * Pastikan 69 gunung api acuan ada di database. Tingkat aktivitas sengaja null:
     * hanya laporan resmi yang boleh mengisinya.
     *
     * @return Collection<int, Volcano>
     */
    private function ensureReferenceVolcanoes(Carbon $syncedAt): Collection
    {
        $visible = Volcano::all()->keyBy('code');
        $rows = json_decode((string) file_get_contents(database_path('data/volcano_reference.json')), true) ?: [];

        foreach ($rows as $row) {
            if ($visible->has($row['code'])) {
                continue;
            }
            Volcano::anyOrigin()->updateOrCreate(['code' => $row['code']], [
                ...$row,
                'activity_level' => null,
                'status_label' => 'Tingkat belum diketahui',
                'status_since' => null,
                'has_vona' => false,
                'latest_var_notice' => null,
                'latest_var_json' => null,
                'parsed_radius_km' => null,
                'official_published_at' => null,
                'synced_at' => $syncedAt,
                'origin' => DataOrigin::visible()[0],
            ]);
        }

        return Volcano::all();
    }

    /** @param array<string, mixed> $alert */
    private function applyCapLevel(Volcano $volcano, array $alert): void
    {
        $levels = ['I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4];
        if (preg_match('/Level\s+(IV|III|II|I)\b/i', (string) ($alert['parameters']['alert_level'] ?? ''), $m) !== 1) {
            return;
        }
        if ($volcano->official_published_at !== null && $volcano->official_published_at->gte($alert['sent'])) {
            return;
        }

        $level = $levels[strtoupper($m[1])];
        $volcano->update([
            'activity_level' => $level,
            'status_label' => self::STATUS_LABELS[$level],
            'parsed_radius_km' => Volcano::radiusIn($alert['instruction']),
            'latest_var_json' => [...($volcano->latest_var_json ?? []), 'recommendation_verbatim' => $alert['instruction']],
            'official_published_at' => $alert['sent'],
            'synced_at' => now(),
        ]);
    }

    /** @return array<string, mixed>|null */
    private function parseCapAlert(mixed $body): ?array
    {
        $xml = $this->parseXml($body);
        if ($xml === null) {
            return null;
        }

        $text = static fn (string $name): ?string => trim((string) ($xml->xpath("//*[local-name()='{$name}']")[0] ?? '')) ?: null;
        $sent = $this->parseTimestamp($text('sent'), 'UTC');
        if ($sent === null) {
            return null;
        }

        $parameters = [];
        foreach ($xml->xpath('//*[local-name()="parameter"]') ?: [] as $node) {
            $children = $node->children('urn:oasis:names:tc:emergency:cap:1.2');
            $parameters[(string) $children->valueName] = trim((string) $children->value);
        }
        $geocode = trim((string) ($xml->xpath('//*[local-name()="geocode"]/*[local-name()="value"]')[0] ?? ''));
        $web = $text('web');

        return [
            'sent' => $sent,
            'smithsonian_id' => ctype_digit($geocode) ? (int) $geocode : null,
            'volcano_name' => trim(explode('—', (string) $text('headline'))[0]) ?: 'Gunung Api',
            'area' => $text('areaDesc'),
            'description' => $this->sanitizer->toPlainText($text('description')),
            'instruction' => $this->sanitizer->toPlainText($text('instruction')),
            'web' => $web !== null && str_starts_with($web, 'https://') ? $web : null,
            'parameters' => $parameters,
        ];
    }

    private function parseXml(mixed $body): ?SimpleXMLElement
    {
        if (! is_string($body) || trim($body) === '') {
            return null;
        }

        $xml = simplexml_load_string($body, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA | LIBXML_NOERROR | LIBXML_NOWARNING);

        return $xml === false ? null : $xml;
    }

    /**
     * Gabungkan beberapa halaman. Halaman pertama wajib berhasil; kegagalan halaman lanjutan
     * hanya memotong riwayat, tidak membuang data yang sudah diterima.
     *
     * @param  callable(int): array<string, mixed>  $fetch
     * @return array<string, mixed>
     */
    private function fetchPages(callable $fetch, int $pages): array
    {
        $res = $fetch(1);
        for ($page = 2; $page <= $pages && $res['ok'] && is_array($res['data']['data'] ?? null); $page++) {
            $next = $fetch($page);
            $items = $next['data']['data'] ?? null;
            if (! $next['ok'] || ! is_array($items) || $items === []) {
                break;
            }
            $res['data']['data'] = [...$res['data']['data'], ...$items];
        }

        return $res;
    }

    /**
     * Mengambil CAP XML VEN dan membalik <polygon> `lat,lon` menjadi GeoJSON `[lon, lat]` cincin tertutup.
     * Menggunakan LIBXML_NONET untuk mencegah celah keamanan XXE.
     *
     * @return array<string, mixed>|null
     */
    public function fetchCapVenPolygonGeoJson(string $venUuid): ?array
    {
        $res = $this->magma->getCapVen($venUuid);

        return $res['ok'] ? $this->capPolygonGeoJson($res['data'], $venUuid) : null;
    }

    /** @return array<string, mixed>|null */
    private function capPolygonGeoJson(mixed $body, string $venUuid = ''): ?array
    {
        try {
            $xml = $this->parseXml($body);
            if ($xml === null) {
                return null;
            }

            // Cari semua elemen <polygon> tanpa peduli namespace CAP v1.2
            $polygonNodes = $xml->xpath('//*[local-name()="polygon"]');
            if (! is_array($polygonNodes) || $polygonNodes === []) {
                return null;
            }

            $polygons = [];
            foreach ($polygonNodes as $node) {
                $rawPairs = preg_split('/\s+/', trim((string) $node));
                if (! is_array($rawPairs)) {
                    continue;
                }

                $ring = [];
                foreach ($rawPairs as $pair) {
                    $parts = explode(',', trim($pair));
                    if (count($parts) !== 2) {
                        continue;
                    }
                    // CAP XML memakai urutan `lat,lon` -> WAJIB dibalik ke GeoJSON `[lon, lat]`!
                    $coords = $this->sanitizeCoords($parts[0], $parts[1]);
                    if ($coords !== null) {
                        $ring[] = [$coords['lon'], $coords['lat']];
                    }
                }

                if (count($ring) >= 3) {
                    // Pastikan cincin tertutup: titik terakhir sama dengan titik pertama
                    $first = $ring[0];
                    $last = $ring[count($ring) - 1];
                    if ($first[0] !== $last[0] || $first[1] !== $last[1]) {
                        $ring[] = $first;
                    }
                    $polygons[] = [$ring];
                }
            }

            if ($polygons === []) {
                return null;
            }

            if (count($polygons) === 1) {
                return [
                    'type' => 'Polygon',
                    'coordinates' => $polygons[0],
                ];
            }

            return [
                'type' => 'MultiPolygon',
                'coordinates' => $polygons,
            ];
        } catch (Throwable $e) {
            Log::warning('Gagal parsing CAP XML VEN.', [
                'ven_uuid' => $venUuid,
                'exception' => class_basename($e),
            ]);

            return null;
        }
    }

    /**
     * QUIRK VONA (Bab 3.2 #2): Ekstrak tinggi kolom abu di atas puncak (meter).
     */
    public function parseVonaAshHeightAboveSummitM(string $description, ?float $vchAsl, ?float $vchSummit): float
    {
        if (preg_match('/\((\d+)\s*M\)\s*above\s*summit/i', $description, $m) === 1) {
            return (float) $m[1];
        }

        if ($vchAsl !== null && $vchAsl > 0 && ($vchSummit === null || $vchSummit <= 0)) {
            return $vchAsl;
        }

        return max(0.0, (float) ($vchSummit ?? 0.0));
    }

    /**
     * Memparsing array deskripsi kegempaan VAR menjadi data terstruktur untuk grafik Mode Pakar.
     * Contoh input: "10 kali gempa Guguran dengan amplitudo 3-15 mm dan lama gempa 25-90 detik."
     *
     * @param  array<int, mixed>  $lines
     * @return array<int, array{type: string, count: int, max_amp_mm: float|null, raw: string}>
     */
    /** Tingkat yang hilang atau di luar 1..4 tetap "belum diketahui", tidak pernah ditebak menjadi Normal. */
    private function parseLevel(mixed $value): ?int
    {
        $level = is_numeric($value) ? (int) $value : 0;

        return $level >= 1 && $level <= 4 ? $level : null;
    }

    private function parseVarSeismicity(array $lines): array
    {
        $parsed = [];
        foreach ($lines as $line) {
            if (! is_string($line) || trim($line) === '') {
                continue;
            }

            $clean = $this->sanitizer->toPlainText($line) ?? $line;
            $count = 0;
            $type = 'Gempa Vulkanik';
            $maxAmp = null;

            if (preg_match('/(\d+)\s*kali\s+gempa\s+([^,.\n]+?)(?:\s+dengan|\s+amplitudo|$)/iu', $clean, $m) === 1) {
                $count = (int) $m[1];
                $type = trim($m[2]);
            }

            if (preg_match('/amplitudo\s+(?:maksimum\s+)?(?:\d+(?:[.,]\d+)?\s*[-–]\s*)?(\d+(?:[.,]\d+)?)\s*mm/iu', $clean, $am) === 1) {
                $maxAmp = (float) str_replace(',', '.', $am[1]);
            }

            $parsed[] = [
                'type' => $type,
                'count' => $count,
                'max_amp_mm' => $maxAmp,
                'raw' => $clean,
            ];
        }

        return $parsed;
    }

    private function extractVenAshHeightM(?string $visual): ?float
    {
        if ($visual === null) {
            return null;
        }

        if (preg_match('~(?:±|\+/-|sekitar)?\s*(\d+(?:[.,]\d+)?)\s*m\s+di\s+atas\s+puncak~iu', $visual, $m) === 1) {
            return (float) str_replace(',', '.', $m[1]);
        }

        return null;
    }

    private function extractVenAmplitudeMm(?string $instrumental): ?float
    {
        if ($instrumental === null) {
            return null;
        }

        if (preg_match('/amplitudo\s+(?:maksimum\s+)?(\d+(?:[.,]\d+)?)\s*mm/iu', $instrumental, $m) === 1) {
            return (float) str_replace(',', '.', $m[1]);
        }

        return null;
    }

    /** @return array{lat: float, lon: float}|null */
    private function sanitizeCoords(mixed $lat, mixed $lon): ?array
    {
        if ($lat === null || $lon === null || $lat === '' || $lon === '') {
            return null;
        }

        $latF = (float) $lat;
        $lonF = (float) $lon;

        if (! is_finite($latF) || ! is_finite($lonF)) {
            return null;
        }

        if ($latF < -90.0 || $latF > 90.0 || $lonF < -180.0 || $lonF > 180.0) {
            return null;
        }

        // Hindari koordinat 0,0 hasil migrasi kosong
        if (abs($latF) < 0.0001 && abs($lonF) < 0.0001) {
            return null;
        }

        return [
            'lat' => round($latF, 6),
            'lon' => round($lonF, 6),
        ];
    }

    private function parseDateOnly(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Waktu data benar-benar diambil dari hulu. Saat proxy menyajikan cache lama,
     * nilainya tetap waktu lama sehingga tidak tampil LIVE.
     *
     * @param  array<string, mixed>  $res
     */
    private function syncedAt(array $res): Carbon
    {
        $value = $res['freshness']['server_synced_at'] ?? null;

        return is_string($value) ? Carbon::parse($value)->utc() : now();
    }

    private function parseVarPublishedAt(string $noticeNumber, mixed $tanggal): ?Carbon
    {
        // Format noticenumber VAR: YYYYMMDDHH00 (12 digit)
        if (preg_match('/^(\d{4})(\d{2})(\d{2})(\d{2})(\d{2})$/', $noticeNumber, $m) === 1) {
            try {
                return Carbon::create((int) $m[1], (int) $m[2], (int) $m[3], (int) $m[4], (int) $m[5], 0, 'Asia/Jakarta')->utc();
            } catch (Throwable) {
                // fallback ke tanggal di bawah
            }
        }

        return $this->parseTimestamp($tanggal, 'WIB');
    }

    /**
     * Selalu mengembalikan UTC (zona aplikasi & database). Waktu yang tidak terbaca
     * menghasilkan null; waktu resmi tidak boleh dikarang.
     */
    private function parseTimestamp(mixed $value, string $tzHint = 'WIB'): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $tzMap = [
            'WIB' => 'Asia/Jakarta',
            'WITA' => 'Asia/Makassar',
            'WIT' => 'Asia/Jayapura',
            'UTC' => 'UTC',
        ];
        $tz = $tzMap[strtoupper(trim($tzHint))] ?? 'Asia/Jakarta';

        try {
            // Jika string sudah punya offset/Z (ISO 8601), Carbon akan menghormati offset aslinya
            if (preg_match('/(Z|[+-]\d{2}:?\d{2})$/', trim($value)) === 1) {
                return Carbon::parse($value)->utc();
            }

            return Carbon::parse($value, $tz)->utc();
        } catch (Throwable) {
            return null;
        }
    }
}
