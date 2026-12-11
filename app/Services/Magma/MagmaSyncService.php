<?php

declare(strict_types=1);

namespace App\Services\Magma;

use App\Models\HazardEvent;
use App\Models\Volcano;
use App\Services\External\ExternalDataClient;
use App\Services\Security\HtmlSanitizerService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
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
            $level = max(1, min(4, (int) ($row['ga_status'] ?? 1)));
            $coords = $this->sanitizeCoords($row['ga_lat_gapi'] ?? null, $row['ga_lon_gapi'] ?? null);
            if ($coords === null) {
                continue;
            }

            $sinceDate = $row['since']['date'] ?? null;
            $timezone = $row['since']['timezone'] ?? 'Asia/Jakarta';

            Volcano::updateOrCreate(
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
                    'status_label' => self::STATUS_LABELS[$level],
                    'status_since' => $this->parseDateOnly($sinceDate),
                    'timezone' => is_string($timezone) && $timezone !== '' ? $timezone : 'Asia/Jakarta',
                    'has_vona' => (bool) ($row['has_vona'] ?? false),
                    'synced_at' => now(),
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

            $level = max(1, min(4, (int) ($ga['status'] ?? 1)));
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
                'status_label' => self::STATUS_LABELS[$level],
                'latest_var_notice' => $noticeNumber !== '' ? $noticeNumber : null,
                'latest_var_json' => $varJson,
                'parsed_radius_km' => $this->extractRadiusKm($rekomendasiVerbatim),
                'official_published_at' => $publishedAt,
                'synced_at' => now(),
            ];

            if ($coords !== null) {
                $attributes['lat'] = $coords['lat'];
                $attributes['lon'] = $coords['lon'];
            }

            $existing = Volcano::find($code);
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
    public function syncVolcanoVen(): array
    {
        $res = $this->magma->getVolcanoVen(1);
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
            $existing = HazardEvent::where('domain', 'volcano_ven')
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

            $event = HazardEvent::updateOrCreate(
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
                    'metric_primary' => $ashHeightM,
                    'metric_secondary' => $amplitudeMm,
                    'tsunami_potential' => false,
                    'is_hoax_clarification' => false,
                    'polygon_geojson' => $polygonGeoJson,
                    'summary_text' => $summary !== '' ? $summary : null,
                    'recommendation_text' => $this->sanitizer->toPlainText($row['rekomendasi'] ?? null),
                    'photo_url' => $row['foto'] ?? ($row['share']['photo'] ?? null),
                    'source_label' => config('raksa.attribution.primary_source'),
                    'source_url' => $row['share']['url'] ?? null,
                    'raw_payload' => $row,
                    'official_published_at' => $publishedAt,
                    'synced_at' => now(),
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
    public function syncVolcanoVona(): array
    {
        $res = $this->magma->getVolcanoVona(1);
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

            $externalId = (string) ($row['uuid'] ?? $row['noticenumber'] ?? '');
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

            $event = HazardEvent::updateOrCreate(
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
                    'raw_payload' => $row,
                    'official_published_at' => $publishedAt,
                    'synced_at' => now(),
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
    public function syncGroundMovements(): array
    {
        $res = $this->magma->getGroundMovements(1);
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

            HazardEvent::updateOrCreate(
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
                    'summary_text' => $this->sanitizer->toPlainText($row['deskripsi'] ?? null),
                    'recommendation_text' => $this->sanitizer->sanitizeHtmlOrArray($row['rekomendasi'] ?? null),
                    'photo_url' => $row['thumbnail'] ?? null,
                    'source_label' => config('raksa.attribution.primary_source'),
                    'source_url' => $row['url'] ?? ($row['share']['url'] ?? null),
                    'raw_payload' => array_merge($row, ['enriched_zkgt' => $zkgtLevel]),
                    'official_published_at' => $publishedAt,
                    'synced_at' => now(),
                ]
            );

            $count++;
        }

        return ['synced' => $count, 'ok' => true];
    }

    /**
     * Sinkronisasi kajian gempa bumi & tsunami resmi PVMBG (`/api/v2/earthquake-tsunami`).
     *
     * @return array{synced: int, newly_created_ids: array<int, string>, ok: bool}
     */
    public function syncEarthquakeMagma(): array
    {
        $res = $this->magma->getEarthquakeTsunami(1);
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

            $event = HazardEvent::updateOrCreate(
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
                    'source_url' => $row['url'] ?? ($row['share']['url'] ?? null),
                    'raw_payload' => $row,
                    'official_published_at' => $publishedAt,
                    'synced_at' => now(),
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
                        $rawQuakes[] = $g;
                    }
                }
            } else {
                $rawQuakes[] = $gempaNode;
            }
        }

        $count = 0;
        $newIds = [];
        $baseTews = rtrim((string) config('raksa.external.bmkg_tews_base'), '/');

        foreach ($rawQuakes as $q) {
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

            $mag = isset($q['Magnitude']) ? (float) $q['Magnitude'] : null;
            $depth = isset($q['Kedalaman']) ? (float) preg_replace('/[^0-9.]/', '', (string) $q['Kedalaman']) : null;
            $potensi = (string) ($q['Potensi'] ?? '');
            $isTsunami = str_contains(mb_strtolower($potensi), 'berpotensi tsunami')
                && ! str_contains(mb_strtolower($potensi), 'tidak berpotensi tsunami');

            $externalId = 'bmkg-' . md5($dateTimeIso . '|' . $coordsRaw);
            $wilayah = (string) ($q['Wilayah'] ?? 'Wilayah Indonesia');
            $shakemap = ! empty($q['Shakemap']) ? "{$baseTews}/{$q['Shakemap']}" : null;

            $event = HazardEvent::updateOrCreate(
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
                    'raw_payload' => $q,
                    'official_published_at' => $this->parseTimestamp($dateTimeIso, 'UTC'),
                    'synced_at' => now(),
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
            $existing = HazardEvent::where('domain', 'press_release')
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

            HazardEvent::updateOrCreate(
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
                    'official_published_at' => $this->parseTimestamp($row['date'] ?? null, 'UTC'),
                    'synced_at' => now(),
                ]
            );

            $count++;
        }

        return ['synced' => $count, 'ok' => true];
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
        if (! $res['ok'] || ! is_string($res['data']) || trim($res['data']) === '') {
            return null;
        }

        try {
            $xml = simplexml_load_string(
                $res['data'],
                'SimpleXMLElement',
                LIBXML_NONET | LIBXML_NOCDATA | LIBXML_NOERROR | LIBXML_NOWARNING
            );
            if ($xml === false) {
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

    /**
     * Mengekstrak radius bahaya terbesar (km) dari teks rekomendasi resmi PVMBG (bukan pengubah status!).
     */
    private function extractRadiusKm(?string $recommendation): ?float
    {
        if ($recommendation === null || $recommendation === '') {
            return null;
        }

        if (preg_match_all('/radius\s+(?:sejauh\s+)?(\d+(?:[.,]\d+)?)\s*km/iu', $recommendation, $matches) > 0) {
            $values = array_map(static fn (string $v): float => (float) str_replace(',', '.', $v), $matches[1]);
            $max = max($values);

            return $max > 0 && $max <= 50 ? $max : null;
        }

        return null;
    }

    private function extractVenAshHeightM(?string $visual): ?float
    {
        if ($visual === null) {
            return null;
        }

        if (preg_match('/(?:±|\+/-|sekitar)?\s*(\d+(?:[.,]\d+)?)\s*m\s+di\s+atas\s+puncak/iu', $visual, $m) === 1) {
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

    private function parseVarPublishedAt(string $noticeNumber, mixed $tanggal): Carbon
    {
        // Format noticenumber VAR: YYYYMMDDHH00 (12 digit)
        if (preg_match('/^(\d{4})(\d{2})(\d{2})(\d{2})(\d{2})$/', $noticeNumber, $m) === 1) {
            try {
                return Carbon::create((int) $m[1], (int) $m[2], (int) $m[3], (int) $m[4], (int) $m[5], 0, 'Asia/Jakarta');
            } catch (Throwable) {
                // fallback ke tanggal di bawah
            }
        }

        return $this->parseTimestamp($tanggal, 'WIB');
    }

    private function parseTimestamp(mixed $value, string $tzHint = 'WIB'): Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return now();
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
                return Carbon::parse($value)->timezone('Asia/Jakarta');
            }

            return Carbon::parse($value, $tz)->timezone('Asia/Jakarta');
        } catch (Throwable) {
            return now();
        }
    }
}