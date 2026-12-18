@extends('layouts.app', ['titre' => $schema['titre'].' · '.$projet->nom, 'large' => true])
@section('contenu')
<div x-data="sectionForm(@js([
        'donnees' => $donnees,
        'version' => $version,
        'url' => route('sections.save', [$projet, $code]),
        'lecture' => $lectureSeule,
        'offres' => $offres,
        'kpi' => $kpiSuggeres,
        'completude' => $completude,
        'manquants' => $manquants,
        'colonnes' => collect($schema['champs'])->filter(fn ($c) => $c['type'] === 'tableau')->mapWithKeys(fn ($c) => [$c['cle'] => collect($c['colonnes'])->map(fn ($col) => ['cle' => $col['cle'], 'type' => $col['type']])->all()])->all(),
    ]))" class="grid gap-6 lg:grid-cols-[240px_minmax(0,1fr)_280px]">

    {{-- Navigation latérale par parties --}}
    <aside class="lg:sticky lg:top-4 lg:self-start">
        <a href="{{ route('projets.show', $projet) }}" class="lien text-sm">← {{ \Illuminate\Support\Str::limit($projet->nom, 28) }}</a>
        <nav class="mt-3 space-y-4 text-sm" aria-label="Parties du plan">
            @foreach ($navigation as $n => $partie)
                <div>
                    <div class="flex items-center justify-between font-extrabold text-nuit"><span>{{ $n }}. {{ $partie['titre'] }}</span></div>
                    <div class="my-1 h-1.5 overflow-hidden rounded-full bg-ciel-100"><div class="h-full bg-gauloise transition-all" :style="'width:' + (parties[{{ $n }}] ?? {{ $partie['avancement'] }}) + '%'"></div></div>
                    <ul class="space-y-0.5">
                        @foreach ($partie['sections'] as $s)
                            <li>
                                <a href="{{ route('sections.show', [$projet, $s['code']]) }}" class="flex items-center justify-between rounded-md px-2 py-1 {{ $s['code'] === $code ? 'bg-gauloise text-white' : 'text-slate-700 hover:bg-ciel-50' }}">
                                    <span>{{ $s['titre'] }}</span>
                                    <span class="shrink-0 whitespace-nowrap text-xs {{ $s['code'] === $code ? 'text-ciel-100' : 'text-slate-400' }}" @if($s['code'] === $code) x-text="completude + ' %'" @endif>{{ $s['completude'] }} %</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>
    </aside>

    {{-- Formulaire --}}
    <section class="min-w-0 space-y-5">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-wide text-gauloise">Partie {{ substr($code, 1, 1) }} · {{ \App\Support\Plan::PARTIES[(int) substr($code, 1, 1)]['titre'] }}</p>
                <h1 class="flex items-center gap-2 text-2xl font-extrabold">
                    {{ $schema['titre'] }}
                    <button type="button" @click="aide = !aide" class="flex h-7 w-7 items-center justify-center rounded-full bg-gauloise text-sm font-extrabold text-white hover:bg-gauloise-600" :aria-expanded="aide" aria-controls="bulle-aide" title="Qu'est-ce que c'est ?">?</button>
                </h1>
            </div>
            <div class="text-right text-sm">
                <div class="font-bold" :class="etat === 'erreur' || etat === 'conflit' ? 'text-red-700' : 'text-slate-500'" x-text="libelleEtat()" role="status" aria-live="polite"></div>
                @if ($lectureSeule)<div class="font-bold text-amber-700">Projet de {{ $projet->user->nomComplet() }}, lecture seule</div>@endif
            </div>
        </header>

        <div id="bulle-aide" x-show="aide" x-transition class="carte border-gauloise/30 bg-gauloise-50">
            <p>{{ $aide['definition'] ?? '' }}</p>
            <p class="mt-2"><strong>À quoi ça sert pour vous :</strong> {{ $aide['utilite'] ?? '' }}</p>
        </div>

        @include('sections._visuels')

        <div class="carte space-y-6 {{ $code === 'p2_swot' ? 'grid gap-6 space-y-0 md:grid-cols-2' : '' }}">
            @foreach ($schema['champs'] as $c)
                <div class="{{ $code === 'p2_swot' ? 'rounded-xl p-4 '.['forces' => 'bg-emerald-50', 'faiblesses' => 'bg-amber-50', 'opportunites' => 'bg-ciel-50', 'menaces' => 'bg-red-50'][$c['cle']] : '' }}">
                    @include('sections._champ', ['c' => $c])
                </div>
            @endforeach
        </div>

        <div class="rounded-xl border p-4 text-sm" :class="manquants.length ? 'border-amber-200 bg-amber-50' : 'border-emerald-200 bg-emerald-50'">
            <div class="mb-1 flex items-center gap-3">
                <div class="h-2 w-40 overflow-hidden rounded-full bg-white"><div class="h-full bg-gauloise transition-all" :style="'width:' + completude + '%'"></div></div>
                <strong x-text="'Section complète à ' + completude + ' %'"></strong>
            </div>
            <template x-if="manquants.length">
                <div><span class="font-bold">À compléter (l'export reste possible) :</span>
                    <ul class="list-disc pl-5"><template x-for="m in manquants" :key="m"><li x-text="m"></li></template></ul>
                </div>
            </template>
            <p x-show="!manquants.length">Tous les éléments attendus sont renseignés.</p>
        </div>

        <div class="flex flex-wrap justify-between gap-3">
            @if ($precedent)<a href="{{ route('sections.show', [$projet, $precedent]) }}" class="btn-secondaire" @click="avantDeQuitter()">← Précédent</a>@else<span></span>@endif
            @if ($suivant)<a href="{{ route('sections.show', [$projet, $suivant]) }}" class="btn-primaire" @click="avantDeQuitter()">Suivant →</a>
            @else<a href="{{ route('projets.show', $projet) }}#export" class="btn-primaire">Terminer et exporter →</a>@endif
        </div>
    </section>

    {{-- Colonne pédagogique --}}
    <aside class="space-y-4 text-sm lg:sticky lg:top-4 lg:max-h-[calc(100vh-2rem)] lg:self-start lg:overflow-y-auto">
        @if (! empty($aide['questions']))
            <div class="carte p-4">
                <h2 class="mb-2 font-extrabold">Questions-guides</h2>
                <ul class="list-disc space-y-1 pl-4 text-slate-700">@foreach ($aide['questions'] as $q)<li>{{ $q }}</li>@endforeach</ul>
            </div>
        @endif
        @foreach ($rappels as $r)
            <div class="carte border-ciel p-4">
                <h2 class="mb-2 font-extrabold">Rappel : {{ $r['libelle'] }}</h2>
                @if ($r['lignes'])
                    <ul class="list-disc space-y-1 pl-4 text-slate-700">@foreach (array_slice($r['lignes'], 0, 8) as $l)<li>{{ \Illuminate\Support\Str::limit($l, 140) }}</li>@endforeach</ul>
                @else
                    <p class="text-slate-500">Pas encore renseigné. <a href="{{ $r['lien'] }}" class="lien">Compléter</a></p>
                @endif
            </div>
        @endforeach
        @if (! empty($aide['erreurs']))
            <div class="carte border-amber-200 bg-amber-50 p-4">
                <h2 class="mb-2 font-extrabold">Erreurs fréquentes à éviter</h2>
                <ul class="list-disc space-y-1 pl-4">@foreach ($aide['erreurs'] as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif
        @if ($exemple)
            <div class="carte p-4" x-data="{ ouvert: false }">
                <button type="button" class="flex w-full items-center justify-between font-extrabold" @click="ouvert = !ouvert" :aria-expanded="ouvert">
                    <span>Exemple : {{ $cas['nom'] }}</span><span x-text="ouvert ? 'Masquer' : 'Afficher'" class="text-xs font-bold text-gauloise"></span>
                </button>
                <p class="text-xs text-slate-500">Entreprise fictive de votre secteur</p>
                <div x-show="ouvert" class="mt-3">@include('sections._exemple')</div>
            </div>
        @endif
    </aside>
</div>
@endsection
