<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SensorData extends Model
{
    protected $table = 'sensor_data';

    protected $fillable = [
        'jarak_cm',
        'flow_rate',
        'status_kran',
        'total_volume',
        'session_volume',
        'current_shalat',
        'shalat_water',
        'event_time',
        'device_ip',
    ];

    protected $casts = [
        'event_time' => 'datetime',
    ];
}
