<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\SessionFormation;
use Illuminate\Http\Request;

class SessionFormationController extends Controller
{
    public function index()
    {
        $sessions = SessionFormation::withCount('managers')->orderByDesc('date_debut')->orderByDesc('id')->get();
        return view('admin.sessions.index', compact('sessions'));
    }

    public function store(Request $request)
    {
        $session = SessionFormation::create($this->valider($request));
        Journal::noter('session_creee', $session->nom);
        return redirect()->route('admin.sessions.show', $session)->with('succes', 'Session de formation créée.');
    }

    public function show(SessionFormation $session)
    {
        $managers = $session->managers()->withCount('projets')->orderBy('nom')->get();
        return view('admin.sessions.show', compact('session', 'managers'));
    }

    public function update(Request $request, SessionFormation $session)
    {
        $session->update($this->valider($request) + ['active' => $request->boolean('active')]);
        Journal::noter('session_modifiee', $session->nom);
        return back()->with('succes', 'Session mise à jour.');
    }

    private function valider(Request $request): array
    {
        return $request->validate([
            'nom' => ['required', 'string', 'max:150'],
            'date_debut' => ['nullable', 'date'],
            'date_fin' => ['nullable', 'date', 'after_or_equal:date_debut'],
        ], [], ['nom' => 'nom de la session', 'date_debut' => 'date de début', 'date_fin' => 'date de fin']);
    }
}
