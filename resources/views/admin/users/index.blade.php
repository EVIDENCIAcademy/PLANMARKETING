@extends('layouts.app', ['titre' => 'Comptes'])
@section('contenu')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <h1 class="text-2xl font-extrabold">Comptes</h1>
    <div class="flex gap-2"><a href="{{ route('admin.users.create') }}" class="btn-primaire">+ Créer un compte</a><a href="{{ route('admin.import') }}" class="btn-secondaire">Import CSV</a></div>
</div>
<form method="GET" class="mb-4 flex flex-wrap gap-3">
    <input name="q" value="{{ request('q') }}" class="champ max-w-xs" placeholder="Rechercher un nom, un identifiant…">
    <select name="session" class="champ max-w-xs">
        <option value="">Toutes les sessions</option>
        @foreach ($sessions as $s)<option value="{{ $s->id }}" @selected(request('session') == $s->id)>{{ $s->nom }}</option>@endforeach
    </select>
    <button class="btn-secondaire">Filtrer</button>
</form>
<div class="carte overflow-x-auto p-0">
    <table class="tableau">
        <thead><tr><th>Identifiant</th><th>Nom</th><th>Entreprise</th><th>Session</th><th>Rôle</th><th>Projets</th><th>État</th><th>Actions</th></tr></thead>
        <tbody>
            @foreach ($users as $u)
                <tr>
                    <td class="font-bold">{{ $u->identifiant }}</td>
                    <td>{{ $u->nomComplet() }}</td>
                    <td>{{ $u->entreprise ?? '—' }}</td>
                    <td>{{ $u->sessionFormation?->nom ?? '—' }}</td>
                    <td>{{ $u->estAdmin() ? 'Administrateur' : 'Manager' }}</td>
                    <td>{{ $u->projets_count }}</td>
                    <td>@if ($u->actif)<span class="text-emerald-700">Actif</span>@else<span class="text-red-700">Désactivé</span>@endif</td>
                    <td class="whitespace-nowrap">
                        <a href="{{ route('admin.users.edit', $u) }}" class="lien">Modifier</a>
                        @if ($u->id !== auth()->id())
                            <form method="POST" action="{{ route('admin.users.basculer', $u) }}" class="inline">@csrf<button class="lien ml-2">{{ $u->actif ? 'Désactiver' : 'Réactiver' }}</button></form>
                        @endif
                        <form method="POST" action="{{ route('admin.users.reinitialiser', $u) }}" class="inline" x-data @submit="if (!window.confirm('Générer un nouveau mot de passe provisoire pour {{ $u->identifiant }} ?')) $event.preventDefault()">@csrf<button class="lien ml-2">Réinitialiser le mot de passe</button></form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection
