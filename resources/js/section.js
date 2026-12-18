// Formulaire d'une section : sauvegarde automatique, complétude, visuels.
export default function sectionForm(cfg) {
    return {
        d: cfg.donnees,
        version: cfg.version,
        lecture: cfg.lecture,
        offres: cfg.offres,
        kpi: cfg.kpi,
        completude: cfg.completude,
        manquants: cfg.manquants,
        parties: {},
        aide: false,
        etat: 'enregistre', // enregistre | modifie | envoi | erreur | conflit
        minuteur: null,
        enCours: null,

        init() {
            window.addEventListener('beforeunload', (e) => {
                if (this.etat === 'modifie' || this.etat === 'envoi') { this.enregistrer(true); e.preventDefault(); e.returnValue = ''; }
            });
        },

        modifie() {
            if (this.lecture) return;
            this.etat = 'modifie';
            clearTimeout(this.minuteur);
            this.minuteur = setTimeout(() => this.enregistrer(), 1500);
        },

        async enregistrer(sync = false) {
            if (this.lecture || this.etat === 'conflit') return;
            clearTimeout(this.minuteur);
            if (this.enCours) { await this.enCours; if (this.etat !== 'modifie') return; }
            this.etat = 'envoi';
            const corps = JSON.stringify({ donnees: this.d, version: this.version });
            const options = {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                body: corps, keepalive: sync,
            };
            this.enCours = fetch(cfg.url, options).then(async (r) => {
                const rep = await r.json().catch(() => ({}));
                if (r.status === 409) { this.etat = 'conflit'; this.messageConflit = rep.message; return; }
                if (r.status === 419 || r.status === 401) { this.etat = 'erreur'; this.messageErreur = 'Votre session a expiré : reconnectez-vous (vos dernières modifications ne sont pas enregistrées).'; return; }
                if (!r.ok) throw new Error(rep.message || 'Erreur ' + r.status);
                this.version = rep.version;
                this.completude = rep.completude;
                this.manquants = rep.manquants;
                this.parties = rep.parties;
                if (this.etat === 'envoi') this.etat = 'enregistre';
            }).catch(() => {
                this.etat = 'erreur';
                this.messageErreur = 'Échec de l\'enregistrement. Nouvel essai dans 5 secondes…';
                this.minuteur = setTimeout(() => { this.etat = 'modifie'; this.enregistrer(); }, 5000);
            }).finally(() => { this.enCours = null; });
            return this.enCours;
        },

        avantDeQuitter() { if (this.etat === 'modifie') this.enregistrer(true); },

        libelleEtat() {
            return {
                enregistre: '✓ Enregistré',
                modifie: 'Modifications en cours…',
                envoi: 'Enregistrement…',
                erreur: this.messageErreur,
                conflit: this.messageConflit,
            }[this.etat];
        },

        ajouterLigne(cle, valeurs = {}) {
            const ligne = {};
            for (const col of cfg.colonnes[cle]) ligne[col.cle] = col.type === 'nombre' ? null : '';
            this.d[cle].push(Object.assign(ligne, valeurs));
            this.modifie();
        },

        reprendreOffres(cle, colonne) {
            const deja = this.d[cle].map((l) => (l[colonne] || '').trim());
            const vides = this.d[cle].filter((l) => !(l[colonne] || '').trim());
            for (const nom of this.offres) {
                if (deja.includes(nom)) continue;
                const vide = vides.shift();
                if (vide) vide[colonne] = nom; else this.ajouterLigne(cle, { [colonne]: nom });
            }
            this.modifie();
        },

        total(cle, colonne) {
            return this.d[cle].reduce((s, l) => s + (parseFloat(l[colonne]) || 0), 0);
        },

        formatDzd(n) { return new Intl.NumberFormat('fr-FR').format(Math.round(n)) + ' DZD'; },

        // Cycle de vie : position d'une offre sur la courbe.
        positionPhase(phase, i) {
            const base = { 'Lancement': [95, 192], 'Croissance': [245, 105], 'Maturité': [400, 42], 'Déclin': [550, 112] }[phase] || [0, 0];
            const memes = this.d.offres.slice(0, i).filter((o) => o.phase === phase).length;
            return { x: base[0] + memes * 26, y: base[1] + memes * 6 };
        },

        // Radar de Porter.
        pointRadar(i, r) {
            const a = -Math.PI / 2 + (i * 2 * Math.PI) / 5;
            return { x: 210 + Math.cos(a) * r * 38, y: 165 + Math.sin(a) * r * 38 };
        },
        radar(niveau) { return [0, 1, 2, 3, 4].map((i) => { const p = this.pointRadar(i, niveau); return p.x + ',' + p.y; }).join(' '); },
        radarValeurs() {
            const v = { 'Faible': 1, 'Moyenne': 2, 'Forte': 3 };
            return this.d.forces.map((f, i) => { const p = this.pointRadar(i, v[f.intensite] || 0.15); return p.x + ',' + p.y; }).join(' ');
        },
    };
}
