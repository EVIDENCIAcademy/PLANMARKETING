{{-- Carte perceptuelle : points placés à partir du tableau des marques --}}
<figure class="rounded-xl border border-slate-200 bg-white p-4">
    <svg viewBox="0 0 420 340" class="mx-auto w-full max-w-xl" role="img" aria-label="Carte perceptuelle">
        <rect x="40" y="10" width="360" height="280" fill="#F2FAFD" rx="8"/>
        <line x1="40" y1="150" x2="400" y2="150" stroke="#87CEEB" stroke-width="2"/>
        <line x1="220" y1="10" x2="220" y2="290" stroke="#87CEEB" stroke-width="2"/>
        <text x="220" y="315" text-anchor="middle" font-size="12" fill="#0B1F3A" x-text="d.axe_x || 'Axe horizontal'"></text>
        <text x="14" y="150" text-anchor="middle" font-size="12" fill="#0B1F3A" transform="rotate(-90 14 150)" x-text="d.axe_y || 'Axe vertical'"></text>
        {{-- Pas de <template x-for> dans un SVG (non pris en charge par les navigateurs) : emplacements fixes. --}}
        @for ($i = 0; $i < 15; $i++)
            <g x-data="{ get m() { return (d.marques || [])[{{ $i }}] || {}; } }" x-show="m.x && m.y">
                <circle :cx="40 + (m.x - 0.5) * 36" :cy="290 - (m.y - 0.5) * 28" :r="m.nous === 'Oui' ? 10 : 7" :fill="m.nous === 'Oui' ? '#2C6FB7' : '#0B1F3A'" :opacity="m.nous === 'Oui' ? 1 : 0.7"/>
                <text :x="40 + (m.x - 0.5) * 36 + 12" :y="290 - (m.y - 0.5) * 28 + 4" font-size="12" :font-weight="m.nous === 'Oui' ? 800 : 400" fill="#0B1F3A" x-text="m.nom"></text>
            </g>
        @endfor
    </svg>
    <figcaption class="text-center text-xs text-slate-500">Votre marque apparaît en bleu gauloise. Modifiez les notes pour déplacer les points.</figcaption>
</figure>
