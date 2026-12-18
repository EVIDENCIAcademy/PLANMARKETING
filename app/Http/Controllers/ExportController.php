<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\Projet;
use App\Support\Contenus;
use App\Support\Plan;
use App\Support\Schema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/** Données du plan pour la génération du PowerPoint dans le navigateur (après contrôle d'accès). */
class ExportController extends Controller
{
    public function donnees(Request $request, Projet $projet)
    {
        Gate::authorize('voir', $projet);
        $partie = $request->integer('partie') ?: null;
        abort_if($partie !== null && ! isset(Plan::PARTIES[$partie]), 404);
        Journal::noter('export', '#'.$projet->id.' '.($partie ? 'partie '.$partie : 'complet'));
        return response()->json(self::construire($projet, $partie));
    }

    public static function construire(Projet $projet, ?int $partie = null): array
    {
        $projet->load('sections');
        $parties = [];
        foreach (Plan::PARTIES as $n => $p) {
            if ($partie && $n !== $partie) {
                continue;
            }
            $sections = [];
            foreach ($p['sections'] as $code) {
                if (! Plan::sectionActive($projet, $code)) {
                    continue;
                }
                $schema = Schema::pour($projet, $code);
                $donnees = Schema::nettoyer($schema, $projet->sections->firstWhere('code', $code)?->donnees ?? []);
                $sections[] = ['code' => $code, 'titre' => $schema['titre'], 'champs' => $schema['champs'], 'donnees' => $donnees];
            }
            $parties[] = ['numero' => $n, 'titre' => $p['titre'], 'sections' => $sections];
        }
        $p1 = $projet->sections->firstWhere('code', 'p1_identification')?->donnees ?? [];
        $logo = null;
        if ($projet->logo && Storage::disk('local')->exists($projet->logo)) {
            $ext = pathinfo($projet->logo, PATHINFO_EXTENSION);
            $mime = array_flip(LogoController::TYPES)[$ext] ?? 'image/png';
            $logo = 'data:'.$mime.';base64,'.base64_encode(Storage::disk('local')->get($projet->logo));
        }
        return [
            'projet' => [
                'nom' => $projet->nom,
                'entreprise' => ($p1['raison_sociale'] ?? '') ?: $projet->nom,
                'secteur' => Contenus::secteur($projet->secteur)['libelle'] ?? $projet->secteur,
                'type_offre' => $projet->type_offre,
                'clientele' => $projet->clientele,
                'mix' => $projet->type_offre === 'produits' ? '4P' : ($projet->type_offre === 'services' ? '7P' : (count($projet->options_7p ?? []) ? '4P+' : '4P')),
                'mention_evidencia' => $projet->mention_evidencia,
                'date' => now('Africa/Algiers')->format('Y-m-d'),
                'auteur' => $projet->user->nomComplet(),
            ],
            'partie' => $partie,
            'logo' => $logo,
            'parties' => $parties,
        ];
    }
}
