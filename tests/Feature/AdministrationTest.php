<?php

namespace Tests\Feature;

use App\Models\SessionFormation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_manager_n_accede_pas_a_l_administration(): void
    {
        $m = User::factory()->create();
        foreach (['/admin', '/admin/comptes', '/admin/sessions', '/admin/import', '/admin/projets'] as $url) {
            $this->actingAs($m)->get($url)->assertForbidden();
        }
    }

    public function test_creer_une_session_et_importer_20_managers_par_csv(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post('/admin/sessions', ['nom' => 'Promo Marketing — Mars 2027', 'date_debut' => '2027-03-01', 'date_fin' => '2027-03-31'])->assertRedirect();
        $session = SessionFormation::firstOrFail();

        $csv = "\xEF\xBB\xBFidentifiant;nom;prenom;entreprise;email\n";
        for ($i = 1; $i <= 20; $i++) {
            $csv .= ($i === 20 ? '' : "manager$i").";Nom$i;Prénom$i;Entreprise $i;m$i@exemple.dz\n";
        }
        $fichier = UploadedFile::fake()->createWithContent('managers.csv', $csv);
        $this->actingAs($admin)->post('/admin/import', ['session_formation_id' => $session->id, 'fichier' => $fichier])
            ->assertRedirect('/admin/identifiants');

        $this->assertSame(20, User::where('session_formation_id', $session->id)->count());
        $this->assertTrue(User::where('identifiant', 'p.nom20')->exists(), 'identifiant construit à partir de prénom.nom');

        $remis = session('identifiants');
        $this->assertCount(20, $remis);
        [$identifiant, , , $mdp] = $remis[0];
        $u = User::where('identifiant', $identifiant)->first();
        $this->assertTrue(Hash::check($mdp, $u->password));
        $this->assertTrue($u->doit_changer_mdp);
        $this->assertNotSame($mdp, $u->password, 'jamais stocké en clair');

        $csvRemis = $this->actingAs($admin)->get('/admin/identifiants.csv');
        $csvRemis->assertOk();
        $this->assertStringContainsString($identifiant, $csvRemis->getContent());

        $this->actingAs($admin)->post('/admin/identifiants/oublier');
        $this->assertNull(session('identifiants'));
    }

    public function test_import_tout_ou_rien_avec_erreurs_par_ligne(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['identifiant' => 'deja.la']);
        $session = SessionFormation::create(['nom' => 'Test']);
        $csv = "identifiant,nom,prenom,email\nok.un,Un,Alpha,\ndeja.la,Deux,Beta,\nok.trois,,Gamma,\nok.quatre,Quatre,Delta,pas-un-email\nok.un,Cinq,Epsilon,\n";
        $fichier = UploadedFile::fake()->createWithContent('m.csv', $csv);
        $this->actingAs($admin)->post('/admin/import', ['session_formation_id' => $session->id, 'fichier' => $fichier])
            ->assertSessionHas('erreurs_import', fn ($e) => isset($e[3], $e[4], $e[5], $e[6]) && count($e) === 4);
        $this->assertSame(0, User::where('session_formation_id', $session->id)->count());
    }

    public function test_creer_desactiver_et_reinitialiser_un_compte(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post('/admin/comptes', ['identifiant' => 'S.Haddad', 'nom' => 'Haddad', 'prenom' => 'Samia', 'role' => 'manager'])
            ->assertRedirect('/admin/identifiants');
        $u = User::where('identifiant', 's.haddad')->firstOrFail();
        $this->assertTrue($u->doit_changer_mdp);

        $this->actingAs($admin)->post("/admin/comptes/{$u->id}/basculer");
        $this->assertFalse($u->fresh()->actif);

        $ancien = $u->fresh()->password;
        $u->forceFill(['doit_changer_mdp' => false])->save();
        $this->actingAs($admin)->post("/admin/comptes/{$u->id}/reinitialiser")->assertRedirect('/admin/identifiants');
        $this->assertNotSame($ancien, $u->fresh()->password);
        $this->assertTrue($u->fresh()->doit_changer_mdp);
    }

    public function test_un_admin_ne_peut_pas_se_desactiver_ni_se_retrograder(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post("/admin/comptes/{$admin->id}/basculer")->assertStatus(422);
        $this->actingAs($admin)->put("/admin/comptes/{$admin->id}", ['identifiant' => $admin->identifiant, 'nom' => 'X', 'prenom' => 'Y', 'role' => 'manager', 'actif' => '0']);
        $this->assertTrue($admin->fresh()->estAdmin());
        $this->assertTrue($admin->fresh()->actif);
    }
}
