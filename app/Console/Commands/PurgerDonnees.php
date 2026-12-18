<?php

namespace App\Console\Commands;

use App\Models\Journal;
use App\Models\Projet;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/** Durée de conservation : réglable par CONSERVATION_MOIS (12 mois par défaut). */
class PurgerDonnees extends Command
{
    protected $signature = 'donnees:purger';

    protected $description = 'Supprime définitivement les données au-delà de la durée de conservation';

    public function handle(): int
    {
        $mois = max(1, (int) env('CONSERVATION_MOIS', 12));
        $limite = now()->subMonths($mois);

        // Projets mis à la corbeille depuis plus de 30 jours.
        $corbeille = Projet::onlyTrashed()->where('deleted_at', '<', now()->subDays(30))->get();
        // Projets de comptes manager inactifs ou expirés, sans modification depuis la durée de conservation.
        $anciens = Projet::where('updated_at', '<', $limite)
            ->whereHas('user', fn ($q) => $q->where('role', 'manager')->where(fn ($q) => $q->where('actif', false)->orWhere('acces_jusqu_au', '<', now())))
            ->get();
        foreach ($corbeille->merge($anciens) as $p) {
            Storage::disk('local')->deleteDirectory('logos/'.$p->id);
            $p->sections()->delete();
            $p->forceDelete();
        }
        $journal = Journal::where('created_at', '<', $limite)->delete();
        $this->info(count($corbeille) + count($anciens).' projet(s) et '.$journal.' entrée(s) du journal supprimés (conservation : '.$mois.' mois).');
        return self::SUCCESS;
    }
}
