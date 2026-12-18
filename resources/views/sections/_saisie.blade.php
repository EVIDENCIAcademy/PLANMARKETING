{{-- Contrôle de saisie d'une valeur simple. $c = définition, $m = expression Alpine du modèle --}}
@switch($c['type'])
    @case('zone')
        <textarea x-model="{{ $m }}" @input="modifie()" rows="3" maxlength="3000" class="champ" placeholder="{{ $c['placeholder'] ?? '' }}" :disabled="lecture" aria-label="{{ $c['libelle'] }}"></textarea>
        @break
    @case('nombre')
        <input type="number" x-model="{{ $m }}" @input="modifie()" class="champ" @isset($c['min']) min="{{ $c['min'] }}" @endisset @isset($c['max']) max="{{ $c['max'] }}" @endisset step="any" placeholder="{{ $c['placeholder'] ?? '' }}" :disabled="lecture" aria-label="{{ $c['libelle'] }}">
        @break
    @case('choix')
        <select x-model="{{ $m }}" @change="modifie()" class="champ" :disabled="lecture" aria-label="{{ $c['libelle'] }}">
            <option value="">Choisir…</option>
            @foreach ($c['options'] as $o)<option value="{{ $o }}">{{ $o }}</option>@endforeach
        </select>
        @break
    @case('fixe')
        <div class="py-2 text-sm font-bold" x-text="{{ $m }}"></div>
        @break
    @default
        <input type="text" x-model="{{ $m }}" @input="modifie()" maxlength="300" class="champ" placeholder="{{ $c['placeholder'] ?? '' }}" :disabled="lecture" aria-label="{{ $c['libelle'] }}">
@endswitch
