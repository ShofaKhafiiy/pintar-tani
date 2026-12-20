<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TelemetryLog extends Model
{
    protected $fillable = [
        'batch_id',
        'suhu_in',
        'rh_in',
        'suhu_out',
        'rh_out',
        'delta_rh',
        'ldr_value',
        'status_cahaya',
        'berat_gram',
        'mode_aktuator',
        'sumber_keputusan',
    ];

    protected $casts = [
        'suhu_in' => 'float',
        'rh_in' => 'float',
        'suhu_out' => 'float',
        'rh_out' => 'float',
        'delta_rh' => 'float',
        'berat_gram' => 'float',
        'ldr_value' => 'integer',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(DryingBatch::class, 'batch_id');
    }
}
