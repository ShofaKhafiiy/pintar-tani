<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DryingBatch extends Model
{
    protected $fillable = [
        'commodity_id',
        'batch_code',
        'prep_method',
        'initial_weight',
        'final_weight',
        'target_weight',
        'status',
        'started_at',
        'ended_at',
        'rating',
        'quality_notes',
    ];

    protected $casts = [
        'initial_weight' => 'float',
        'final_weight' => 'float',
        'target_weight' => 'float',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'rating' => 'integer',
    ];

    public function commodity(): BelongsTo
    {
        return $this->belongsTo(Commodity::class);
    }

    public function telemetryLogs(): HasMany
    {
        return $this->hasMany(TelemetryLog::class, 'batch_id');
    }
}
