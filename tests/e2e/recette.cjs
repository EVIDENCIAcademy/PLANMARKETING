// Recette complète sur une installation « comme sur cPanel » : archive décompressée, MySQL, HTTPS.
// Usage : BASE_URL=https://localhost:8443 DB_NAME=… DB_USER=… DB_PASS=… node tests/e2e/recette.cjs <dossier_captures> <dossier_pptx>
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const BASE = process.env.BASE_URL || 'https://localhost:8443';
const CAPTURES = process.argv[2] || '/tmp/recette';
const PPTX = process.argv[3] || '/tmp/recette-pptx';
fs.mkdirSync(CAPTURES, { recursive: true });
fs.mkdirSync(PPTX, { recursive: true });
const ok = (c, m) => { if (!c) throw new Error('ÉCHEC : ' + m); console.log('✓ ' + m); };

(async () => {
  const browser = await chromium.launch();
  const ctx = await browser.newContext({ viewport: { width: 1366, height: 860 }, deviceScaleFactor: 2, ignoreHTTPSErrors: true, acceptDownloads: true });
  const page = await ctx.newPage();
  const shot = (nom, full = true) => page.screenshot({ path: path.join(CAPTURES, nom + '.png'), fullPage: full });
  const erreursJs = [];
  page.on('pageerror', (e) => erreursJs.push(e.message));

  // ---------- Installation ----------
  await page.goto(BASE + '/');
  ok(page.url().endsWith('/installation.php'), 'première visite : redirection vers l\'assistant d\'installation');
  await shot('01-installation');
  await page.fill('#url', BASE);
  await page.fill('#db_name', process.env.DB_NAME);
  await page.fill('#db_user', process.env.DB_USER);
  await page.fill('#db_pass', process.env.DB_PASS);
  await page.fill('#admin_id', 'admin');
  await page.fill('#admin_mdp', 'Evidencia2027Admin');
  await page.fill('#admin_mdp2', 'Evidencia2027Admin');
  await page.click('button:has-text("Installer")');
  await page.waitForSelector('text=Installation terminée', { timeout: 120000 });
  const mdpDemo = (await page.locator('code').nth(1).innerText()).trim();
  ok(mdpDemo.length >= 8, 'installation terminée, mot de passe des comptes de démonstration affiché une fois');
  await shot('02-installation-terminee');
  const relance = await page.goto(BASE + '/installation.php');
  ok(relance.status() === 403, 'l\'assistant est verrouillé après l\'installation');

  // HTTPS : cookie de session sécurisé.
  await page.goto(BASE + '/connexion');
  const cookies = await ctx.cookies();
  const session = cookies.find((c) => /session/i.test(c.name));
  ok(session && session.secure && session.httpOnly, 'cookie de session Secure + HttpOnly');

  // ---------- Administrateur ----------
  await page.fill('#identifiant', 'admin');
  await page.fill('#password', 'Evidencia2027Admin');
  await page.click('button:has-text("Se connecter")');
  await page.waitForURL('**/admin');
  await shot('03-admin-tableau');
  await page.goto(BASE + '/admin/sessions');
  await page.fill('#nom', 'Promo Marketing — Mars 2027');
  await page.fill('#date_debut', '2027-03-01');
  await page.fill('#date_fin', '2027-03-31');
  await page.click('button:has-text("Créer la session")');
  await page.waitForSelector('text=Session de formation créée');
  let csv = 'nom;prenom;entreprise;email\n';
  for (let i = 1; i <= 20; i++) csv += `Benali${i};Amina${i};Entreprise ${i};\n`;
  fs.writeFileSync('/tmp/recette.csv', csv);
  await page.goto(BASE + '/admin/import');
  await page.selectOption('#session_formation_id', { label: 'Promo Marketing — Mars 2027' });
  await page.setInputFiles('#fichier', '/tmp/recette.csv');
  await page.click('button:has-text("Importer")');
  await page.waitForURL('**/admin/identifiants');
  const lignes = await page.$$eval('table tbody tr', (trs) => trs.map((tr) => [...tr.querySelectorAll('td')].map((td) => td.innerText.trim())));
  ok(lignes.length === 20, '20 managers importés par CSV (identifiants proposés automatiquement)');
  await shot('04-identifiants-importes');
  const [idA, , , mdpA] = lignes[0];
  const [idB, , , mdpB] = lignes[1];
  await page.click('button:has-text("J\'ai terminé")');
  await page.click('button:has-text("Déconnexion")');

  async function connecter(id, mdp, nouveau, attendu = BASE + '/') {
    await page.goto(BASE + '/connexion');
    await page.fill('#identifiant', id);
    await page.fill('#password', mdp);
    await page.click('button:has-text("Se connecter")');
    if (nouveau) {
      await page.waitForURL('**/mot-de-passe');
      await page.fill('#actuel', mdp);
      await page.fill('#nouveau', nouveau);
      await page.fill('#nouveau_confirmation', nouveau);
      await page.click('button:has-text("Enregistrer")');
    }
    await page.waitForURL(attendu);
  }

  // ---------- Manager A : projet industriel ----------
  await connecter(idA, mdpA, 'ManagerA2027x');
  await shot('05-onboarding');
  await page.fill('#nom', 'Plan 2027 — Laiterie');
  await page.selectOption('#secteur', 'agroalimentaire');
  await page.check('input[name=type_offre][value=produits]');
  await page.click('button:has-text("Créer le projet")');
  await page.waitForSelector('text=Projet créé');
  const urlIndus = page.url();
  await page.setInputFiles('input[name=logo]', path.join(__dirname, '../../public/img/evidencia-logo.svg'));
  await page.click('button:has-text("Enregistrer le logo")');
  await page.waitForSelector('text=Logo enregistré');
  ok(true, 'logo SVG téléversé avec aperçu');
  await shot('06-projet');

  await page.goto(urlIndus + '/sections/p1_identification');
  const zone = page.locator('main textarea:visible').first();
  await zone.fill('Devenir la référence laitière de l\'Est algérien.');
  await page.waitForSelector('text=✓ Enregistré', { timeout: 15000 });
  await page.reload();
  ok((await page.locator('main textarea:visible').first().inputValue()).includes('référence laitière'), 'enregistrement automatique conservé après rechargement');
  await page.click('button:has-text("Exemple :")');
  await shot('07-section-identification');
  await page.goto(urlIndus + '/sections/p2_swot');
  await shot('08-section-swot');
  await page.goto(urlIndus + '/sections/p4_produit');
  const pageIndus = await page.content();
  await shot('09-mix-produit-industrie');
  ok(!(await page.locator('nav >> text=Preuve physique').count()), 'projet produits : mix en 4P (pas de preuve physique)');

  // Export depuis la page du projet (complet + partie 3).
  await page.goto(urlIndus);
  for (const [bouton, nom] of [['Exporter tout le plan', 'complet'], ['P3', 'partie3']]) {
    const [dl] = await Promise.all([page.waitForEvent('download', { timeout: 60000 }), page.click(`button:has-text("${bouton}")`)]);
    const cible = path.join(PPTX, `manager-industrie-${nom}__${dl.suggestedFilename()}`);
    await dl.saveAs(cible);
    ok(fs.statSync(cible).size > 20000 && /^PlanMarketing_.+_(Complet|Partie3)_\d{4}-\d{2}-\d{2}\.pptx$/.test(dl.suggestedFilename()), `export ${nom} téléchargé : ${dl.suggestedFilename()}`);
  }

  // Projet services : 7P et exemples différents.
  await page.goto(BASE + '/');
  await page.click('button:has-text("Nouveau projet")');
  await page.fill('#nom', 'Plan 2027 — Conseil');
  await page.selectOption('#secteur', 'conseil');
  await page.check('input[name=type_offre][value=services]');
  await page.check('input[name=clientele][value=b2b]');
  await page.click('button:has-text("Créer le projet")');
  await page.waitForSelector('text=Projet créé');
  const urlSrv = page.url();
  await page.goto(urlSrv + '/sections/p4_produit');
  const pageSrv = await page.content();
  ok((await page.locator('nav >> text=Preuve physique').count()) > 0, 'projet services : mix en 7P (personnel, processus, preuve physique)');
  ok(pageIndus.includes('Laiterie des Hauts Plateaux') && !pageSrv.includes('Laiterie des Hauts Plateaux') && pageSrv.includes('TransOran'), 'exemples et vocabulaire différents entre industrie et services');
  await shot('10-mix-service-conseil');
  await page.goto(BASE + '/');
  await shot('11-tableau-de-bord');
  // Export depuis le tableau de bord (menu « Exporter une partie »).
  await page.locator('article', { hasText: 'Plan 2027 — Conseil' }).locator('button:has-text("Exporter une partie")').click();
  const [dl5] = await Promise.all([page.waitForEvent('download', { timeout: 60000 }), page.click('button:has-text("Partie 5")')]);
  await dl5.saveAs(path.join(PPTX, 'manager-conseil-partie5__' + dl5.suggestedFilename()));
  ok(/_Partie5_/.test(dl5.suggestedFilename()), 'export d\'une partie depuis le tableau de bord');
  await page.click('button:has-text("Déconnexion")');

  // ---------- Manager B (même session) : confidentialité ----------
  await connecter(idB, mdpB, 'ManagerB2027x');
  ok(!(await page.content()).includes('Laiterie'), 'le manager B ne voit pas les projets du manager A');
  ok((await page.goto(urlIndus)).status() === 403, 'le manager B reçoit 403 sur le projet du manager A');
  ok((await page.request.get(urlIndus + '/export', { headers: { Accept: 'application/json' } })).status() === 403, 'le manager B ne peut pas exporter le projet du manager A');
  await page.goto(BASE + '/');
  await page.click('button:has-text("Déconnexion")');

  // ---------- Comptes de démonstration : les 4 cas ----------
  for (const id of ['demo.industrie', 'demo.services-entreprises', 'demo.services-particuliers', 'demo.commerce']) {
    await connecter(id, mdpDemo, null);
    const av = await page.locator('article [role=progressbar]').first().getAttribute('aria-valuenow');
    ok(Number(av) >= 90, `${id} : cas préchargé, avancement ${av} %`);
    if (id === 'demo.services-particuliers') await shot('12-demo-tableau-de-bord');
    await page.locator('article a.btn-primaire').first().click();
    const [dl] = await Promise.all([page.waitForEvent('download', { timeout: 60000 }), page.click('button:has-text("Exporter tout le plan")')]);
    await dl.saveAs(path.join(PPTX, `${id}__${dl.suggestedFilename()}`));
    ok(true, `${id} : plan complet exporté (${dl.suggestedFilename()})`);
    if (id === 'demo.commerce') {
      await page.goto(page.url() + '/sections/p3_positionnement');
      await shot('13-positionnement-commerce');
      await page.goto(page.url().replace('p3_positionnement', 'p5_budget'));
      await shot('14-budget-commerce');
    }
    await page.goto(BASE + '/');
    await page.click('button:has-text("Déconnexion")');
  }

  // ---------- Admin : lecture seule ----------
  await connecter('admin', 'Evidencia2027Admin', null, '**/admin');
  await page.goto(BASE + '/admin/projets');
  await shot('15-admin-projets');
  await page.goto(urlIndus + '/sections/p1_identification');
  ok((await page.content()).includes('lecture seule'), 'l\'administrateur consulte les projets en lecture seule');

  ok(erreursJs.length === 0, 'aucune erreur JavaScript pendant la recette' + (erreursJs.length ? ' : ' + erreursJs.join(' | ') : ''));
  await browser.close();
  console.log('Recette complète : OK');
})().catch((e) => { console.error(e); process.exit(1); });
