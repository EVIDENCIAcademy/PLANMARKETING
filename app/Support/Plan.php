<?php

namespace App\Support;

use App\Models\Projet;

/**
 * Structure du plan marketing : 5 parties, 21 sections.
 */
class Plan
{
    public const PARTIES = [
        1 => ['titre' => 'Identification de l\'entreprise', 'sections' => ['p1_identification']],
        2 => ['titre' => 'Analyse de l\'activité marketing', 'sections' => ['p2_swot', 'p2_cycle_vie', 'p2_porter', 'p2_pestel']],
        3 => ['titre' => 'Stratégie marketing', 'sections' => ['p3_personas', 'p3_segmentation', 'p3_ciblage', 'p3_positionnement']],
        4 => ['titre' => 'Mix marketing', 'sections' => ['p4_produit', 'p4_prix', 'p4_communication', 'p4_distribution', 'p4_personnel', 'p4_processus', 'p4_preuve']],
        5 => ['titre' => 'Analyse et contrôle', 'sections' => ['p5_smart', 'p5_kpi', 'p5_budget', 'p5_plan_action', 'p5_correctifs']],
    ];

    /** Sections propres aux services (7P). */
    public const SECTIONS_7P = ['p4_personnel', 'p4_processus', 'p4_preuve'];

    public const TYPES_OFFRE = ['produits' => 'Produits', 'services' => 'Services', 'mixte' => 'Produits et services'];

    public const CLIENTELES = ['b2b' => 'Entreprises (B2B)', 'b2c' => 'Particuliers (B2C)', 'les_deux' => 'Les deux'];

    /** @return string[] */
    public static function sectionsApplicables(Projet $projet): array
    {
        $codes = [];
        foreach (self::PARTIES as $partie) {
            foreach ($partie['sections'] as $code) {
                if (in_array($code, self::SECTIONS_7P, true) && ! self::sectionActive($projet, $code)) {
                    continue;
                }
                $codes[] = $code;
            }
        }
        return $codes;
    }

    public static function sectionActive(Projet $projet, string $code): bool
    {
        if (! in_array($code, self::SECTIONS_7P, true)) {
            return true;
        }
        return match ($projet->type_offre) {
            'services' => true,
            'mixte' => in_array($code, $projet->options_7p ?? [], true),
            default => false,
        };
    }
}
