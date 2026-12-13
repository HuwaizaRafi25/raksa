<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\HazardEvent;
use App\Models\Volcano;
use App\Services\Raksa\RaksaResponseHelper;
use DOMDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SitrepController extends Controller
{
    public function __construct(
        private readonly RaksaResponseHelper $responder
    ) {}

    /**
     * GET /api/v1/raksa/sitrep/{domain}/{id}?format=json|cap
     */
    public function show(Request $request, string $domain, string $id): JsonResponse|Response
    {
        $format = strtolower((string) $request->query('format', 'json'));
        $record = $this->resolveRecord($domain, $id);

        if ($record === null) {
            return response()->json(['message' => 'Data kejadian tidak ditemukan untuk SitRep.'], 404);
        }

        $freshness = $this->responder->buildDbFreshness(
            $record['synced_at'],
            $record['official_published_at'],
            primarySource: $record['source_label']
        );

        if (in_array($format, ['cap', 'xml'], true)) {
            $xml = $this->buildCapV12Xml($record);

            return response($xml, 200)
                ->header('Content-Type', 'application/xml; charset=UTF-8')
                ->header('Content-Disposition', 'inline; filename="raksa-cap-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $record['identifier']) . '.xml"')
                ->header('X-Data-Stale', ($freshness['stale'] ?? false) ? '1' : '0');
        }

        return $this->responder->json(
            payload: [
                'sitrep' => [
                    'identifier' => $record['identifier'],
                    'domain' => $record['domain'],
                    'title' => $record['title'],
                    'official_status' => $record['severity_code'],
                    'location' => [
                        'lat' => $record['lat'],
                        'lon' => $record['lon'],
                        'area_desc' => $record['area_desc'],
                    ],
                    'summary' => $record['summary'],
                    'recommendation_official' => $record['recommendation'],
                    'source_label' => $record['source_label'],
                    'source_url' => $record['source_url'],
                    'official_published_at' => $record['official_published_at']?->timezone('Asia/Jakarta')->toIso8601String(),
                    'generated_at' => now('Asia/Jakarta')->toIso8601String(),
                    'disclaimer' => config('raksa.attribution.disclaimer'),
                ],
            ],
            freshness: $freshness
        );
    }

    /** @return array<string, mixed>|null */
    private function resolveRecord(string $domain, string $id): ?array
    {
        if (in_array($domain, ['volcano', 'volcano_var'], true)) {
            $v = Volcano::find(strtoupper(trim($id)));
            if (! $v) {
                return null;
            }
            $var = is_array($v->latest_var_json) ? $v->latest_var_json : [];

            return [
                'identifier' => "raksa-volcano-{$v->code}-" . ($v->latest_var_notice ?? 'latest'),
                'domain' => 'volcano_var',
                'title' => "Laporan Aktivitas Gunung {$v->name}",
                'severity_code' => $v->status_label,
                'cap_severity' => match ($v->activity_level) { 3, 4 => 'Severe', 2 => 'Moderate', 1 => 'Minor', default => 'Unknown' },
                'lat' => (float) $v->lat,
                'lon' => (float) $v->lon,
                'radius_km' => $v->parsed_radius_km !== null ? (float) $v->parsed_radius_km : 0,
                'area_desc' => trim("Gunung {$v->name}, {$v->regency}, {$v->province}", ', '),
                'summary' => trim(($var['visual']['deskripsi'] ?? '') . ' ' . ($var['klimatologi']['deskripsi'] ?? '')),
                'recommendation' => $var['recommendation_verbatim'] ?? null,
                'polygon_geojson' => null,
                'source_label' => (string) config('raksa.attribution.primary_source'),
                'source_url' => 'https://magma.esdm.go.id',
                'official_published_at' => $v->official_published_at,
                'synced_at' => $v->synced_at,
            ];
        }

        $ev = HazardEvent::query()
            ->where('domain', $domain)
            ->where(function ($q) use ($id): void {
                $q->where('id', $id)->orWhere('external_id', $id);
            })
            ->first();

        if (! $ev) {
            return null;
        }

        return [
            'identifier' => "raksa-{$ev->domain}-{$ev->external_id}",
            'domain' => $ev->domain,
            'title' => $ev->title,
            'severity_code' => $ev->severity_code,
            'cap_severity' => ($ev->tsunami_potential || in_array($ev->domain, ['volcano_ven', 'volcano_vona'], true)) ? 'Severe' : 'Moderate',
            'lat' => $ev->lat !== null ? (float) $ev->lat : null,
            'lon' => $ev->lon !== null ? (float) $ev->lon : null,
            'radius_km' => 0,
            'area_desc' => $ev->title,
            'summary' => trim(strip_tags((string) ($ev->summary_text ?? $ev->title))),
            'recommendation' => $ev->recommendation_text ? trim(strip_tags($ev->recommendation_text)) : null,
            'polygon_geojson' => $ev->polygon_geojson,
            'source_label' => $ev->source_label,
            'source_url' => $ev->source_url,
            'official_published_at' => $ev->official_published_at,
            'synced_at' => $ev->synced_at,
        ];
    }

    /** @param array<string, mixed> $record */
    private function buildCapV12Xml(array $record): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;

        $alert = $dom->createElementNS('urn:oasis:names:tc:emergency:cap:1.2', 'alert');
        $dom->appendChild($alert);

        $add = static function (\DOMElement $parent, string $name, string $value) use ($dom): \DOMElement {
            $el = $dom->createElement($name);
            $el->appendChild($dom->createTextNode($value));
            $parent->appendChild($el);

            return $el;
        };

        $sentIso = ($record['official_published_at'] ?? now())
            ->timezone('Asia/Jakarta')
            ->format('Y-m-d\TH:i:sP');

        $add($alert, 'identifier', (string) $record['identifier']);
        $add($alert, 'sender', 'raksa-aggregator@raksa.huwaiza.tech');
        $add($alert, 'sent', $sentIso);
        $add($alert, 'status', 'Actual');
        $add($alert, 'msgType', 'Alert');
        $add($alert, 'scope', 'Public');
        $add($alert, 'note', (string) config('raksa.attribution.disclaimer') . ' Sumber: ' . $record['source_label']);

        $info = $dom->createElement('info');
        $alert->appendChild($info);

        $add($info, 'language', 'id-ID');
        $add($info, 'category', 'Geo');
        $add($info, 'event', (string) $record['domain']);
        $add($info, 'urgency', 'Unknown');
        $add($info, 'severity', (string) $record['cap_severity']);
        $add($info, 'certainty', 'Unknown');
        $add($info, 'senderName', "RAKSA (Agregasi {$record['source_label']})");
        $add($info, 'headline', (string) $record['title']);
        $add($info, 'description', (string) ($record['summary'] !== '' ? $record['summary'] : $record['title']));

        if (! empty($record['recommendation'])) {
            $add($info, 'instruction', (string) $record['recommendation']);
        }
        if (! empty($record['source_url'])) {
            $add($info, 'web', (string) $record['source_url']);
        }

        if (! empty($record['severity_code'])) {
            $param = $dom->createElement('parameter');
            $add($param, 'valueName', 'official_status');
            $add($param, 'value', (string) $record['severity_code']);
            $info->appendChild($param);
        }

        $area = $dom->createElement('area');
        $add($area, 'areaDesc', (string) $record['area_desc']);

        // Jika punya poligon GeoJSON, konversi balik [lon, lat] -> format CAP `lat,lon`
        $geo = $record['polygon_geojson'] ?? null;
        $polygons = match (is_array($geo) ? ($geo['type'] ?? null) : null) {
            'Polygon' => [$geo['coordinates'] ?? []],
            'MultiPolygon' => $geo['coordinates'] ?? [],
            default => [],
        };
        $hasPolygon = false;

        foreach ($polygons as $polygon) {
            $pairs = [];
            foreach ($polygon[0] ?? [] as $pt) {
                if (isset($pt[0], $pt[1])) {
                    $pairs[] = "{$pt[1]},{$pt[0]}";
                }
            }
            if ($pairs !== []) {
                $add($area, 'polygon', implode(' ', $pairs));
                $hasPolygon = true;
            }
        }

        // Radius 0 = titik kejadian saja; RAKSA tidak mengarang radius bahaya.
        if (! $hasPolygon && $record['lat'] !== null && $record['lon'] !== null) {
            $add($area, 'circle', "{$record['lat']},{$record['lon']} {$record['radius_km']}");
        }

        $info->appendChild($area);

        return (string) $dom->saveXML();
    }
}