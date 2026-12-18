<?php

namespace Tests\Unit;

use App\Models\Projet;
use App\Support\MotDePasse;
use App\Support\Plan;
use PHPUnit\Framework\TestCase;

class OutilsTest extends TestCase
{
    public function test_mot_de_passe_genere_lisible_et_robuste(): void
    {
        for ($i = 0; $i < 50; $i++) {
            $m = MotDePasse::generer();
            $this->assertSame(10, strlen($m));
            $this->assertMatchesRegularExpression('/[A-Z]/', $m);
            $this->assertMatchesRegularExpression('/[2-9]/', $m);
            $this->assertDoesNotMatchRegularExpression('/[0O1lI]/', $m);
        }
    }

    public function test_sections_4p_7p_selon_le_type_d_offre(): void
    {
        $produits = new Projet(['type_offre' => 'produits']);
        $services = new Projet(['type_offre' => 'services']);
        $mixte = new Projet(['type_offre' => 'mixte', 'options_7p' => ['p4_processus']]);
        $this->assertCount(18, Plan::sectionsApplicables($produits));
        $this->assertCount(21, Plan::sectionsApplicables($services));
        $this->assertContains('p4_processus', Plan::sectionsApplicables($mixte));
        $this->assertNotContains('p4_personnel', Plan::sectionsApplicables($mixte));
    }
}
