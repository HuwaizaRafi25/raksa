<?php

namespace App\Models;

use App\Models\Concerns\HasOrigin;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class HazardEvent extends Model
{
    use HasOrigin, HasUuids;

    protected $table = 'hazard_events';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'domain',
        'external_id',
        'volcano_code',
        'title',
        'severity_code',
        'lat',
        'lon',
        'metric_primary',
        'metric_secondary',
        'tsunami_potential',
        'is_hoax_clarification',
        'polygon_geojson',
        'summary_text',
        'recommendation_text',
        'photo_url',
        'source_label',
        'source_url',
        'raw_payload',
        'official_published_at',
        'synced_at',
        'origin',
    ];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lon' => 'float',
            'metric_primary' => 'float',
            'metric_secondary' => 'float',
            'tsunami_potential' => 'boolean',
            'is_hoax_clarification' => 'boolean',
            'polygon_geojson' => 'array',
            'raw_payload' => 'array',
            'official_published_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }
}