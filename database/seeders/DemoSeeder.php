<?php

namespace Database\Seeders;

use App\Models\Projet;
use App\Models\SessionFormation;
use App\Models\User;
use App\Support\Cas;
use App\Support\Contenus;
use App\Support\MotDePasse;
use App\Support\Plan;
use App\Support\Schema;
use Illuminate\Database\Seeder;

/** Charge les 4 entreprises fictives de démonstration, chacune dans le compte d'un manager de démonstration. */
class DemoSeeder extends Seeder
{
    public const COMPTES = [
        'industrie' => ['demo.industrie', 'Industrie', 'Démo'],
        'services-entreprises' => ['demo.services-entreprises', 'Services B2B', 'Démo'],
        'services-particuliers' => ['demo.services-particuliers', 'Services aux particuliers', 'Démo'],
        'commerce' => ['demo.commerce', 'Commerce', 'Démo'],
    ];

    public function run(): void
    {
        $session = SessionFormation::firstOrCreate(['nom' => 'Démonstration EVIDENCIA'], ['active' => true]);
        $mdp = env('DEMO_MOT_DE_PASSE') ?: MotDePasse::generer();
        foreach (self::COMPTES as $famille => [$identifiant, $nom, $prenom]) {
            $cas = Cas::pour($famille);
            $user = User::firstOrNew(['identifiant' => $identifiant]);
            if (! $user->exists) {
                $user->fill(['nom' => $nom, 'prenom' => $prenom, 'entreprise' => $cas['entreprise']['nom'], 'role' => User::ROLE_MANAGER, 'actif' => true, 'doit_changer_mdp' => false, 'session_formation_id' => $session->id, 'password' => $mdp])->save();
                $this->command?->info("Compte de démonstration : $identifiant / $mdp");
            }
            self::creerProjet($user, $famille);
        }
    }

    public static function creerProjet(User $user, string $famille): Projet
    {
        $cas = Cas::pour($famille);
        $e = $cas['entreprise'];
        $user->projets()->where('nom', 'Exemple — '.$e['nom'])->get()->each->forceDelete();
        $projet = $user->projets()->create([
            'nom' => 'Exemple — '.$e['nom'],
            'secteur' => $e['secteur'],
            'famille' => Contenus::secteur($e['secteur'])['famille'],
            'type_offre' => $e['type_offre'],
            'clientele' => $e['clientele'],
            'options_7p' => $e['type_offre'] === 'mixte' ? $e['options_7p'] : null,
            'mention_evidencia' => true,
        ]);
        foreach (Plan::sectionsApplicables($projet) as $code) {
            $schema = Schema::pour($projet, $code);
            $donnees = Schema::nettoyer($schema, $cas['sections'][$code] ?? []);
            [$completude] = Schema::completude($schema, $donnees);
            $projet->sections()->create(['code' => $code, 'donnees' => $donnees, 'completude' => $completude, 'version' => 1]);
        }
        return $projet;
    }
}
