<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConnexionTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_visiteur_est_renvoye_vers_la_connexion(): void
    {
        $this->get('/')->assertRedirect('/connexion');
        $this->get('/admin')->assertRedirect('/connexion');
    }

    public function test_connexion_par_identifiant(): void
    {
        $u = User::factory()->create(['identifiant' => 'm.benali']);
        $this->post('/connexion', ['identifiant' => 'M.Benali ', 'password' => 'MotDePasse2027'])->assertRedirect('/');
        $this->assertAuthenticatedAs($u);
        $this->assertNotNull($u->fresh()->derniere_connexion);
    }

    public function test_mauvais_mot_de_passe_refuse(): void
    {
        User::factory()->create(['identifiant' => 'm.benali']);
        $this->post('/connexion', ['identifiant' => 'm.benali', 'password' => 'faux'])->assertSessionHasErrors('identifiant');
        $this->assertGuest();
    }

    public function test_blocage_apres_cinq_echecs(): void
    {
        User::factory()->create(['identifiant' => 'm.benali']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/connexion', ['identifiant' => 'm.benali', 'password' => 'faux']);
        }
        // Même le bon mot de passe est refusé pendant le blocage.
        $r = $this->post('/connexion', ['identifiant' => 'm.benali', 'password' => 'MotDePasse2027']);
        $r->assertSessionHasErrors('identifiant');
        $this->assertStringContainsString('Trop de tentatives', session('errors')->first('identifiant'));
        $this->assertGuest();
    }

    public function test_compte_desactive_ou_expire_refuse(): void
    {
        User::factory()->create(['identifiant' => 'inactif', 'actif' => false]);
        User::factory()->create(['identifiant' => 'expire', 'acces_jusqu_au' => now()->subDay()]);
        foreach (['inactif', 'expire'] as $id) {
            $this->post('/connexion', ['identifiant' => $id, 'password' => 'MotDePasse2027'])->assertSessionHasErrors('identifiant');
            $this->assertGuest();
        }
    }

    public function test_compte_desactive_en_cours_de_session_est_deconnecte(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->get('/')->assertOk();
        $u->update(['actif' => false]);
        $this->actingAs($u)->get('/')->assertRedirect('/connexion');
    }

    public function test_changement_de_mot_de_passe_impose_a_la_premiere_connexion(): void
    {
        $u = User::factory()->create(['doit_changer_mdp' => true]);
        $this->actingAs($u)->get('/')->assertRedirect('/mot-de-passe');
        $this->actingAs($u)->put('/mot-de-passe', ['actuel' => 'MotDePasse2027', 'nouveau' => 'court1', 'nouveau_confirmation' => 'court1'])->assertSessionHasErrors('nouveau');
        $this->actingAs($u)->put('/mot-de-passe', ['actuel' => 'MotDePasse2027', 'nouveau' => 'NouveauSecret42', 'nouveau_confirmation' => 'NouveauSecret42'])->assertRedirect('/');
        $this->assertFalse($u->fresh()->doit_changer_mdp);
        $this->actingAs($u->fresh())->get('/')->assertOk();
    }

    public function test_pas_d_inscription_publique(): void
    {
        $this->get('/inscription')->assertNotFound();
        $this->get('/register')->assertNotFound();
    }
}
