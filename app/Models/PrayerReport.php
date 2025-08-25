<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrayerReport extends Model
{
    protected $table = 'prayer_reports';

    protected $fillable = [
        'prayer_name',
        'shalat_water',
        'event_time',
        'device_ip',
    ];

    protected $casts = [
        'event_time' => 'datetime',
    ];
}
