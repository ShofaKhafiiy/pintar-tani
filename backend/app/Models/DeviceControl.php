<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceControl extends Model
{
    protected $fillable = [
        'control_type',
        'manual_mode',
    ];
}
