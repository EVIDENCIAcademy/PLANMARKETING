<?php

namespace Tests\Feature;

use App\Models\Projet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PlanTest extends TestCase
{
    use RefreshDatabase;

    private function projet(User $u, array $attrs = []): Projet
    {
        return $u->projets()->create(array_merge(['nom' => 'Plan', 'secteur' => 'agroalimentaire', 'famille' => 'industrie', 'type_offre' => 'produits', 'clientele' => 'b2c'], $attrs));
    }

    public function test_toutes_les_sections_s_affichent(): void
    {
        $m = User::factory()->create();
        foreach ([['type_offre' => 'produits'], ['type_offre' => 'services', 'secteur' => 'conseil', 'famille' => 'services-entreprises', 'clientele' => 'b2b']] as $a) {
            $p = $this->projet($m, $a);
            foreach (\App\Support\Plan::sectionsApplicables($p) as $code) {
                $this->actingAs($m)->get("/projets/{$p->id}/sections/{$code}")->assertOk();
            }
        }
    }

    public function test_4p_pour_produits_et_7p_pour_services(): void
    {
        $m = User::factory()->create();
        $ind = $this->projet($m);
        $srv = $this->projet($m, ['secteur' => 'conseil', 'famille' => 'services-entreprises', 'type_offre' => 'services', 'clientele' => 'b2b']);
        $this->actingAs($m)->get("/projets/{$ind->id}/sections/p4_personnel")->assertNotFound();
        $this->actingAs($m)->get("/projets/{$srv->id}/sections/p4_personnel")->assertOk();
        $this->assertNotContains('p4_preuve', \App\Support\Plan::sectionsApplicables($ind));
        $this->assertContains('p4_preuve', \App\Support\Plan::sectionsApplicables($srv));
    }

    public function test_vocabulaire_et_exemple_differents_selon_le_secteur(): void
    {
        $m = User::factory()->create();
        $ind = $this->projet($m);
        $srv = $this->projet($m, ['secteur' => 'conseil', 'famille' => 'services-entreprises', 'type_offre' => 'services', 'clientele' => 'b2b']);
        $a = $this->actingAs($m)->get("/projets/{$ind->id}/sections/p4_produit")->getContent();
        $b = $this->actingAs($m)->get("/projets/{$srv->id}/sections/p4_produit")->getContent();
        $casA = \App\Support\Cas::pour('industrie')['entreprise']['nom'];
        $casB = \App\Support\Cas::pour('services-entreprises')['entreprise']['nom'];
        $this->assertStringContainsString(e($casA), $a);
        $this->assertStringNotContainsString(e($casA), $b);
        $this->assertStringContainsString(e($casB), $b);
        $this->assertNotSame(strip_tags($a), strip_tags($b));
    }

    public function test_enregistrement_automatique_versionne_et_nettoye(): void
    {
        $m = User::factory()->create();
        $p = $this->projet($m);
        $url = "/projets/{$p->id}/sections/p2_swot";
        $r = $this->actingAs($m)->putJson($url, ['donnees' => ['forces' => ['Qualité', 'Prix', 'Réseau'], 'intrus' => 'x'], 'version' => 0]);
        $r->assertOk()->assertJsonPath('version', 1);
        $this->assertGreaterThan(0, $r->json('completude'));
        $this->assertLessThan(100, $r->json('completude'));
        $this->assertArrayNotHasKey('intrus', $p->sections()->first()->donnees);
        // Ancienne version : conflit, rien n'est écrasé.
        $this->actingAs($m)->putJson($url, ['donnees' => ['forces' => ['Autre']], 'version' => 0])->assertStatus(409);
        $this->assertSame(['Qualité', 'Prix', 'Réseau'], $p->sections()->first()->donnees['forces']);
        $this->actingAs($m)->putJson($url, ['donnees' => 'pas un tableau', 'version' => 1])->assertStatus(422);
    }

    public function test_un_autre_manager_ne_peut_ni_lire_ni_ecrire_ni_exporter(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $p = $this->projet($a);
        $this->actingAs($b)->get("/projets/{$p->id}/sections/p2_swot")->assertForbidden();
        $this->actingAs($b)->putJson("/projets/{$p->id}/sections/p2_swot", ['donnees' => [], 'version' => 0])->assertForbidden();
        $this->actingAs($b)->getJson("/projets/{$p->id}/export")->assertForbidden();
        $this->actingAs($b)->get("/projets/{$p->id}/logo")->assertForbidden();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get("/projets/{$p->id}/sections/p2_swot")->assertOk()->assertSee('lecture seule');
        $this->actingAs($admin)->putJson("/projets/{$p->id}/sections/p2_swot", ['donnees' => [], 'version' => 0])->assertForbidden();
    }

    public function test_logo_valide_et_fichiers_refuses(): void
    {
        Storage::fake('local');
        $m = User::factory()->create();
        $p = $this->projet($m);
        $url = "/projets/{$p->id}/logo";

        $this->actingAs($m)->post($url, ['logo' => UploadedFile::fake()->image('logo.png', 120, 60)])->assertSessionHasNoErrors();
        $this->assertNotNull($p->fresh()->logo);
        $this->actingAs($m)->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->actingAs($m)->post($url, ['logo' => UploadedFile::fake()->createWithContent('logo.png', '<?php echo 1;')])->assertSessionHasErrors('logo');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script><rect width="5" height="5"/></svg>';
        $this->actingAs($m)->post($url, ['logo' => UploadedFile::fake()->createWithContent('logo.svg', $svg)])->assertSessionHasErrors('logo');
        $this->actingAs($m)->post($url, ['logo' => UploadedFile::fake()->create('gros.png', 3000, 'image/png')])->assertSessionHasErrors('logo');
        $ok = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="5" height="5" fill="#2C6FB7"/></svg>';
        $this->actingAs($m)->post($url, ['logo' => UploadedFile::fake()->createWithContent('logo.svg', $ok)])->assertSessionHasNoErrors();
        $this->assertStringEndsWith('.svg', $p->fresh()->logo);
    }

    public function test_export_complet_et_par_partie(): void
    {
        $m = User::factory()->create();
        $p = $this->projet($m, ['nom' => 'Plan Sim']);
        $p->sections()->create(['code' => 'p2_swot', 'donnees' => ['forces' => ['Qualité']], 'completude' => 10]);
        $tout = $this->actingAs($m)->getJson("/projets/{$p->id}/export")->assertOk();
        $this->assertCount(5, $tout->json('parties'));
        $this->assertSame('4P', $tout->json('projet.mix'));
        for ($n = 1; $n <= 5; $n++) {
            $r = $this->actingAs($m)->getJson("/projets/{$p->id}/export?partie={$n}")->assertOk();
            $this->assertCount(1, $r->json('parties'));
            $this->assertSame($n, $r->json('parties.0.numero'));
        }
        $this->actingAs($m)->getJson("/projets/{$p->id}/export?partie=9")->assertNotFound();
    }

    public function test_aucun_mot_variable_non_remplace(): void
    {
        $m = User::factory()->create();
        foreach (\App\Support\Contenus::secteurs() as $sec) {
            foreach (array_keys(\App\Support\Plan::TYPES_OFFRE) as $type) {
                foreach (['b2b', 'b2c'] as $cl) {
                    $p = $this->projet($m, ['secteur' => $sec['code'], 'famille' => $sec['famille'], 'type_offre' => $type, 'clientele' => $cl, 'options_7p' => \App\Support\Plan::SECTIONS_7P]);
                    foreach (\App\Support\Plan::sectionsApplicables($p) as $code) {
                        $json = json_encode(\App\Support\Schema::pour($p, $code), JSON_UNESCAPED_UNICODE);
                        $this->assertDoesNotMatchRegularExpression('/\{[a-zA-Z_]+\}/', $json, "$code / {$sec['code']} / $type");
                    }
                }
            }
        }
    }
}
