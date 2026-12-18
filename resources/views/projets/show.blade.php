@extends('layouts.app', ['titre' => $projet->nom])
@section('contenu')
<div class="mb-6">
    <a href="{{ auth()->user()->estAdmin() ? route('admin.projets') : route('accueil') }}" class="lien text-sm">← Retour</a>
    <h1 class="mt-2 text-2xl font-extrabold">{{ $projet->nom }}</h1>
    <p class="text-slate-600">{{ $secteur['libelle'] ?? $projet->secteur }} · {{ \App\Support\Plan::TYPES_OFFRE[$projet->type_offre] }} · {{ \App\Support\Plan::CLIENTELES[$projet->clientele] }}
        @if (auth()->user()->estAdmin() && $projet->user_id !== auth()->id()) · <span class="font-bold">Projet de {{ $projet->user->nomComplet() }} (lecture seule)</span>@endif
    </p>
</div>
<div class="grid gap-4 md:grid-cols-5">
    @foreach (\App\Support\Plan::PARTIES as $n => $partie)
        <div class="carte">
            <div class="text-xs font-bold uppercase tracking-wide text-gauloise">Partie {{ $n }}</div>
            <h2 class="mt-1 font-extrabold">{{ $partie['titre'] }}</h2>
        </div>
    @endforeach
</div>
<p class="mt-6 text-sm text-slate-500">Les formulaires des 5 parties arrivent à l'étape 2 du développement.</p>
@endsection
