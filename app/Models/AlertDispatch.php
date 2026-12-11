<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AlertDispatch extends Model
{
    protected $table = 'alert_dispatches';
    public $timestamps = false;

    protected $fillable = [
        'device_uuid',
        'event_fingerprint',
        'matched_slots',
        'payload',
        'dispatched_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'matched_slots' => 'array',
            'dispatched_at' => 'datetime',
        ];
    }
}