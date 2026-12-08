# Mettre à jour GeniusPress

## En un clic

Pour un site installé depuis le paquet zip, chez un hébergeur ou sur votre ordinateur.

1. Ouvrez **Système → Mises à jour** (administrateurs). GeniusPress cherche aussi une nouvelle version chaque jour et vous prévient dans la cloche.
2. Lisez les nouveautés, puis cliquez sur **Mettre à jour**.
3. Gardez la page ouverte quelques minutes. Les visiteurs voient une page d'attente pendant l'installation, souvent moins d'une minute.

GeniusPress télécharge la version, vérifie sa signature, sauvegarde votre site, remplace ses fichiers, puis met la base de données à niveau.

| Conservé | Remplacé |
|---|---|
| Pages, articles, produits, ventes, réglages, comptes | Le code de GeniusPress |
| Fichiers envoyés, sauvegardes | Les widgets et les modèles fournis |
| Fichier `.env`, fichiers `.htaccess`, base SQLite | Le plugin d'exemple fourni |
| Vos plugins, vos fichiers ajoutés dans `public/` | |

Ne modifiez pas les fichiers de GeniusPress eux-mêmes : vos changements seraient remplacés. Écrivez plutôt [un plugin](../developpeurs/plugins.md).

## Si quelque chose se passe mal

- **La nouvelle version ne démarre pas, ou la base ne peut pas être mise à niveau** : l'ancienne version est remise en place toute seule.
- **Vous avez fermé la page ou perdu la connexion** : si la mise à jour n'a pas abouti, l'ancienne version revient d'elle-même après quelques minutes, à la visite suivante.
- **Un problème apparaît plus tard** : la sauvegarde « Avant mise à jour » est dans **Système → Sauvegarde**.

## Quand le bouton n'apparaît pas

| Cas | Que faire |
|---|---|
| Docker | `docker compose pull`, puis `docker compose up -d` |
| Dépôt Git | `git pull`, `composer install --no-dev`, `npm ci && npm run build`, `php artisan migrate --force` |
| Le serveur refuse de remplacer les fichiers | Mise à jour à la main, ci-dessous |
| Extension PHP `zip` absente | Activez-la chez votre hébergeur |

Un site hébergé par GeniusPress est mis à jour par nos soins : cet écran n'y figure pas.

## À la main

1. Faites une sauvegarde dans **Système → Sauvegarde** et téléchargez-la.
2. Décompressez le nouveau paquet sur votre ordinateur.
3. Envoyez ses fichiers par-dessus ceux du site, **sauf** `storage/`, `.env` et les fichiers `.htaccess`.
4. Effacez les fichiers `.php` du dossier `bootstrap/cache/`.
5. Lancez `php artisan migrate --force`. Sans ligne de commande, restaurez la sauvegarde que vous venez de faire : la restauration met aussi la base à niveau.

Pour ne plus chercher de nouvelle version, ajoutez `GP_UPDATES=false` au fichier `.env`.
