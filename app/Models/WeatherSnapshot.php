<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeatherSnapshot extends Model
{
    protected $table = 'weather_snapshots';

    protected $fillable = [
        'target_key',
        'lat',
        'lon',
        'rain_1h_mm',
        'rain_24h_mm',
        'wind_speed_kmh',
        'wind_from_deg',
        'elevation_m',
        'slope_deg',
        'source',
        'fetched_at',
    ];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lon' => 'float',
            'rain_1h_mm' => 'float',
            'rain_24h_mm' => 'float',
            'wind_speed_kmh' => 'float',
            'wind_from_deg' => 'integer',
            'elevation_m' => 'integer',
            'slope_deg' => 'float',
            'fetched_at' => 'datetime',
        ];
    }
}