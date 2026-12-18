<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\Projet;
use App\Support\Contenus;
use App\Support\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProjetController extends Controller
{
    public function accueil(Request $request)
    {
        if ($request->user()->estAdmin()) {
            return redirect()->route('admin.tableau');
        }
        $projets = $request->user()->projets()->with('sections')->latest('updated_at')->get();
        return view('projets.index', ['projets' => $projets, 'secteurs' => Contenus::secteurs()]);
    }

    public function store(Request $request)
    {
        $donnees = $this->valider($request);
        $projet = $request->user()->projets()->create($donnees);
        Journal::noter('projet_cree', '#'.$projet->id);
        return redirect()->route('projets.show', $projet)->with('succes', 'Projet créé. Commencez par la partie 1.');
    }

    public function show(Request $request, Projet $projet)
    {
        Gate::authorize('voir', $projet);
        $projet->load('sections', 'user');
        return view('projets.show', [
            'projet' => $projet,
            'secteur' => Contenus::secteur($projet->secteur),
            'secteurs' => Contenus::secteurs(),
            'navigation' => SectionController::navigation($projet),
            'lectureSeule' => ! Gate::allows('modifier', $projet),
        ]);
    }

    public function update(Request $request, Projet $projet)
    {
        Gate::authorize('modifier', $projet);
        $donnees = $this->valider($request);
        $donnees['mention_evidencia'] = $request->boolean('mention_evidencia');
        $projet->update($donnees);
        Journal::noter('projet_modifie', '#'.$projet->id);
        return back()->with('succes', 'Réglages du projet enregistrés. Les exemples, le vocabulaire et le mix sont adaptés.');
    }

    public function dupliquer(Request $request, Projet $projet)
    {
        Gate::authorize('modifier', $projet);
        $copie = DB::transaction(function () use ($projet) {
            $copie = $projet->replicate(['logo']);
            $copie->nom = mb_substr($projet->nom.' (copie)', 0, 150);
            $copie->save();
            if ($projet->logo && Storage::disk('local')->exists($projet->logo)) {
                $nouveau = 'logos/'.$copie->id.'/'.basename($projet->logo);
                Storage::disk('local')->copy($projet->logo, $nouveau);
                $copie->update(['logo' => $nouveau]);
            }
            foreach ($projet->sections as $section) {
                $copie->sections()->create($section->only(['code', 'donnees', 'completude']));
            }
            return $copie;
        });
        Journal::noter('projet_duplique', '#'.$projet->id.' → #'.$copie->id);
        return redirect()->route('accueil')->with('succes', 'Projet dupliqué.');
    }

    public function destroy(Projet $projet)
    {
        Gate::authorize('supprimer', $projet);
        $projet->delete();
        Journal::noter('projet_supprime', '#'.$projet->id);
        return redirect()->route('accueil')->with('succes', 'Projet supprimé.');
    }

    private function valider(Request $request): array
    {
        $donnees = $request->validate([
            'nom' => ['required', 'string', 'max:150'],
            'secteur' => ['required', Rule::in(array_column(Contenus::secteurs(), 'code'))],
            'type_offre' => ['required', Rule::in(array_keys(Plan::TYPES_OFFRE))],
            'clientele' => ['required', Rule::in(array_keys(Plan::CLIENTELES))],
            'options_7p' => ['nullable', 'array'],
            'options_7p.*' => [Rule::in(Plan::SECTIONS_7P)],
        ], [], ['nom' => 'nom du projet', 'type_offre' => 'type d\'offre', 'clientele' => 'clientèle']);
        $donnees['famille'] = Contenus::secteur($donnees['secteur'])['famille'];
        $donnees['options_7p'] = $donnees['type_offre'] === 'mixte' ? array_values($donnees['options_7p'] ?? []) : null;
        return $donnees;
    }
}
