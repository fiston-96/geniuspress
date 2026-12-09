# Sauvegarder, exporter et importer un site

Vos données vous appartiennent. GeniusPress propose deux outils, dans **Système → Sauvegarde** (administrateurs uniquement) :

| | Sauvegarde complète | Export |
|---|---|---|
| Sert à | Remettre **ce** site dans un état enregistré | Déplacer le contenu vers **une autre** installation |
| Contient | Toute la base (comptes, boutique et réglages compris), tous les fichiers envoyés et les justificatifs de la boutique | Pages, articles, médias, thème et réglages publics |

## Sauvegardes complètes

- **Sauvegarder maintenant** crée une sauvegarde, gardée sur le serveur et jamais publique. Téléchargez-en une de temps en temps : une copie sur le même serveur ne protège pas d'une panne de ce serveur.
- **Sauvegarde automatique** : chaque jour ou chaque semaine, en gardant les dernières de votre choix. Sur un site hébergé par GeniusPress, elle est quotidienne sans aucun réglage. Elle fonctionne sans cron, grâce aux visites du site ; un site très peu visité a intérêt à utiliser l'adresse secrète indiquée sous *Tâches planifiées*.
- **Restaurer** remet tout le site dans l'état choisi. L'état actuel est d'abord sauvegardé, puis vous devez vous reconnecter. La restauration se fait d'un seul bloc : si elle échoue en route (coupure, fichier abîmé), le site reste tel qu'il était.
- Chaque sauvegarde est **signée** par votre site : une sauvegarde modifiée après sa création est refusée. Une sauvegarde d'un autre site reste acceptée.
- Sur un site hébergé par GeniusPress, le nombre de sauvegardes gardées est limité (7 automatiques, 3 manuelles), et une sauvegarde plus grande que votre offre n'est pas restaurée.

Une sauvegarde complète contient des données personnelles et des réglages privés : rangez le fichier en lieu sûr. La clé `APP_KEY` du fichier `.env` n'y est **jamais** : gardez-la à part. Sans elle, les clés des prestataires enregistrées dans la sauvegarde sont illisibles sur un autre serveur, et il faut les saisir de nouveau.

En ligne de commande : `php artisan geniuspress:backup`, et pour restaurer : `php artisan geniuspress:backup --restore=nom-de-la-sauvegarde.zip`.

## Ce que contient l'export

| Inclus | Non inclus |
|---|---|
| Toutes les pages, dans toutes les langues, avec leurs liens de traduction | Les comptes utilisateurs et les mots de passe |
| Les brouillons non publiés | La clé API de l'assistant IA |
| Les réglages de référencement (titre et description) | L'historique des versions |
| Les médias (images, PDF) et leurs textes alternatifs | Les plugins (à réinstaller sur le nouveau site) |
| Les articles, avec leurs catégories, étiquettes et images à la une | |
| Les gabarits du thème (en-tête, pied de page, article, archive…) et leurs conditions d'affichage | |
| Les réglages du site : nom, slogan, couleurs, police, langues, menus, blog, présentation de l'organisation | |

## Depuis l'administration

**Menu Sauvegarde** (administrateurs uniquement) :

- **Exporter le site** : un fichier `nom-du-site-date.zip` est téléchargé.
- **Importer un site**, avec deux modes :
  - *Ajouter au site actuel* : les pages et les articles importés s'ajoutent. Une adresse déjà utilisée reçoit un suffixe (`accueil-2`), et votre page d'accueil reste la même. Les catégories de même adresse sont réutilisées.
  - *Remplacer les pages de même adresse* : pour **restaurer une sauvegarde**. Les pages existantes sont écrasées et la page d'accueil importée est reprise.
  - Case *Importer aussi les réglages* : nom, couleurs, police et langues du site exporté.

La taille maximale d'un fichier envoyé dépend de votre hébergeur (elle est indiquée sur la page). Pour un gros site, utilisez la ligne de commande.

## Déménager un site vers une nouvelle installation

À la dernière étape de l'installation, choisissez le point de départ **« Importer un site »** et donnez le fichier zip. Le nouveau site reprend toutes les pages, les médias et les réglages, sauf le nom que vous venez de saisir.

En ligne de commande :

```bash
php artisan geniuspress:install --import=mon-site.zip …
```

## En ligne de commande

```bash
php artisan geniuspress:export                      # dans storage/app/private/exports/
php artisan geniuspress:export /sauvegardes/site.zip
php artisan geniuspress:import site.zip             # ajouter au site actuel
php artisan geniuspress:import site.zip --replace   # restaurer une sauvegarde
php artisan geniuspress:import site.zip --no-settings
```

Pour un export automatique chaque nuit, ajoutez cette commande à la planification de votre serveur (cron).

## Sécurité

L'import ne fait jamais confiance au contenu de l'archive :
- seuls les fichiers attendus sont lus, sans extraction brute ni chemin du type `../` ;
- les médias sont contrôlés comme un envoi normal : types autorisés, taille, images SVG réécrites sans rien d'exécutable ;
- le contenu des pages est nettoyé comme dans le builder : pas de scripts, pas de liens `javascript:` ;
- les réglages sont validés un par un, et une clé API présente dans l'archive est ignorée ;
- les liens vers les images sont réécrits vers les nouveaux fichiers.

Un problème non bloquant (média refusé, langue inconnue…) est signalé dans **Points à vérifier** après l'import.
