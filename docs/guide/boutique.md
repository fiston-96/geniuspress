# Gérer sa boutique

La boutique réunit la caisse, les factures, le stock de plusieurs magasins, les achats et les comptes. Elle est facultative : un administrateur l'active dans **Système → Boutique**. Pour vendre sur le site, lisez ensuite [Vendre en ligne](vente-en-ligne.md).

## Mise en route

1. **Réglages de la boutique** : nom commercial, devise, taxes, mention au bas des tickets.
2. **Magasins et dépôts** : chacun a son propre stock. Ajoutez une **caisse** par poste d'encaissement.
3. **Produits** : un par un, ou par **import d'un fichier CSV**. Indiquez le stock de départ et le seuil d'alerte.
4. **Utilisateurs** : donnez un rôle de boutique à chaque personne.

| Rôle | Accès |
|---|---|
| Gérant | Toute la boutique |
| Caissier | Caisse, ventes, clients |
| Magasinier | Produits, stock, achats, fournisseurs |
| Comptable | Ventes, avoirs, achats, finances, rapports |

Une personne peut être limitée à un seul magasin.

## Les options

Activez seulement ce qui vous sert ; une option inactive n'ajoute aucun champ ni écran, et vos données sont gardées si vous la désactivez.

- **Variantes** : taille, couleur, parfum.
- **Lots et péremption** : sortie du lot qui expire le plus tôt, alerte avant péremption.
- **Numéros de série** : garantie et service après-vente.
- **Tarifs** : détail, demi-gros, gros, prix par quantité.
- **Double devise** : encaisser dans une seconde devise au taux du jour.
- **Commissions des vendeurs**.
- **Fidélité** : points et carte client à QR code.
- **Caisse hors ligne**.

## La caisse

Ouvrez une session avec le fond de caisse, puis vendez : recherche, lecteur de code-barres ou toucher d'un produit. Une vente peut être réglée en plusieurs fois ou en plusieurs modes, mise en attente, ou faite à crédit pour un client connu. À la fin, comptez les espèces : la clôture affiche l'écart.

Un caissier ne change pas les prix et ne dépasse pas la remise autorisée : un gérant valide.

### Vendre sans connexion

Avec l'option **Caisse hors ligne**, la caisse continue de vendre quand Internet coupe.

- Ouvrez d'abord la caisse **avec** une connexion, dans un navigateur récent et hors navigation privée : elle prépare l'appareil et le signale quand il est prêt.
- Pendant la coupure, les ventes sont gardées sur l'appareil, avec un ticket provisoire. Elles partent d'elles-mêmes au retour du réseau et reçoivent alors leur numéro.
- **Ne videz pas les données du navigateur** et ne changez pas d'appareil tant que des ventes attendent.
- Sans connexion, on ne peut ni créer un client ni utiliser des points.
- Une vente qui demande une décision (remise trop forte, crédit dépassé, caisse clôturée) reste en attente jusqu'à ce qu'un gérant tranche.

## Factures, devis et avoirs

**Boutique → Ventes** réunit tickets, factures, devis et avoirs, à imprimer en A4 ou en ticket de 80 mm, ou à **envoyer par e-mail** au client (lien valable 60 jours, à imprimer ou enregistrer en PDF). Un document validé ne se modifie plus : on l'annule, en tout ou en partie, par un **avoir**, qui peut remettre les articles en stock. Si le client avait déjà payé, le **trop-perçu** s'affiche sur la vente avec un bouton **Rembourser**, utilisable à tout moment (espèces sorties de la caisse ouverte).

## Clients et crédit

La fiche d'un client montre ses achats, ses règlements et son solde. Fixez un **plafond de crédit** (gérant ou comptable seulement), encaissez une dette, envoyez une relance par e-mail, imprimez un relevé ou sa carte de fidélité. De l'argent reçu sans dette en face (paiement arrivé après une annulation, paiement en double) apparaît comme une avance : **Rembourser l'avance** le rend au client. Le crédit d'un avoir paie d'abord ses autres dettes. Avec l'option **double devise**, une dette se règle aussi dans la seconde devise (par exemple une dette en dollars payée en francs), convertie au taux du jour.

## Stock et achats

- **Achats** : commande au fournisseur, puis réception, totale ou partielle, qui entre en stock. Si le fournisseur ne livrera pas le reste, **Clôturer sans le reste** retire sa valeur de ce que vous lui devez.
- **Transferts** entre magasins, avec réception confirmée.
- **Inventaires** : comptez, les écarts sont calculés. La boutique peut rester ouverte : ce qui est vendu ou reçu après le comptage d'un produit s'ajoute au chiffre compté. Un magasinier ne voit que les inventaires de son magasin.
- **Retours fournisseurs** et **pertes**.

Chaque mouvement est inscrit dans un journal qui ne s'efface pas.

## Finances et rapports

Chaque compte (caisse, banque, Mobile Money) a son journal. Enregistrez vos dépenses avec leur pièce jointe et vos virements entre comptes. Les rapports donnent le résultat, les ventes, la marge, les achats (marchandise reçue, par fournisseur, produit ou catégorie), la valeur du stock, les créances, les dettes, la trésorerie et les taxes, à imprimer ou à télécharger en CSV. Le **Journal** liste les actions sensibles (avoirs, annulations, remises forcées, remboursements, caisses clôturées, documents envoyés, stock corrigé à la main, inventaires validés), filtrables par action, personne et période.
