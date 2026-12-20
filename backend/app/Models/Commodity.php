<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Commodity extends Model
{
    protected $fillable = [
        'name',
        'target_rh',
        'max_temp',
        'target_shrinkage_pct',
        'default_prep_method',
        'notes',
    ];

    protected $casts = [
        'target_rh' => 'float',
        'max_temp' => 'float',
        'target_shrinkage_pct' => 'float',
    ];

    public function batches(): HasMany
    {
        return $this->hasMany(DryingBatch::class);
    }
}
