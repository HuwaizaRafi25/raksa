<?php

namespace App\Models;

use App\Models\Concerns\HasOrigin;
use Illuminate\Database\Eloquent\Model;

class Volcano extends Model
{
    use HasOrigin;

    protected $table = 'volcanoes';
    protected $primaryKey = 'code';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'code',
        'smithsonian_id',
        'name',
        'province',
        'regency',
        'lat',
        'lon',
        'elevation_m',
        'activity_level',
        'status_label',
        'status_since',
        'timezone',
        'has_vona',
        'latest_var_notice',
        'latest_var_json',
        'parsed_radius_km',
        'official_published_at',
        'synced_at',
        'origin',
    ];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lon' => 'float',
            'elevation_m' => 'integer',
            'activity_level' => 'integer',
            'status_since' => 'date',
            'has_vona' => 'boolean',
            'latest_var_json' => 'array',
            'parsed_radius_km' => 'float',
            'official_published_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }

    /** Radius terbesar (km) yang disebut rekomendasi resmi. "4 kilometer" dan "1500 meter" ikut terbaca. */
    public static function radiusIn(?string $recommendation): ?float
    {
        $found = preg_match_all('/radius\s+(?:radial\s+|sejauh\s+)?(\d+(?:[.,]\d+)?)\s*(km|kilometer|m|meter)\b/iu', (string) $recommendation, $matches, PREG_SET_ORDER);

        return $found ? self::largest($matches) : null;
    }

    /** Jarak terjauh (km) yang disebut rekomendasi untuk arah atau sungai tertentu, bila melebihi radiusnya. */
    public function sectoralKm(): ?float
    {
        $text = (string) ($this->latest_var_json['recommendation_verbatim'] ?? '');
        $found = preg_match_all('/(\d+(?:[.,]\d+)?)\s*(km|kilometer)\b/iu', $text, $matches, PREG_SET_ORDER);
        $furthest = $found ? self::largest($matches) : null;

        return $furthest !== null && $furthest > ($this->parsed_radius_km ?? 0) ? $furthest : null;
    }

    /** @param  array<int, array<int, string>>  $matches */
    private static function largest(array $matches): ?float
    {
        $km = max(array_map(static fn (array $m): float => (float) str_replace(',', '.', $m[1]) / (str_starts_with(mb_strtolower($m[2]), 'k') ? 1 : 1000), $matches));

        return $km > 0 && $km <= 50 ? $km : null;
    }
}
