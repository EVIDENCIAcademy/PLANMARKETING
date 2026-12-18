<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SessionFormation extends Model
{
    protected $table = 'sessions_formation';

    protected $fillable = ['nom', 'date_debut', 'date_fin', 'active'];

    protected function casts(): array
    {
        return ['date_debut' => 'date', 'date_fin' => 'date', 'active' => 'boolean'];
    }

    public function managers(): HasMany
    {
        return $this->hasMany(User::class)->where('role', User::ROLE_MANAGER);
    }
}
