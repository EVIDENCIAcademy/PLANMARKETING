@php($m = "d['".$c['cle']."']")
<div class="space-y-2" id="champ-{{ $c['cle'] }}">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <label class="etiquette mb-0">{{ $c['libelle'] }} @if(($c['requis'] ?? true) === false)<span class="font-normal text-slate-400">(facultatif)</span>@endif</label>
        @if ($c['type'] === 'liste' || $c['type'] === 'tableau')
            <span class="text-xs text-slate-500">@isset($c['min']){{ $c['min'] }} minimum @endisset @isset($c['max'])· {{ $c['max'] }} maximum @endisset</span>
        @endif
    </div>

    @if ($c['type'] === 'liste')
        <template x-for="(item, i) in {{ $m }}" :key="i">
            <div class="flex gap-2">
                <span class="mt-2 h-2 w-2 shrink-0 rounded-full bg-gauloise"></span>
                <input type="text" x-model="{{ $m }}[i]" @input="modifie()" maxlength="300" class="champ" placeholder="{{ $c['placeholder'] ?? '' }}" :disabled="lecture" :aria-label="'{{ addslashes($c['libelle']) }} ' + (i + 1)">
                <button type="button" x-show="!lecture" @click="{{ $m }}.splice(i, 1); modifie()" class="shrink-0 rounded-lg px-2 text-slate-400 hover:bg-red-50 hover:text-red-700" title="Supprimer">✕</button>
            </div>
        </template>
        <div class="flex flex-wrap gap-2" x-show="!lecture">
            <button type="button" class="btn-secondaire py-1" x-show="{{ $m }}.length < {{ $c['max'] ?? 20 }}" @click="{{ $m }}.push(''); modifie()">+ Ajouter</button>
            @foreach ($c['suggestions'] ?? [] as $s)
                <button type="button" class="rounded-full border border-ciel bg-ciel-50 px-3 py-1 text-xs hover:bg-ciel-100" x-show="!{{ $m }}.includes(@js($s)) && {{ $m }}.length < {{ $c['max'] ?? 20 }}" @click="{{ $m }}.push(@js($s)); modifie()">+ {{ $s }}</button>
            @endforeach
        </div>

    @elseif ($c['type'] === 'tableau')
        <div class="{{ ($c['affichage'] ?? '') === 'cartes' ? 'grid gap-4 md:grid-cols-2' : 'space-y-3' }}">
            <template x-for="(ligne, i) in {{ $m }}" :key="i">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <div class="mb-2 flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wide text-gauloise" x-text="'{{ isset($c['lignes_fixes']) ? '' : 'N° ' }}' + {{ isset($c['lignes_fixes']) ? "''" : '(i + 1)' }}"></span>
                        @unless (isset($c['lignes_fixes']))
                            <button type="button" x-show="!lecture" @click="{{ $m }}.splice(i, 1); modifie()" class="text-xs text-slate-400 hover:text-red-700">Supprimer</button>
                        @endunless
                    </div>
                    <div class="grid gap-3 {{ ($c['affichage'] ?? '') === 'cartes' ? '' : 'md:grid-cols-'.min(4, count($c['colonnes'])) }}">
                        @foreach ($c['colonnes'] as $col)
                            <div class="{{ $col['type'] === 'zone' && ($c['affichage'] ?? '') !== 'cartes' && count($c['colonnes']) > 2 ? 'md:col-span-'.min(2, count($c['colonnes']) - 1) : '' }}">
                                <span class="mb-1 block text-xs font-bold text-slate-600">{{ $col['libelle'] }}</span>
                                @include('sections._saisie', ['c' => $col, 'm' => "ligne['".$col['cle']."']"])
                            </div>
                        @endforeach
                    </div>
                </div>
            </template>
        </div>
        <div class="flex flex-wrap items-center gap-2" x-show="!lecture">
            @unless (isset($c['lignes_fixes']))
                <button type="button" class="btn-secondaire py-1" x-show="{{ $m }}.length < {{ $c['max'] ?? 30 }}" @click="ajouterLigne('{{ $c['cle'] }}')">+ Ajouter une ligne</button>
            @endunless
            @if (($c['reprise'] ?? null) === 'offres')
                <button type="button" class="btn-secondaire py-1" x-show="offres.length" @click="reprendreOffres('{{ $c['cle'] }}', '{{ $c['colonnes'][0]['cle'] }}')">Reprendre mes offres de la partie 1</button>
            @endif
        </div>
        @if ($c['suggestions_kpi'] ?? false)
            <div x-show="!lecture" class="rounded-lg border border-ciel bg-ciel-50 p-3">
                <p class="mb-2 text-xs font-bold text-nuit">KPI suggérés pour votre secteur (un clic pour l'ajouter)</p>
                <div class="flex flex-wrap gap-2">
                    <template x-for="k in kpi" :key="k">
                        <button type="button" class="rounded-full border border-gauloise/30 bg-white px-3 py-1 text-xs hover:bg-gauloise-50" x-show="!{{ $m }}.some(l => l.indicateur === k)" @click="ajouterLigne('{{ $c['cle'] }}', { indicateur: k })" x-text="'+ ' + k"></button>
                    </template>
                </div>
            </div>
        @endif
        @if ($c['total'] ?? false)
            <div class="flex justify-end rounded-lg bg-nuit px-4 py-3 text-white"><span class="mr-4">Total</span><strong x-text="formatDzd(total('{{ $c['cle'] }}', '{{ $c['total'] }}'))"></strong></div>
        @endif
        @if ($c['carte'] ?? false)
            @include('sections._carte')
        @endif
    @else
        @include('sections._saisie', ['c' => $c, 'm' => $m])
    @endif
</div>
