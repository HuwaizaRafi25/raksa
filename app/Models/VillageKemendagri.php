<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VillageKemendagri extends Model
{
    protected $table = 'villages_kemendagri';
    protected $primaryKey = 'adm4_code';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'adm4_code',
        'village_name',
        'district_name',
        'regency_name',
        'province_name',
        'search_text',
    ];
}