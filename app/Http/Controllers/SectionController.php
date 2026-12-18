<?php

namespace App\Http\Controllers;

use App\Models\Projet;
use App\Models\Section;
use App\Support\Cas;
use App\Support\Contenus;
use App\Support\Plan;
use App\Support\Resume;
use App\Support\Schema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SectionController extends Controller
{
    public function show(Request $request, Projet $projet, string $code)
    {
        Gate::authorize('voir', $projet);
        abort_unless(in_array($code, Plan::sectionsApplicables($projet), true), 404);
        $projet->load('sections');

        $schema = Schema::pour($projet, $code);
        $section = $projet->sections->firstWhere('code', $code);
        $donnees = Schema::nettoyer($schema, $section?->donnees ?? []);
        [$completude, $manquants] = Schema::completude($schema, $donnees);
        $vocab = Schema::vocabulaire($projet);

        $aide = Schema::appliquer(Contenus::lire('aide.json')['sections'][$code] ?? [], $vocab);
        $aide['questions'] = $aide['questions'][$projet->famille] ?? [];

        $rappels = [];
        foreach ($aide['rappels'] ?? [] as $r) {
            $autre = $projet->sections->firstWhere('code', $r['section']);
            $schemaAutre = Schema::pour($projet, $r['section']);
            $champ = collect($schemaAutre['champs'] ?? [])->firstWhere('cle', $r['champ']);
            if (! $champ) {
                continue;
            }
            $lignes = Resume::lignes($champ, $autre?->donnees[$r['champ']] ?? null);
            $rappels[] = ['libelle' => $r['libelle'], 'lignes' => $lignes, 'lien' => route('sections.show', [$projet, $r['section']])];
        }

        $exemple = Cas::section($projet->famille, $code);
        $cas = Cas::pour($projet->famille)['entreprise'];

        // Données de reprise (ex. les offres de la partie 1 dans le cycle de vie).
        $offres = collect($projet->sections->firstWhere('code', 'p1_identification')?->donnees['offres'] ?? [])->pluck('nom')->filter()->values()->all();

        $applicables = Plan::sectionsApplicables($projet);
        $i = array_search($code, $applicables, true);

        return view('sections.show', [
            'projet' => $projet,
            'code' => $code,
            'schema' => $schema,
            'donnees' => $donnees,
            'version' => $section?->version ?? 0,
            'completude' => $completude,
            'manquants' => $manquants,
            'aide' => $aide,
            'rappels' => $rappels,
            'exemple' => $exemple,
            'cas' => $cas,
            'offres' => $offres,
            'kpiSuggeres' => Contenus::lire('kpi.json')['familles'][$projet->famille] ?? [],
            'navigation' => self::navigation($projet),
            'precedent' => $i > 0 ? $applicables[$i - 1] : null,
            'suivant' => $i < count($applicables) - 1 ? $applicables[$i + 1] : null,
            'lectureSeule' => ! Gate::allows('modifier', $projet),
        ]);
    }

    public function save(Request $request, Projet $projet, string $code)
    {
        Gate::authorize('modifier', $projet);
        abort_unless(in_array($code, Plan::sectionsApplicables($projet), true), 404);
        $request->validate(['donnees' => ['present', 'array'], 'version' => ['required', 'integer', 'min:0']]);

        $schema = Schema::pour($projet, $code);
        $section = $projet->sections()->firstOrNew(['code' => $code]);
        if ((int) $section->version !== $request->integer('version')) {
            return response()->json(['message' => 'Cette section a été modifiée dans un autre onglet ou sur un autre appareil. Rechargez la page pour récupérer la dernière version.', 'version' => $section->version], 409);
        }
        $donnees = Schema::nettoyer($schema, $request->input('donnees'));
        if (strlen(json_encode($donnees)) > 200000) {
            return response()->json(['message' => 'Contenu trop volumineux.'], 422);
        }
        [$completude, $manquants] = Schema::completude($schema, $donnees);
        $section->fill(['donnees' => $donnees, 'completude' => $completude, 'version' => $section->version + 1])->save();
        $projet->touch();

        return response()->json([
            'version' => $section->version,
            'completude' => $completude,
            'manquants' => $manquants,
            'avancement' => $projet->load('sections')->avancement(),
            'parties' => collect(self::navigation($projet))->map(fn ($p) => $p['avancement'])->all(),
        ]);
    }

    /** Parties, sections applicables et avancement. */
    public static function navigation(Projet $projet): array
    {
        $parCode = $projet->sections->pluck('completude', 'code');
        $vocab = Schema::vocabulaire($projet);
        $nav = [];
        foreach (Plan::PARTIES as $n => $partie) {
            $sections = [];
            foreach ($partie['sections'] as $code) {
                if (! Plan::sectionActive($projet, $code)) {
                    continue;
                }
                $sections[] = ['code' => $code, 'titre' => Schema::appliquer(Schema::brut($code)['titre'], $vocab), 'completude' => (int) ($parCode[$code] ?? 0)];
            }
            $nav[$n] = ['titre' => $partie['titre'], 'sections' => $sections, 'avancement' => (int) round(collect($sections)->avg('completude'))];
        }
        return $nav;
    }
}
