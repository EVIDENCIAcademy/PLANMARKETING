// Export dans le navigateur : récupère les données (contrôle d'accès côté serveur), fabrique et télécharge le .pptx.
import PptxGenJS from 'pptxgenjs';
import { construireDeck, nomFichier } from './deck';

function chargerImage(src) {
    return new Promise((ok, ko) => { const img = new Image(); img.onload = () => ok(img); img.onerror = () => ko(new Error('image illisible')); img.src = src; });
}

// Convertit tout logo (y compris SVG) en PNG, que PowerPoint et Google Slides affichent toujours.
async function versPng(src, max = 600) {
    if (!src) return null;
    try {
        const img = await chargerImage(src);
        const w0 = img.naturalWidth || 300, h0 = img.naturalHeight || 300;
        const k = Math.min(1, max / Math.max(w0, h0)) || 1;
        const c = document.createElement('canvas');
        c.width = Math.max(1, Math.round(w0 * k)); c.height = Math.max(1, Math.round(h0 * k));
        c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
        return { data: c.toDataURL('image/png').replace(/^data:/, ''), ratio: c.width / c.height };
    } catch { return null; }
}

export async function exporterPptx(url, partie = null) {
    const r = await fetch(url + (partie ? '?partie=' + partie : ''), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
    if (!r.ok) throw new Error(r.status === 403 ? 'accès refusé' : 'erreur ' + r.status);
    const donnees = await r.json();
    const pptx = new PptxGenJS();
    construireDeck(pptx, donnees, {
        logoEntreprise: await versPng(donnees.logo),
        logoEvidencia: await versPng(document.querySelector('link[rel=icon]')?.href || 'img/evidencia-logo.svg', 300),
    });
    const nom = nomFichier(donnees);
    await pptx.writeFile({ fileName: nom, compression: true });
    return nom;
}
