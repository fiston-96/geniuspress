# Premiers pas

Ce guide part d'un site qui vient d'être [installé](../installation.md) et va jusqu'à sa mise en ligne.

## L'administration

Ouvrez `/admin` à la suite de l'adresse de votre site et connectez-vous. Le menu de gauche est rangé par usage :

| Groupe | Ce qu'on y fait |
|---|---|
| Contenu | Pages, articles, médias, messages reçus, commentaires |
| Boutique | Caisse, ventes, produits, stock… (si la boutique est activée, voir [Gérer sa boutique](boutique.md)) |
| Design | Modèles de sites, thème (en-tête, pied de page…), apparence |
| Marketing | Statistiques, newsletter, redirections |
| Système | Plugins, sauvegarde, mises à jour, utilisateurs, réglages |

Chacun ne voit que ce que son rôle permet.

## Partir d'un modèle

**Design → Modèles** propose des sites complets, classés par secteur. Chacun peut être visité avant d'être installé. L'installation ajoute ses pages, ses photos et son thème ; il reste à remplacer les textes par les vôtres.

Vous pouvez aussi commencer d'une page vide, ou demander une première version à l'assistant IA (voir [Créer ses pages](creer-ses-pages.md)).

## Régler l'identité du site

- **Système → Réglages** : nom, slogan, logo, couleurs, polices, style des titres, des liens et des boutons, langues, **fuseau horaire**, référencement, adresse qui reçoit les messages des formulaires. Une couleur changée ici change partout où elle est utilisée. Le fuseau horaire (proposé d'après votre appareil, ou d'après votre pays sur un site hébergé) règle l'heure des ventes, les journées des rapports et les publications programmées.
- **Réglages → E-mails** : serveur qui envoie les e-mails du site (messages des formulaires, mot de passe oublié, newsletter, commandes). Sur un site installé vous-même, rien ne part tant qu'il n'est pas réglé : entrez les réglages SMTP de la boîte mail de votre domaine, puis cliquez sur *Tester*. Le mot de passe est chiffré et n'est jamais réaffiché.
- **Design → Apparence** : menus (l'adresse de chaque lien se choisit parmi les pages du site, ou se saisit pour un lien externe), icône du site, en-tête et pied de page simples.
- **Design → Thème** : en-tête et pied de page construits dans le builder, présentation des articles, page introuvable, fenêtres surgissantes.

## Préparer sans être vu

Dans **Réglages → Mode maintenance**, cochez *Afficher « Bientôt disponible » aux visiteurs* : connecté, vous voyez le site normalement. Pendant la préparation, décochez aussi *Autoriser les moteurs de recherche à indexer le site*.

## Travailler à plusieurs

**Système → Utilisateurs** : chaque personne reçoit une invitation par e-mail et choisit elle-même son mot de passe.

| Rôle | Droits |
|---|---|
| Administrateur | Tout le site : contenus, thème, réglages, utilisateurs, sauvegardes |
| Éditeur | Toutes les pages, tous les articles, les catégories et les médias |
| Auteur | Ses propres articles et les médias |

Un rôle de boutique (gérant, caissier, magasinier, comptable) peut s'y ajouter.

## Avant d'ouvrir

1. Relisez le site sur un téléphone.
2. Envoyez-vous un message avec le formulaire de contact : il doit arriver dans **Messages** et dans votre boîte e-mail (sinon, voyez **Réglages → E-mails**).
3. Remplissez le titre et la description de chaque page (**Réglages SEO** dans le builder).
4. Faites une première [sauvegarde](sauvegarde.md) et choisissez une sauvegarde automatique.

## Statistiques et cookies

**Marketing → Statistiques** montre l'audience du site (pages vues, visiteurs, pages les plus vues, sources, appareils) sur 7, 30 ou 90 jours. Elle est mesurée sans cookie ni donnée personnelle : aucune bannière n'est nécessaire. Vos propres visites, quand vous êtes connecté, et les robots ne sont pas comptés.

Vous pouvez y ajouter Google Analytics (son identifiant `G-…`) ou un autre code de suivi (pixel publicitaire…). Ces outils déposent des cookies : une bannière de consentement apparaît alors d'elle-même, et ils ne se chargent qu'après « Accepter ». Indiquez votre page de confidentialité ; un lien vers `#cookies`, dans le pied de page par exemple, permet au visiteur de changer d'avis.

## Redirections

Quand une page ou un article en ligne change d'adresse, l'ancienne adresse mène automatiquement à la nouvelle (redirection 301) : les liens déjà partagés continuent de marcher. **Marketing → Redirections** les liste et permet d'en ajouter (adresses d'un ancien site, lien imprimé…).
5. Retirez le mode maintenance et autorisez l'indexation.
