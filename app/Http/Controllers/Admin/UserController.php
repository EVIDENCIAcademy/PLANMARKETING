<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\SessionFormation;
use App\Models\User;
use App\Support\MotDePasse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $requete = User::query()->with('sessionFormation')->withCount('projets');
        if ($s = $request->integer('session')) {
            $requete->where('session_formation_id', $s);
        }
        if ($q = trim((string) $request->input('q'))) {
            $requete->where(fn ($w) => $w->where('identifiant', 'like', "%$q%")
                ->orWhere('nom', 'like', "%$q%")->orWhere('prenom', 'like', "%$q%")
                ->orWhere('entreprise', 'like', "%$q%"));
        }
        $users = $requete->orderBy('role')->orderBy('nom')->paginate(50)->withQueryString();
        $sessions = SessionFormation::orderByDesc('id')->get();
        return view('admin.users.index', compact('users', 'sessions'));
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['role' => User::ROLE_MANAGER, 'actif' => true]), 'sessions' => SessionFormation::orderByDesc('id')->get()]);
    }

    public function store(Request $request)
    {
        $donnees = $this->valider($request);
        $mdp = MotDePasse::generer();
        $user = User::create($donnees + ['password' => $mdp, 'doit_changer_mdp' => true]);
        Journal::noter('compte_cree', $user->identifiant);
        $this->memoriserIdentifiants([[$user->identifiant, $user->nomComplet(), $user->entreprise, $mdp]]);
        return redirect()->route('admin.identifiants');
    }

    public function edit(User $user)
    {
        return view('admin.users.form', ['user' => $user, 'sessions' => SessionFormation::orderByDesc('id')->get()]);
    }

    public function update(Request $request, User $user)
    {
        $donnees = $this->valider($request, $user);
        if ($user->id === $request->user()->id) {
            // Un administrateur ne peut ni se rétrograder ni se désactiver lui-même.
            $donnees['role'] = $user->role;
            $donnees['actif'] = true;
        }
        $user->update($donnees);
        Journal::noter('compte_modifie', $user->identifiant);
        return redirect()->route('admin.users.index')->with('succes', 'Compte mis à jour.');
    }

    public function basculer(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, 'Vous ne pouvez pas désactiver votre propre compte.');
        $user->update(['actif' => ! $user->actif]);
        Journal::noter($user->actif ? 'compte_active' : 'compte_desactive', $user->identifiant);
        return back()->with('succes', $user->actif ? 'Compte réactivé.' : 'Compte désactivé.');
    }

    public function reinitialiser(User $user)
    {
        $mdp = MotDePasse::generer();
        $user->forceFill(['password' => $mdp, 'doit_changer_mdp' => true])->save();
        Journal::noter('mot_de_passe_reinitialise', $user->identifiant);
        $this->memoriserIdentifiants([[$user->identifiant, $user->nomComplet(), $user->entreprise, $mdp]]);
        return redirect()->route('admin.identifiants');
    }

    private function valider(Request $request, ?User $user = null): array
    {
        $request->merge(['identifiant' => Str::lower(trim((string) $request->input('identifiant')))]);
        $donnees = $request->validate([
            'identifiant' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'identifiant')->ignore($user?->id)],
            'nom' => ['required', 'string', 'max:100'],
            'prenom' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:190'],
            'entreprise' => ['nullable', 'string', 'max:150'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_MANAGER])],
            'session_formation_id' => ['nullable', 'exists:sessions_formation,id'],
            'acces_jusqu_au' => ['nullable', 'date'],
        ], ['identifiant.regex' => 'L\'identifiant ne peut contenir que des lettres minuscules sans accent, des chiffres, des points, des tirets et des tirets bas.'],
        ['identifiant' => 'identifiant', 'prenom' => 'prénom', 'session_formation_id' => 'session', 'acces_jusqu_au' => 'fin d\'accès']);
        $donnees['actif'] = $request->has('actif') ? $request->boolean('actif') : ($user?->actif ?? true);
        return $donnees;
    }

    /** Les mots de passe en clair ne sont jamais stockés en base : uniquement en session, le temps de les remettre. */
    private function memoriserIdentifiants(array $lignes): void
    {
        session()->put('identifiants', $lignes);
    }
}
