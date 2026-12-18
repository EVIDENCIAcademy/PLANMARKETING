<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\MotDePasse;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Crée le premier compte administrateur s'il n'existe aucun administrateur. */
    public function run(): void
    {
        if (filter_var(env('DONNEES_DEMO', true), FILTER_VALIDATE_BOOL)) {
            $this->call(DemoSeeder::class);
        }
        if (User::where('role', User::ROLE_ADMIN)->exists()) {
            $this->command?->info('Un administrateur existe déjà.');
            return;
        }
        $identifiant = env('ADMIN_IDENTIFIANT', 'admin');
        $mdp = env('ADMIN_MOT_DE_PASSE') ?: MotDePasse::generer(12);
        User::create([
            'identifiant' => $identifiant,
            'nom' => 'EVIDENCIA',
            'prenom' => 'Administrateur',
            'role' => User::ROLE_ADMIN,
            'actif' => true,
            'doit_changer_mdp' => true,
            'password' => $mdp,
        ]);
        $this->command?->info("Administrateur créé : $identifiant / $mdp (à changer à la première connexion)");
    }
}
