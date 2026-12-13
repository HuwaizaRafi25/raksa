<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceSubscription extends Model
{
    protected $table = 'device_subscriptions';
    protected $primaryKey = 'device_uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'device_uuid',
        'platform',
        'access_token_hash',
        'watch_points',
        'min_quake_mag',
        'alert_rain_slope_min',
        'accepts_drills',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'watch_points' => 'array',
            'min_quake_mag' => 'float',
            'alert_rain_slope_min' => 'integer',
            'accepts_drills' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }
}