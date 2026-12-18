<?php

namespace Tests\Feature;

use App\Models\Projet;
use App\Models\SessionFormation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConfidentialiteTest extends TestCase
{
    use RefreshDatabase;

    private function projetPour(User $u, string $nom): Projet
    {
        return $u->projets()->create(['nom' => $nom, 'secteur' => 'agroalimentaire', 'famille' => 'industrie', 'type_offre' => 'produits', 'clientele' => 'b2c']);
    }

    public function test_chaque_manager_ne_voit_que_ses_projets_meme_dans_la_meme_session(): void
    {
        $session = SessionFormation::create(['nom' => 'Promo']);
        $a = User::factory()->create(['session_formation_id' => $session->id]);
        $b = User::factory()->create(['session_formation_id' => $session->id]);
        $pa = $this->projetPour($a, 'Plan secret de A');
        $pb = $this->projetPour($b, 'Plan secret de B');

        $this->actingAs($a)->get('/')->assertSee('Plan secret de A')->assertDontSee('Plan secret de B');
        $this->actingAs($a)->get("/projets/{$pb->id}")->assertForbidden();
        $this->actingAs($a)->post("/projets/{$pb->id}/dupliquer")->assertForbidden();
        $this->actingAs($a)->delete("/projets/{$pb->id}")->assertForbidden();
        $this->assertNotSoftDeleted($pb);
        $this->actingAs($a)->get("/projets/{$pa->id}")->assertOk();
    }

    public function test_l_admin_voit_tous_les_projets_en_lecture(): void
    {
        $admin = User::factory()->admin()->create();
        $m = User::factory()->create();
        $p = $this->projetPour($m, 'Plan du manager');
        $this->actingAs($admin)->get('/admin/projets')->assertSee('Plan du manager');
        $this->actingAs($admin)->get("/projets/{$p->id}")->assertOk()->assertSee('lecture seule');
        $this->actingAs($admin)->delete("/projets/{$p->id}")->assertForbidden();
    }

    public function test_creer_et_dupliquer_un_projet(): void
    {
        $m = User::factory()->create();
        $this->actingAs($m)->post('/projets', ['nom' => 'Clinique 2027', 'secteur' => 'sante', 'type_offre' => 'mixte', 'clientele' => 'b2c', 'options_7p' => ['p4_personnel']])->assertRedirect();
        $p = Projet::firstOrFail();
        $this->assertSame('services-particuliers', $p->famille);
        $this->assertSame(['p4_personnel'], $p->options_7p);
        $p->sections()->create(['code' => 'p2_swot', 'donnees' => ['forces' => ['Équipe']], 'completude' => 50]);
        $this->actingAs($m)->post("/projets/{$p->id}/dupliquer")->assertRedirect('/');
        $copie = Projet::where('id', '!=', $p->id)->firstOrFail();
        $this->assertSame('Clinique 2027 (copie)', $copie->nom);
        $this->assertSame(['forces' => ['Équipe']], $copie->sections()->first()->donnees);
    }

    public function test_secteur_inconnu_refuse(): void
    {
        $m = User::factory()->create();
        $this->actingAs($m)->post('/projets', ['nom' => 'X', 'secteur' => 'inexistant', 'type_offre' => 'produits', 'clientele' => 'b2c'])->assertSessionHasErrors('secteur');
    }
}
