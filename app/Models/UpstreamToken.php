<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UpstreamToken extends Model
{
    protected $table = 'upstream_tokens';

    protected $fillable = [
        'provider',
        'access_token_encrypted',
        'expired_at',
        'days_remaining',
        'last_login_at',
        'locked_until',
    ];

    protected function casts(): array
    {
        return [
            // Laravel otomatis mengenkripsi saat simpan & mendekripsi saat dibaca
            'access_token_encrypted' => 'encrypted',
            'expired_at' => 'datetime',
            'last_login_at' => 'datetime',
            'locked_until' => 'datetime',
        ];
    }
}