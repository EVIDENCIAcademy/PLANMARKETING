@extends('layouts.app', ['titre' => 'Projets'])
@section('contenu')
<h1 class="mb-6 text-2xl font-extrabold">Tous les projets</h1>
<div class="carte overflow-x-auto p-0">
    <table class="tableau">
        <thead><tr><th>Projet</th><th>Manager</th><th>Session</th><th>Secteur</th><th>Avancement</th><th>Mis à jour</th></tr></thead>
        <tbody>
            @forelse ($projets as $p)
                <tr>
                    <td><a href="{{ route('projets.show', $p) }}" class="lien">{{ $p->nom }}</a></td>
                    <td>{{ $p->user->nomComplet() }} <span class="text-slate-400">({{ $p->user->identifiant }})</span></td>
                    <td>{{ $p->user->sessionFormation?->nom ?? '—' }}</td>
                    <td>{{ \App\Support\Contenus::secteur($p->secteur)['libelle'] ?? $p->secteur }}</td>
                    <td>{{ $p->avancement() }} %</td>
                    <td>{{ $p->updated_at->timezone('Africa/Algiers')->format('d/m/Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-slate-500">Aucun projet pour l'instant.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $projets->links() }}</div>
@endsection
