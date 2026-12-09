# Vendre en ligne

La boutique en ligne vend les produits de [votre boutique](boutique.md), avec le même stock que la caisse.

## Ouvrir la boutique

1. **Boutique → Vente en ligne** : cochez *Ouvrir la boutique en ligne* et choisissez le magasin qui expédie.
2. Sur la fiche de chaque produit à vendre, cochez *Visible dans la boutique en ligne* ; ajoutez des photos et une description.
3. Réglez la **livraison** : un ou plusieurs modes, leurs frais, et le montant à partir duquel elle est offerte. Le **retrait en magasin** peut s'y ajouter.
4. Choisissez les **moyens de paiement**.
5. Passez vous-même une commande d'essai.

Le catalogue est à l'adresse `/boutique`. Dans le builder, les widgets de la boutique placent des produits, des catégories, un bouton d'achat ou le panier sur n'importe quelle page.

## Moyens de paiement

| Moyen | Comment |
|---|---|
| À la livraison ou au retrait | Rien à régler |
| Virement ou Mobile Money | Vos instructions s'affichent ; vous confirmez la réception |
| Stripe, Flutterwave, Monerails | Ouvrez un compte chez le prestataire et collez ses clés |
| CinetPay | Passe par GeniusPress, sans clé, après acceptation de votre demande |

Commencez par les clés de test : aucun argent réel ne circule. Un paiement n'est jamais cru sur parole : GeniusPress redemande son état au prestataire.

**Une devise par compte.** Certains prestataires de Mobile Money n'acceptent que la devise du pays du compte : le franc congolais pour la RDC, le franc CFA pour la Côte d'Ivoire ou le Cameroun, par exemple. Vos prix peuvent rester en dollars : activez l'option **Double devise** et réglez le taux ; le client paie l'équivalent.

## Favoris et comparaison

Deux cases dans **Vente en ligne**. Le visiteur garde des produits avec un cœur et en compare jusqu'à quatre, sans créer de compte. Ses listes restent dans son navigateur.

## Codes promo

**Vente en ligne → Codes promo → Nouveau code promo.**

- Avantage : pourcentage, montant fixe ou livraison offerte.
- Conditions : montant minimal du panier, catégorie de produits, dates de début et de fin.
- Limites : nombre d'utilisations au total et par client. Le client est reconnu par son e-mail ou son téléphone ; une commande annulée ne compte pas.

Le client saisit le code dans son panier. Les commandes passées gardent leur remise si vous supprimez le code.

## Traiter les commandes

Une nouvelle commande apparaît dans **Commandes en ligne** et dans la cloche. La confirmer crée la facture, sort les articles du stock et prévient le client ; l'annuler ensuite crée un avoir et les remet en stock. À chaque étape, le client reçoit un e-mail et peut suivre sa commande par un lien personnel.

Aucun paiement en ligne n'est perdu :
- une commande à payer en ligne, toujours impayée après le **délai de paiement** (48 heures par défaut, dans **Vente en ligne**), est annulée et son stock libéré ;
- un paiement arrivé après une annulation, en double, ou fait sur une ancienne page de paiement est enregistré au crédit du client, et vous êtes prévenu pour le rembourser depuis sa fiche ;
- si le dernier article a été vendu en caisse pendant que le client payait, l'argent est gardé et vous êtes prévenu : complétez le stock puis confirmez, ou annulez et remboursez ;
- une commande encaissée depuis sa facture passe « payée » : le client ne peut plus la payer une seconde fois en ligne. Les espèces reçues pour une commande comptent dans votre caisse ouverte.
