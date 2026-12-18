# Plan Marketing EVIDENCIA

Application web qui guide les managers en formation EVIDENCIA dans la construction du plan marketing de leur entreprise, en 5 parties, avec export PowerPoint.

**Stack** : Laravel 11 (PHP 8.2+), MySQL / MariaDB, Blade + Alpine.js + Tailwind, police Nunito. Conçue pour un hébergement mutualisé cPanel : ni Node.js ni Docker sur le serveur.

## Avancement

| Étape | Contenu | État |
| --- | --- | --- |
| 1 | Connexion par identifiant, administration, sessions de formation, import CSV | Terminée |
| 2 | Formulaires des parties 1 à 5, sauvegarde automatique | À venir |
| 3 | Adaptation sectorielle (4 cas fictifs, vocabulaire, 4P / 7P, B2B / B2C) | À venir |
| 4 | Export PowerPoint (pptxgenjs) | À venir |
| 5 | Pédagogie (aides, exemples, erreurs fréquentes, cohérence) | À venir |
| 6 | Déploiement sur plan.evidencia.dz, sauvegarde quotidienne | À venir |

## Lancer en local

```bash
composer install && npm install
cp .env.example .env     # puis : DB_CONNECTION=sqlite, APP_DEBUG=true, SESSION_SECURE_COOKIE=false
php artisan key:generate
php artisan migrate --seed   # crée le compte admin (ADMIN_IDENTIFIANT / ADMIN_MOT_DE_PASSE)
npm run build
php artisan serve            # http://localhost:8000
```

## Tests

- `php artisan test` : connexion, blocage après 5 échecs, changement de mot de passe imposé, droits d'administration, import CSV de 20 managers (tout ou rien), confidentialité stricte entre managers d'une même session, duplication de projet.
- `BASE_URL=http://localhost:8000 node tests/e2e/etape1.cjs` : parcours complet dans un vrai navigateur (Playwright), y compris le refus d'un envoi sans jeton CSRF.

## Import CSV des managers

En-tête : `identifiant;nom;prenom;entreprise;email` (point-virgule ou virgule, export Excel accepté). Seuls `nom` et `prenom` sont obligatoires ; un identifiant vide devient `p.nom`. Si une ligne est invalide, rien n'est importé et chaque erreur est indiquée avec son numéro de ligne. Les mots de passe provisoires sont affichés une seule fois (et téléchargeables en CSV), jamais stockés en clair ; chaque manager choisit le sien à la première connexion.

## Contenus pédagogiques

Le dossier `contenus/` contient des fichiers JSON modifiables sans développeur (secteurs proposés et leur famille d'exemple ; d'autres fichiers arriveront aux étapes 3 et 5).

## Déploiement cPanel

Le guide pas à pas sera complété à l'étape 6. Chaque envoi sur GitHub produit, dans l'onglet *Actions*, une archive `plan-marketing-cpanel` prête à déposer.
