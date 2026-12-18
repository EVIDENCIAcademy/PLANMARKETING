<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Section extends Model
{
    protected $fillable = ['code', 'donnees', 'completude', 'version'];

    protected function casts(): array
    {
        return ['donnees' => 'array'];
    }

    public function projet(): BelongsTo
    {
        return $this->belongsTo(Projet::class);
    }
}
