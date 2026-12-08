# Mises à jour en un clic : conception et publication

Pour les sites installés depuis le paquet zip. Jamais proposé sur un site hébergé (code partagé), un dépôt Git ou Docker (`GP_UPDATES=false` dans l'image).

## Publier une version

**Une seule fois**, créer la clé de publication, en dehors du projet :

```bash
php artisan geniuspress:release-key /chemin/sur/release.pem
```

La clé publique est écrite dans `resources/release/public-key.txt` : à versionner **avant** de fabriquer le premier paquet public. Un site installé sans elle ne pourra pas se mettre à jour en un clic. La clé privée n'est jamais sur le serveur ni dans le dépôt ; en garder une copie en lieu sûr. La perdre ou la remplacer coupe les mises à jour des sites déjà installés.

**À chaque version** :

1. Changer `version` dans `config/geniuspress.php`.
2. Décrire les nouveautés dans `resources/release/notes.json` : `{"0.2.0": {"fr": ["…"], "en": ["…"]}}`.
3. `npm run build`, puis `php artisan geniuspress:package --key=/chemin/sur/release.pem`.
4. Envoyer `dist/geniuspress-{version}.zip`, **puis** `dist/geniuspress-{version}.json`, dans `dist/` de geniuspress.site.

Sans `--key`, le paquet se télécharge mais n'est proposé à aucun site installé.

## Adresses

- `/telecharger/version.json` : fiche signée de la version la plus récente, 404 s'il n'y en a pas.
- `/telecharger/geniuspress-{version}.zip` : paquet d'une version signée.

La fiche contient un texte JSON (`payload` : version, PHP demandé, taille, SHA-256, nouveautés) et sa signature RSA/SHA-256. Le site vérifie la signature avec la clé livrée dans son code, puis la taille et l'empreinte du paquet : un serveur détourné ne peut rien installer. OpenSSL plutôt que sodium, absent de certains hébergeurs.

## Déroulé (`App\Updates\Updates`)

Une requête par étape, enchaînées par l'écran : `download` → `extract` → `backup` → `install` → `finish`. Travail dans `storage/app/updates`.

- **install** : écrit la page d'attente (modèle `resources/release/guard.stub`) dans `storage/framework/maintenance.php`, que `public/index.php` lit avant tout le reste, puis échange les fichiers (`Swap`). Le site s'appelle ensuite lui-même sur `/up` : une erreur 500 annule tout. S'il ne peut pas s'appeler, on continue. La réponse part sans repasser par Laravel, dont le code vient de changer sur le disque.
- **finish** : déjà avec la nouvelle version ; migrations, cache vidé, réouverture.

`Swap` n'a aucune dépendance. Il renomme des dossiers et n'efface rien ; le retour en arrière se déduit du disque et peut être relancé. `public`, `database`, `plugins`, `bootstrap` et `lang` sont remplacés élément par élément, pour garder ce que le propriétaire y a mis. Les `.htaccess` existants sont toujours gardés : les hébergeurs y écrivent la version de PHP. Une nouveauté nécessaire dans un `.htaccess` doit donc être annoncée dans les notes de version.

La page d'attente laisse passer les requêtes qui portent le jeton (`X-GP-Update`), remet l'ancienne version si l'une d'elles plante, et annule une mise à jour abandonnée (10 minutes ; 30 pendant les migrations).

## Règles pour les versions à venir

- Les routes `admin.updates.step` et `admin.updates.clean`, l'en-tête `X-GP-Update` et le format du journal sont un contrat entre deux versions : l'ancienne commence, la nouvelle termine.
- L'ancien code doit pouvoir tourner après les migrations de la nouvelle version (retour en arrière sans restaurer la base) : ajouter des colonnes ; n'en retirer qu'une version plus tard.
- `/up`, la connexion et l'étape `finish` doivent fonctionner avant les migrations.

Tests : `tests/Feature/UpdatesTest.php`, sur un faux site dans le bac à sable.
