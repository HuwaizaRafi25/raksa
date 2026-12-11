<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Volcano extends Model
{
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
}