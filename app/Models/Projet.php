<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Projet extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'nom', 'secteur', 'famille', 'type_offre', 'clientele', 'options_7p', 'logo', 'mention_evidencia',
    ];

    protected function casts(): array
    {
        return ['options_7p' => 'array', 'mention_evidencia' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class);
    }

    /** Avancement global (0-100), moyenne des sections applicables. */
    public function avancement(): int
    {
        $applicables = \App\Support\Plan::sectionsApplicables($this);
        if (count($applicables) === 0) {
            return 0;
        }
        $parCode = $this->sections->pluck('completude', 'code');
        $total = 0;
        foreach ($applicables as $code) {
            $total += (int) ($parCode[$code] ?? 0);
        }
        return (int) round($total / count($applicables));
    }
}
