@extends('layouts.app', ['titre' => 'Sessions de formation'])
@section('contenu')
<h1 class="mb-6 text-2xl font-extrabold">Sessions de formation</h1>
<form method="POST" action="{{ route('admin.sessions.store') }}" class="carte mb-8 grid gap-4 md:grid-cols-4 md:items-end">
    @csrf
    <div class="md:col-span-2"><label for="nom" class="etiquette">Nom de la session</label><input id="nom" name="nom" value="{{ old('nom') }}" class="champ" placeholder="Ex. Promo Marketing — Mars 2027" required maxlength="150"></div>
    <div><label for="date_debut" class="etiquette">Début</label><input id="date_debut" type="date" name="date_debut" value="{{ old('date_debut') }}" class="champ"></div>
    <div><label for="date_fin" class="etiquette">Fin</label><input id="date_fin" type="date" name="date_fin" value="{{ old('date_fin') }}" class="champ"></div>
    <div class="md:col-span-4"><button class="btn-primaire">Créer la session</button></div>
</form>
<div class="carte overflow-x-auto p-0">
    <table class="tableau">
        <thead><tr><th>Session</th><th>Dates</th><th>Managers</th><th>État</th></tr></thead>
        <tbody>
            @forelse ($sessions as $s)
                <tr>
                    <td><a href="{{ route('admin.sessions.show', $s) }}" class="lien">{{ $s->nom }}</a></td>
                    <td>{{ $s->date_debut?->format('d/m/Y') ?? '—' }} → {{ $s->date_fin?->format('d/m/Y') ?? '—' }}</td>
                    <td>{{ $s->managers_count }}</td>
                    <td>{{ $s->active ? 'Active' : 'Archivée' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-slate-500">Aucune session pour l'instant.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
