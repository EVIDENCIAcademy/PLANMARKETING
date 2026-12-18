@extends('layouts.app', ['titre' => 'Mes projets'])
@section('contenu')
<div x-data="{ creer: {{ $errors->any() || $projets->isEmpty() ? 'true' : 'false' }}, offre: '{{ old('type_offre', 'produits') }}' }">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold">Bonjour {{ auth()->user()->prenom }}</h1>
            <p class="text-slate-600">Construisez le plan marketing de votre entreprise, partie par partie.</p>
        </div>
        <button type="button" class="btn-primaire" @click="creer = true" x-show="!creer">+ Nouveau projet</button>
    </div>

    @if ($projets->isEmpty())
        <section class="mb-8 grid gap-4 md:grid-cols-3" aria-label="Démarrer en 3 étapes">
            @foreach ([['1', 'Créez votre projet', 'Indiquez votre secteur et ce que vous vendez : produits, services ou les deux. L\'application adapte ses exemples et son vocabulaire.'], ['2', 'Remplissez les 5 parties', 'Chaque section a son aide « ? », un exemple d\'entreprise de votre secteur et des questions-guides. Tout est enregistré automatiquement.'], ['3', 'Exportez en PowerPoint', 'Générez un .pptx modifiable, complet ou partie par partie, prêt à présenter à votre direction.']] as [$n, $t, $d])
                <div class="carte">
                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-gauloise text-lg font-extrabold text-white">{{ $n }}</div>
                    <h2 class="mt-3 font-extrabold">{{ $t }}</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ $d }}</p>
                </div>
            @endforeach
        </section>
    @endif

    <form method="POST" action="{{ route('projets.store') }}" class="carte mb-8 space-y-5" x-show="creer" x-cloak>
        @csrf
        <h2 class="text-lg font-extrabold">Nouveau projet de plan marketing</h2>
        <div class="grid gap-5 md:grid-cols-2">
            <div>
                <label for="nom" class="etiquette">Nom du projet</label>
                <input id="nom" name="nom" value="{{ old('nom') }}" class="champ" maxlength="150" placeholder="Ex. Plan marketing 2027 – gamme yaourts" required>
            </div>
            <div>
                <label for="secteur" class="etiquette">Secteur d'activité</label>
                <select id="secteur" name="secteur" class="champ" required>
                    <option value="">Choisir…</option>
                    @foreach ($secteurs as $s)
                        <option value="{{ $s['code'] }}" @selected(old('secteur') === $s['code'])>{{ $s['libelle'] }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <fieldset>
            <legend class="etiquette">Que vendez-vous ?</legend>
            <div class="grid gap-3 sm:grid-cols-3">
                @foreach (['produits' => ['Des produits', 'Mix en 4P : produit, prix, distribution, communication.'], 'services' => ['Des services', 'Mix en 7P : on ajoute personnel, processus et preuve physique.'], 'mixte' => ['Les deux', '4P, plus les P des services que vous choisissez.']] as $v => [$l, $d])
                    <label class="flex cursor-pointer gap-3 rounded-lg border p-3" :class="offre === '{{ $v }}' ? 'border-gauloise bg-gauloise-50' : 'border-slate-200'">
                        <input type="radio" name="type_offre" value="{{ $v }}" x-model="offre" class="mt-1 accent-gauloise">
                        <span><span class="block font-bold">{{ $l }}</span><span class="text-xs text-slate-600">{{ $d }}</span></span>
                    </label>
                @endforeach
            </div>
        </fieldset>
        <fieldset x-show="offre === 'mixte'" x-cloak>
            <legend class="etiquette">P des services à ajouter</legend>
            <div class="flex flex-wrap gap-4 text-sm">
                @foreach (['p4_personnel' => 'Personnel', 'p4_processus' => 'Processus', 'p4_preuve' => 'Preuve physique'] as $v => $l)
                    <label class="flex items-center gap-2"><input type="checkbox" name="options_7p[]" value="{{ $v }}" class="accent-gauloise" @checked(in_array($v, old('options_7p', [])))> {{ $l }}</label>
                @endforeach
            </div>
        </fieldset>
        <fieldset>
            <legend class="etiquette">Vos clients sont…</legend>
            <div class="flex flex-wrap gap-4 text-sm">
                @foreach (\App\Support\Plan::CLIENTELES as $v => $l)
                    <label class="flex items-center gap-2"><input type="radio" name="clientele" value="{{ $v }}" class="accent-gauloise" @checked(old('clientele', 'b2c') === $v)> {{ $l }}</label>
                @endforeach
            </div>
            <p class="mt-1 text-xs text-slate-500">Vous pourrez modifier ces choix dans la partie 1.</p>
        </fieldset>
        <div class="flex gap-3">
            <button class="btn-primaire">Créer le projet</button>
            @if ($projets->isNotEmpty())<button type="button" class="btn-secondaire" @click="creer = false">Annuler</button>@endif
        </div>
    </form>

    @if ($projets->isNotEmpty())
        <div class="grid gap-4">
            @foreach ($projets as $p)
                @php($av = $p->avancement())
                <article class="carte flex flex-wrap items-center gap-4">
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('projets.show', $p) }}" class="text-lg font-extrabold hover:text-gauloise">{{ $p->nom }}</a>
                        <p class="text-sm text-slate-500">{{ \App\Support\Contenus::secteur($p->secteur)['libelle'] ?? $p->secteur }} · {{ \App\Support\Plan::TYPES_OFFRE[$p->type_offre] }} · mis à jour le {{ $p->updated_at->timezone('Africa/Algiers')->format('d/m/Y à H:i') }}</p>
                        <div class="mt-2 flex items-center gap-3">
                            <div class="h-2 w-48 overflow-hidden rounded-full bg-ciel-100" role="progressbar" aria-valuenow="{{ $av }}" aria-valuemin="0" aria-valuemax="100"><div class="h-full bg-gauloise" style="width: {{ $av }}%"></div></div>
                            <span class="text-sm font-bold">{{ $av }} %</span>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('projets.show', $p) }}" class="btn-primaire">Ouvrir</a>
                        <div class="relative flex flex-wrap gap-2" x-data="{ enCours: false, menu: false, message: '', async lancer(partie) { this.menu = false; this.enCours = true; this.message = ''; try { await window.exporterPptx(@js(route('export.donnees', $p)), partie); } catch (e) { this.message = 'Échec de l\'export : ' + e.message; } this.enCours = false; } }">
                            <button type="button" class="btn-secondaire" :disabled="enCours" @click="lancer(null)"><span x-show="!enCours">Exporter tout</span><span x-show="enCours" x-cloak>Génération…</span></button>
                            <button type="button" class="btn-secondaire" :disabled="enCours" @click="menu = !menu" :aria-expanded="menu">Exporter une partie ▾</button>
                            <div x-show="menu" x-cloak @click.outside="menu = false" class="absolute right-0 top-full z-10 mt-1 w-72 rounded-xl border border-ciel bg-white p-1 shadow-lg">
                                @foreach (\App\Support\Plan::PARTIES as $n => $partie)
                                    <button type="button" class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-ciel-50" @click="lancer({{ $n }})">Partie {{ $n }} · {{ $partie['titre'] }}</button>
                                @endforeach
                            </div>
                            <p x-show="message" x-text="message" class="w-full text-sm font-bold text-red-700" role="alert"></p>
                        </div>
                        <form method="POST" action="{{ route('projets.dupliquer', $p) }}">@csrf<button class="btn-secondaire">Dupliquer</button></form>
                        <form method="POST" action="{{ route('projets.destroy', $p) }}" x-data @submit="if (!window.confirm('Supprimer définitivement ce projet ?')) $event.preventDefault()">@csrf @method('DELETE')<button class="btn-danger">Supprimer</button></form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
@endsection
