@extends('layouts.app', ['titre' => $projet->nom])
@section('contenu')
@php($global = $projet->avancement())
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <a href="{{ auth()->user()->estAdmin() ? route('admin.projets') : route('accueil') }}" class="lien text-sm">← {{ auth()->user()->estAdmin() ? 'Tous les projets' : 'Mes projets' }}</a>
        <h1 class="mt-2 text-2xl font-extrabold">{{ $projet->nom }}</h1>
        <p class="text-slate-600">{{ $secteur['libelle'] ?? $projet->secteur }} · {{ \App\Support\Plan::TYPES_OFFRE[$projet->type_offre] }} ({{ $projet->type_offre === 'produits' ? 'mix 4P' : ($projet->type_offre === 'services' ? 'mix 7P' : '4P + options des 7P') }}) · {{ \App\Support\Plan::CLIENTELES[$projet->clientele] }}
            @if ($lectureSeule) · <span class="font-bold text-amber-700">Projet de {{ $projet->user->nomComplet() }}, lecture seule</span>@endif
        </p>
    </div>
    <div class="w-64">
        <div class="mb-1 flex justify-between text-sm"><span class="font-bold">Avancement global</span><span class="font-extrabold text-gauloise">{{ $global }} %</span></div>
        <div class="h-3 overflow-hidden rounded-full bg-ciel-100" role="progressbar" aria-valuenow="{{ $global }}" aria-valuemin="0" aria-valuemax="100"><div class="h-full bg-gauloise" style="width: {{ $global }}%"></div></div>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($navigation as $n => $partie)
            <section class="carte">
                <div class="flex items-center justify-between">
                    <div class="text-xs font-bold uppercase tracking-wide text-gauloise">Partie {{ $n }}</div>
                    <div class="text-sm font-extrabold">{{ $partie['avancement'] }} %</div>
                </div>
                <h2 class="mt-1 text-lg font-extrabold">{{ $partie['titre'] }}</h2>
                <div class="my-2 h-1.5 overflow-hidden rounded-full bg-ciel-100"><div class="h-full bg-gauloise" style="width: {{ $partie['avancement'] }}%"></div></div>
                <ul class="space-y-1 text-sm">
                    @foreach ($partie['sections'] as $s)
                        <li><a href="{{ route('sections.show', [$projet, $s['code']]) }}" class="flex justify-between rounded-md px-2 py-1 hover:bg-ciel-50"><span>{{ $s['titre'] }}</span><span class="{{ $s['completude'] >= 100 ? 'text-emerald-700' : 'text-slate-400' }}">{{ $s['completude'] >= 100 ? '✓' : $s['completude'].' %' }}</span></a></li>
                    @endforeach
                </ul>
                <a href="{{ route('sections.show', [$projet, $partie['sections'][0]['code']]) }}" class="btn-secondaire mt-3 w-full">{{ $partie['avancement'] > 0 ? 'Continuer' : 'Commencer' }} la partie {{ $n }}</a>
            </section>
        @endforeach
    </div>

    <aside class="space-y-6">
        <section id="export" class="carte" x-data="{ enCours: false, message: '', async lancer(partie) { this.enCours = true; this.message = ''; try { const nom = await window.exporterPptx(@js(route('export.donnees', $projet)), partie); this.message = 'Fichier téléchargé : ' + nom; } catch (e) { this.message = 'Échec de l\'export : ' + e.message; } this.enCours = false; } }">
            <h2 class="text-lg font-extrabold">Exporter en PowerPoint</h2>
            <p class="mt-1 text-sm text-slate-600">Fichier .pptx modifiable, prêt pour votre comité de direction. Les champs vides sont signalés dans l'application mais n'empêchent pas l'export.</p>
            <button class="btn-primaire mt-3 w-full" :disabled="enCours" @click="lancer(null)"><span x-show="!enCours">Exporter tout le plan</span><span x-show="enCours">Génération en cours…</span></button>
            <div class="mt-3 grid grid-cols-5 gap-2">
                @foreach (range(1, 5) as $n)
                    <button class="btn-secondaire px-0" :disabled="enCours" @click="lancer({{ $n }})" title="Exporter la partie {{ $n }} : {{ \App\Support\Plan::PARTIES[$n]['titre'] }}">P{{ $n }}</button>
                @endforeach
            </div>
            <p class="mt-2 text-xs text-slate-500">P1 à P5 : exporter une seule partie.</p>
            <p class="mt-2 text-sm font-bold" x-show="message" x-text="message" role="status"></p>
            <p class="mt-3 text-xs text-slate-500">Le document utilise la police Nunito. Google Slides l'affiche directement ; pour PowerPoint, <a href="{{ asset('fonts/Nunito.zip') }}" class="lien">installez Nunito</a> (gratuit) sur votre ordinateur.</p>
        </section>

        <section class="carte">
            <h2 class="text-lg font-extrabold">Logo de l'entreprise</h2>
            @if ($projet->logo)
                <img src="{{ route('logo.show', $projet) }}" alt="Logo de l'entreprise" class="mt-3 max-h-24 rounded border border-slate-200 bg-white p-2">
            @else
                <p class="mt-1 text-sm text-slate-500">Aucun logo. Il apparaîtra sur la page de titre et en petit sur chaque slide.</p>
            @endif
            @unless ($lectureSeule)
                <form method="POST" action="{{ route('logo.store', $projet) }}" enctype="multipart/form-data" class="mt-3 space-y-2" x-data="{ apercu: null }">
                    @csrf
                    <input type="file" name="logo" accept="image/png,image/jpeg,image/svg+xml" class="champ" required @change="const f = $event.target.files[0]; apercu = f ? URL.createObjectURL(f) : null">
                    <img x-show="apercu" :src="apercu" alt="Aperçu" class="max-h-20 rounded border border-slate-200 p-1">
                    <p class="text-xs text-slate-500">PNG, JPG ou SVG, 2 Mo maximum.</p>
                    <button class="btn-secondaire">Enregistrer le logo</button>
                </form>
                @if ($projet->logo)
                    <form method="POST" action="{{ route('logo.destroy', $projet) }}" class="mt-2">@csrf @method('DELETE')<button class="text-xs text-red-700 hover:underline">Supprimer le logo</button></form>
                @endif
            @endunless
        </section>

        @unless ($lectureSeule)
            <section class="carte" x-data="{ offre: @js($projet->type_offre) }">
                <h2 class="text-lg font-extrabold">Réglages du projet</h2>
                <form method="POST" action="{{ route('projets.update', $projet) }}" class="mt-3 space-y-3 text-sm">
                    @csrf @method('PUT')
                    <div><label class="etiquette" for="nom">Nom du projet</label><input id="nom" name="nom" value="{{ old('nom', $projet->nom) }}" class="champ" required maxlength="150"></div>
                    <div><label class="etiquette" for="secteur">Secteur</label>
                        <select id="secteur" name="secteur" class="champ">@foreach ($secteurs as $s)<option value="{{ $s['code'] }}" @selected($projet->secteur === $s['code'])>{{ $s['libelle'] }}</option>@endforeach</select>
                    </div>
                    <div><label class="etiquette" for="type_offre">Type d'offre</label>
                        <select id="type_offre" name="type_offre" class="champ" x-model="offre">@foreach (\App\Support\Plan::TYPES_OFFRE as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
                    </div>
                    <div x-show="offre === 'mixte'" class="space-y-1">
                        @foreach (['p4_personnel' => 'Personnel', 'p4_processus' => 'Processus', 'p4_preuve' => 'Preuve physique'] as $v => $l)
                            <label class="flex items-center gap-2"><input type="checkbox" name="options_7p[]" value="{{ $v }}" class="accent-gauloise" @checked(in_array($v, $projet->options_7p ?? []))> {{ $l }}</label>
                        @endforeach
                    </div>
                    <div><label class="etiquette" for="clientele">Clientèle</label>
                        <select id="clientele" name="clientele" class="champ">@foreach (\App\Support\Plan::CLIENTELES as $v => $l)<option value="{{ $v }}" @selected($projet->clientele === $v)>{{ $l }}</option>@endforeach</select>
                    </div>
                    <label class="flex items-center gap-2"><input type="checkbox" name="mention_evidencia" value="1" class="accent-gauloise" @checked($projet->mention_evidencia)> Mention « Réalisé dans le cadre d'une formation EVIDENCIA » sur la page de titre</label>
                    <button class="btn-secondaire">Enregistrer les réglages</button>
                </form>
            </section>
        @endunless
    </aside>
</div>
@endsection
