# Boutique et gestion commerciale (lot 3)

Module du cœur, **activable par site** : catalogue, conditionnements, stock multi-dépôts,
fournisseurs et achats, caisse (POS), clients, factures, comptes financiers, dépenses, rapports,
puis boutique en ligne branchée sur le même stock. Code dans `app/Commerce/`, écrans sous
`/admin/boutique`, tables préfixées `shop_`.

## Activation

- Réglage `commerce_enabled` (Réglages › Boutique). Tant qu'il est faux : aucun menu, aucune route
  de la boutique (404), aucun widget boutique dans le builder.
- `App\Commerce\Commerce::available()` : toujours vrai pour un site installé par son propriétaire.
  Sur un site hébergé, le manifeste porte la limite `commerce` (0 = non compris dans l'offre) :
  la console range `commerce` dans les `features` de l'offre (`PlanLimits::FLAGS`), l'essai l'inclut
  pour que le client puisse tester.
- Réglages de la boutique : nom commercial, devise (une par boutique, `App\Commerce\Money`),
  taux de taxe (liste nommée : « TVA 16 % »…), préfixes et compteurs de numérotation, mentions
  des factures et tickets, magasin par défaut.

## Rôles

Les utilisateurs gardent leur rôle du site (`admin`, `editor`, `author`) et reçoivent en plus un
**rôle boutique** (`users.shop_role`) et, au besoin, un magasin (`users.shop_location_id`) :

| Rôle boutique | Peut |
|---|---|
| `manager` (gérant) | tout dans la boutique, y compris réglages, finances et rapports |
| `cashier` (caissier) | caisse de son magasin, ses ventes, clients (création, consultation) |
| `stock` (magasinier) | produits, stock, transferts, inventaires, réceptions d'achats |
| `accountant` (comptable) | factures, paiements, comptes financiers, dépenses, rapports |

Un administrateur du site a tous les droits. Portes (`Gate`) : `shop.manage`, `shop.catalog`,
`shop.stock`, `shop.purchases`, `shop.suppliers`, `shop.pos`, `shop.sales`, `shop.finance`,
`shop.reports`, `shop.refunds` (avoirs, annulation d'un document validé : gérant et comptable).
Un utilisateur rattaché à un magasin ne voit que ce magasin (caisse, stock, ventes).

## Données

Quantités en `decimal(14,3)` (vente au kilo, au litre), montants en `decimal(15,2)` dans la devise
de la boutique. Toute quantité stockée est en **unité de base** du produit.

### Phase 1 — catalogue, stock, fournisseurs, achats

- `shop_locations` : magasins et dépôts (`type` store|warehouse, adresse, téléphone, actif).
- `shop_units` : unités de base (pièce, kg, litre, mètre…), `decimals` autorisés.
- `shop_categories` : arborescence (`parent_id`), image, ordre.
- `shop_products` : nom, `sku`, `barcode`, catégorie, unité de base, prix de vente, coût moyen
  pondéré (`cost_price`, recalculé à chaque réception), taux de taxe, suivi du stock (oui/non :
  un service n'en a pas), seuil d'alerte, actif, visible en ligne, image et description.
- `shop_packagings` (**conditionnements**) : « Carton de 24 », « Pack de 6 », « Sac de 25 kg » :
  `quantity` en unités de base, code-barres propre, prix de vente propre (sinon quantité × prix
  unitaire), conditionnement d'achat et/ou de vente par défaut. La caisse, les factures et les
  achats choisissent un conditionnement ; le stock est mouvementé en unités de base.
- `shop_stocks` : quantité par produit et par magasin/dépôt (unique).
- `shop_stock_movements` : journal **immuable** (entrée initiale, achat, vente, retour, ajustement
  d'inventaire, transfert sortant/entrant, perte) : quantité signée, coût unitaire, document
  d'origine (`source_type`/`source_id`), auteur, note. Le stock se recalcule à partir du journal
  (`php artisan geniuspress:shop-stock --check`).
- `shop_suppliers` : fournisseur (contact, téléphone, e-mail, adresse, n° fiscal, note).
- `shop_purchases` + `shop_purchase_lines` : commande fournisseur → réception (partielle ou
  totale, dans un magasin/dépôt) → stock et coût moyen ; montant dû au fournisseur.
- `shop_transfers` + lignes : transfert entre magasins/dépôts (sortie puis entrée).
- `shop_counts` + lignes : inventaire (quantités comptées → ajustements).

### Phase 2 — caisse, clients, factures

Phase **2a livrée** (clients, documents, règlements, caisse) ; phase **2b livrée** : options du
marchand (lots, variantes, double devise, tarifs, numéros de série, voir plus bas), étiquettes
code-barres, import/export CSV des produits et retours fournisseurs. Tests :
`tests/Feature/CommerceOptionsTest.php`.

- `shop_customers` : client (téléphone, e-mail, adresse, n° fiscal, plafond de crédit `credit_limit` :
  vide = sans limite, 0 = pas de crédit). Données personnelles : jamais dans un export de site.
- `shop_registers` (caisses d'un magasin, une « Caisse 1 » créée d'office) et
  `shop_register_sessions` (ouverture avec fond de caisse, rapport X en cours, clôture Z avec
  montant compté et écart). `Registers::current($user)` : sa propre session ouverte, ou celle de son
  magasin pour un utilisateur rattaché à un magasin ; un utilisateur sans magasin (admin, gérant)
  n'entre jamais dans la session d'un caissier.
- `shop_sales` + `shop_sale_lines` : un seul modèle de document, `type` ticket | invoice | quote
  (devis) | credit_note (avoir) ; numéros `TK`, `FAC`, `DEV`, `AV` par `Sequence` (continus par type et
  par année, jamais réutilisés). Brouillon modifiable → validation (stock sorti) ; un document validé
  n'est plus modifié : l'annulation émet un avoir total, l'avoir partiel choisit les quantités, la
  remise en stock et un remboursement éventuel (`Sales::refundable` : jamais plus que le trop-perçu).
  Devis → facture en un clic.
- `shop_payments` : règlements (espèces, Mobile Money, carte, virement, chèque…) entrants (client) ou
  sortants (remboursement, fournisseur), liés à une vente, à un achat ou seulement au client
  (**acompte**). Les acomptes sont imputés sur les documents ouverts, du plus ancien au plus récent
  (`Payments::allocate`, découpage d'un règlement si besoin). Un règlement annulé reste au journal.
  Solde client = ventes − avoirs − règlements reçus + remboursements.
- `shop_logs` : journal d'audit (annulation, avoir, crédit forcé, prix modifié, remise au-delà du
  plafond, règlement annulé, clôture de caisse).
- Caisse (`/admin/boutique/caisse`) : écran plein format React (`resources/js/pos/`, `calc.js` miroir
  de `Sales::amounts`), catalogue du magasin de la session, recherche et code-barres (produit ou
  conditionnement), remise par ligne ou globale (%/montant), ventes en attente (stockées sur
  l'appareil), client (recherche, création rapide), plusieurs règlements, monnaie rendue, ticket ou
  facture, raccourcis F2/F4/F8/F9. Chaque vente porte un UUID créé sur l'appareil : l'envoi est
  idempotent (même UUID = même vente), base du futur mode hors ligne.
- Impressions (`sales.print`, HTML imprimable, « Enregistrer en PDF » du navigateur — pas de
  bibliothèque PDF) : facture/devis/avoir A4, ticket 80 mm, bon de livraison sans prix, relevé de
  compte client sur une période (solde d'ouverture et solde courant), rapport de caisse X/Z.
- Relances : `ShopDebtReminder` par e-mail (documents dus, échéances, total) ; une erreur d'envoi
  n'interrompt rien. Le SMS viendra avec la messagerie de la boutique.
- Règlements fournisseurs : depuis la fiche d'achat (`purchases.pay`), partiels, reste dû recalculé.
- Réglages « Ventes et caisse » : prix TTC ou HT (`shop_prices_include_tax`), stock négatif autorisé
  (`shop_negative_stock`, refusé par défaut), remise maximale sans gérant (`shop_max_discount`, 10 %),
  échéance des factures (`shop_due_days`) ; liste des caisses par magasin.

### Phase 3 — finances, dépenses, rapports (livrée)

- `shop_accounts` : comptes financiers (caisse, banque, Mobile Money, autre), communs ou propres à un
  magasin, dans la devise de la boutique ou la seconde devise. `Accounts::ensure` crée Caisse, Banque
  et Mobile Money une seule fois et y reprend les règlements déjà enregistrés.
- `shop_transactions` : journal signé et **immuable** des comptes, écrit seulement par
  `App\Commerce\Accounts` (`amount` : devise du compte, `value` : devise de la boutique). Solde = somme
  du journal ; annuler écrit l'inverse (`reverses_id`). Un virement = deux écritures (`group_id`).
- Compte d'un règlement : celui choisi (droit `shop.finance`), sinon celui du magasin pour ce mode de
  règlement (`methods`), sinon le compte commun. Chaque mode garde toujours un compte commun actif
  (`Accounts::uncovered`). Espèces reçues dans un tiroir ouvert : toujours le compte de la caisse ;
  espèces en seconde devise : compte `cash_{devise}`, créé au premier besoin.
- `shop_expenses` (`App\Commerce\Expenses`) : montant, date et compte définitifs, informations
  modifiables, annulation par écriture inverse. Pièce jointe (PDF ou photo, 5 Mo) sur le disque privé,
  servie seulement par le contrôleur. Catégories : `shop_expense_categories`.
- Tiroir : dépense payée avec la caisse, remise vers un compte, ajout de monnaie, depuis la session
  (`registers.move`) ; l'attendu de la clôture en tient compte et l'écart est passé au compte. Une
  session clôturée ne change plus.
- Rapports (`App\Commerce\Reports`, période `App\Commerce\Period`) : résultat (marge − pertes −
  dépenses + autres recettes ± écarts de caisse ; un apport ou une correction de solde n'y entre pas),
  ventes par jour/mois/produit/catégorie/vendeur/magasin/client, stock valorisé, créances et dettes par
  ancienneté, échéancier (`shop_purchases.due_at`), trésorerie, taxes, clôtures, commissions. Chaque
  tableau a la même forme (colonnes typées, lignes, totaux) pour l'écran, l'impression et le CSV
  (`App\Commerce\Csv`, sans formule). Un avoir est déduit à sa date ; sans remise en stock
  (`shop_sales.restocked`), le coût de la marchandise perdue reste dans la marge.
- Magasin : un comptable rattaché à un magasin ne voit que les comptes, dépenses et rapports de
  celui-ci ; les dépenses communes n'entrent que dans le résultat de toute la boutique.

### Phase 4 — boutique en ligne (livrée)

La boutique en ligne vend le **même catalogue et le même stock** que la caisse. Code dans
`app/Commerce/Online/`, réglage `shop_online` (Boutique › Vente en ligne), clés des passerelles
chiffrées dans `shop_gateways` (réglage privé).

- **Adresses** (`App\Site\Permalinks`, mots par langue) : `/boutique` (catalogue, recherche `?q=`,
  tri `?tri=`), `/boutique/categorie/{slug}`, `/boutique/{produit}`, `/panier`, `/commande`
  (coordonnées, livraison, paiement), `/commande/{jeton}` (confirmation et suivi). En anglais :
  `/shop`, `/cart`, `/checkout`. Une page publiée qui porte l'adresse `boutique` l'emporte sur le
  catalogue par défaut (elle peut contenir des grilles de produits). Pages rendues par
  `SiteResponder` (types `shop`, `product`, `cart`, `checkout`, `order`) avec l'en-tête et le pied
  de page du thème ; affichage par défaut aux couleurs et polices du site.
- **Produits en ligne** : `online` (déjà présent), `featured` (mis en avant), `compare_price` (prix
  barré), `gallery` (images de la médiathèque). Un modèle à variantes montre ses choix d'options ;
  la variante choisie est ajoutée au panier. Prix = prix du catalogue (TTC ou HT selon la boutique).
- **Disponibilité** : stock du magasin d'expédition (`location_id`) moins les quantités **réservées**
  par les commandes ouvertes pas encore transformées en vente. Un produit sans suivi de stock
  (service) est toujours disponible ; rupture = bouton désactivé.
- **Panier** : en session (identifiant produit → quantité), formulaires POST qui marchent sans
  JavaScript, amélioré par `site.js` (ajout sans recharger, compteur du widget Panier).
- **Commande** (`shop_orders` + `shop_order_lines`, numéro `CMD` par `Sequence`, jeton public) :
  prix, taxes et frais figés au moment de la commande, recalculés côté serveur ; client retrouvé ou
  créé dans `shop_customers` (e-mail, puis téléphone). Livraison (méthodes nommées, frais, gratuite
  dès un montant) ou retrait dans un magasin choisi (le stock sort alors de ce magasin).
  Statuts : `new` → `confirmed` → `ready` (prête / expédiée) → `completed` ; `cancelled`.
  Paiement : `unpaid` | `paid` | `refunded`.
- **Paiement** : à la livraison ou au retrait (`cod`), virement ou Mobile Money avec instructions
  (`manual`, confirmé par le marchand), en ligne par une passerelle du marchand
  (`App\Commerce\Online\Gateways` : Stripe, Flutterwave, CinetPay, Monerails ; mode test et réel). Le retour
  du client et la notification de la passerelle ne sont jamais crus sur parole : la commande est
  vérifiée auprès de la passerelle avant d'être marquée payée.
  - *CinetPay* : aucune clé dans la boutique (`ManagedGateway`). Le site doit être relié à un compte
    GeniusPress dont la demande d'encaissement est acceptée ; le guichet s'ouvre par l'API de la
    plateforme et l'argent arrive sur le solde du marchand (`plateforme-commerciale.md`, § 11).
  - *Monerails* : pas de page hébergée (`OnsiteGateway`). Le client choisit son opérateur et donne son
    numéro sur la page de sa commande, valide sur son téléphone ou saisit un code ; la page interroge
    `/boutique-en-ligne/commande/{jeton}/etat`. Une seule demande à la fois, gardée dans
    `shop_orders.payment_data` avant l'appel (réponse perdue : retrouvée par `client_reference`).
  - Ces deux passerelles n'encaissent qu'en monnaie locale : pour une boutique en USD ou en EUR, la
    somme est convertie dans la seconde devise au taux du jour (`Gateways::charge`, option « double
    devise »). La commande, la facture et le règlement restent dans la devise de la boutique.
- **Vente et stock** : une commande **confirmée** (par le marchand, ou automatiquement quand elle
  est payée en ligne) devient une facture validée (`Orders::confirm`) : numéro `FAC`, sortie de
  stock du magasin choisi, frais de livraison en ligne à part, règlement enregistré si elle est
  payée. Le plafond de crédit ne bloque pas une commande (crédit forcé). Un produit suivi par
  numéro de série n'est jamais confirmé automatiquement : le paiement en ligne est gardé en
  acompte du client et les numéros sont saisis à la confirmation. Annuler une commande déjà
  facturée émet un avoir (stock remis, droit `shop.refunds`).
- **Widgets** : Grille de produits (`product-grid` : derniers, mis en avant, une catégorie, choix
  manuel ; sur la page boutique, la liste paginée), Catégories (`product-categories`), Fiche
  produit (`product-card`), Bouton d'achat (`buy-button`), Panier (`cart` : icône et compteur,
  pour l'en-tête). Toujours enregistrés (le contenu n'est jamais perdu) ; ils n'affichent rien et
  disparaissent de la palette du builder quand la vente en ligne est fermée.
- **Administration** : `/admin/boutique/commandes` (`OrderController`, droit `shop.sales`, limité au
  magasin de l'utilisateur : filtres par statut, fiche, confirmer, encaisser, prête/expédiée,
  terminée, annuler) et `/admin/boutique/vente-en-ligne` (`OnlineController`, droit `shop.manage`).
  Fiche produit : visible en ligne, vedette, prix barré, galerie. E-mails : `ShopOrderStatus` au
  client (dans la langue de la commande, lien de suivi) et `NewShopOrder` (cloche + e-mail) aux
  administrateurs et gérants ; une erreur d'envoi n'interrompt rien.
- **Routes** : les pages passent par `PublicPageController` → `StorefrontController::page` ; les
  formulaires postent sur `/boutique-en-ligne/panier`, `/boutique-en-ligne/commande`,
  `/boutique-en-ligne/commande/{jeton}/payer` ; notifications des passerelles sur
  `/boutique-en-ligne/notification/{passerelle}` (sans CSRF, seule la référence y est lue).
- **Modèles de sites e-commerce** : 9 modèles du secteur `boutique` (voir `templates/README.md`) avec
  leurs produits. Démonstration : `App\Templates\DemoShop` (base SQLite en mémoire, modèles `shop_*`
  redirigés par `UsesShopConnection`, panier à part, aucune commande). Installation :
  `App\Transfer\ShopImporter` (produits, rayons, livraisons, liens et widgets renumérotés) ; un site dont
  l'offre ne comprend pas le commerce reçoit les pages sans les produits.
- **Présentation** : proportions et style des cartes de la boutique (Vente en ligne › Cartes des
  produits), recherche de produits dans l'en-tête (widget Recherche, « Chercher dans »), compte à
  rebours qui recommence chaque jour, semaine ou mois (« Répéter »).
- **Tests** : `tests/Feature/StorefrontTest.php` (passerelles simulées par `Http::fake`, jamais
  d'appel réel) et `tests/Feature/DemoShopTest.php` (démonstration et installation des modèles).

## Liste de contrôle (rien d'oublié)

Fonctions de base, toujours présentes. ✅ = livré, sinon phase prévue.

**Catalogue et stock**
- ✅ Produits et services, catégories, unités, conditionnements (achat/vente par défaut, code-barres propre)
- ✅ Stock par magasin et dépôt, seuil d'alerte, ajustements (fixer, entrée, sortie, perte, retour)
- ✅ Journal des mouvements immuable, contrôle `geniuspress:shop-stock --check`
- ✅ Transferts entre magasins (vérification du stock disponible), inventaires (seuls les produits comptés changent)
- ✅ Étiquettes code-barres imprimables, import/export CSV des produits

**Fournisseurs et achats**
- ✅ Fiche fournisseur, commandes, réceptions partielles ou totales, coût moyen pondéré, montant dû
- ✅ Règlements fournisseurs partiels ; échéancier des dettes fournisseurs
- ✅ Retour de marchandise au fournisseur (sortie de stock + avoir fournisseur)

**Ventes, factures, clients**
- ✅ Devis → facture (conversion en un clic), bon de livraison, ticket de caisse
- ✅ Facture en **brouillon modifiable** ; une fois validée, elle n'est plus modifiée : on l'annule par un
  **avoir** (total ou partiel), qui remet le stock (au choix) et réduit la dette du client. Numéros jamais réutilisés.
- ✅ **Paiement total, partiel ou nul** : plusieurs règlements par facture, reste dû calculé ; acomptes
  imputés ensuite sur les documents ouverts.
- ✅ **Dettes clients** : solde par client, plafond de crédit (vente refusée au-delà, crédit forcé par un
  gérant, journalisé), factures échues, **relances** par e-mail, encaissement d'une dette depuis la fiche.
  Relance par SMS : avec la messagerie (plus tard).
- ✅ **Fiche client** : coordonnées, n° fiscal, documents, règlements, avoirs, solde, **relevé de compte**
  imprimable sur une période.
- ✅ Retours clients : avoir partiel, remise en stock ou non, remboursement limité au trop-perçu.
- ✅ Remises par ligne ou sur le total (limite par rôle), taxes par ligne, prix modifiable par le gérant seulement.
- ✅ Caisse : sessions avec fond, rapport X, clôture Z et écart.

**Finances et rapports (phase 3)**
- ✅ Comptes financiers, virements entre comptes, dépenses avec pièce jointe, entrées et sorties du tiroir
- ✅ Résultat, ventes, marge, stock valorisé, créances et dettes par ancienneté, trésorerie, taxes, export CSV

**Vente en ligne (phase 4)**
- ✅ Catalogue, fiche produit (galerie, variantes, prix barré), panier, commande, suivi par lien
- ✅ Livraison (modes, frais, gratuité dès un montant) ou retrait en magasin ; stock réservé par les commandes ouvertes
- ✅ Paiement à la livraison, virement / Mobile Money, Stripe, Flutterwave, CinetPay, Monerails (vérifiés auprès de la passerelle)
- ✅ Commande → facture et sortie de stock ; annulation → avoir ; widgets de la boutique dans le builder
- ✅ Favoris, comparaison de produits et codes promo

**Contrôle**
- Droits par rôle et par magasin ; journal d'audit des actions sensibles (annulation, avoir, remise
  au-delà du seuil, ajustement de stock, modification de prix)

## Options activables par le marchand

Chaque boutique choisit ses options (réglage `shop_features`, Réglages de la boutique) : une option
inactive ne montre aucun champ, aucune colonne, aucun écran. Le marchand peut les activer plus tard
sans perdre de données.

| Option | Contenu | Phase |
|---|---|---|
| `lots` — Lots et péremption | n° de lot + date d'expiration à la réception, stock par lot, sortie du plus ancien d'abord (FEFO), alerte avant péremption, perte des lots expirés | 2b ✅ |
| `variants` — Variantes | taille, couleur, parfum… : chaque variante a sa référence, son code-barres, son prix et son stock | 2b ✅ |
| `dual_currency` — Double devise | prix dans la devise de la boutique, paiement aussi dans une seconde devise au taux du jour (saisi par le gérant), monnaie rendue dans l'une ou l'autre, caisse comptée par devise | 2b ✅ |
| `price_lists` — Tarifs | listes de prix (détail, demi-gros, gros…), attribuées à un client ou à un groupe, prix par quantité | 2b ✅ |
| `serials` — Numéros de série | saisis à la réception ou à la vente, retrouvés depuis la vente (garantie, SAV) | 2b ✅ |
| `loyalty` — Fidélité | points par montant acheté, utilisés comme remise à la caisse, carte client à QR code | 3b ✅ |
| `commissions` — Commissions vendeurs | % par vendeur (ou par catégorie), calcul par période dans les rapports | 3 ✅ |
| `offline` — Caisse hors ligne | la caisse vend sans connexion, les ventes partent au retour du réseau | 5 ✅ |

### Fonctionnement des options livrées (phase 2b)

- **Tarifs** (`App\Commerce\Pricing`, miroir `resources/js/pos/pricing.js`) : liste du client, sinon
  liste par défaut ; ligne du produit (ou de son conditionnement, ou du modèle pour une variante) au
  plus grand seuil `min_quantity` atteint, sinon remise de la liste, sinon prix du catalogue. Écran
  `/admin/boutique/tarifs` (gérant), liste choisie sur la fiche client.
- **Variantes** (`App\Commerce\Variants`) : le produit modèle porte `variant_options` (3 options,
  200 combinaisons au plus) et ne se vend ni ne se stocke (`Product::isModel`, `scopeSellable`) ; les
  variantes sont des produits enfants (`parent_id`, `variant_values`, nom « Modèle — v1 / v2 »), avec
  référence, code-barres, prix et stock propres. Les champs communs sont recopiés depuis le modèle ;
  une combinaison retirée est désactivée, jamais supprimée.
- **Lots** (`App\Commerce\Lots`, `shop_lots`) : numéro et péremption saisis à la réception ; chaque
  sortie est découpée par `Stock::moveAll` (un mouvement par lot) en FEFO : lots non périmés du plus
  proche au plus lointain, puis périmés, puis sans date ; le reste va au lot sans numéro.
  `Lots::reconcile` rattache à ce lot l'écart entre stock et somme des lots. Les transferts gardent
  numéro et date, un avoir rend aux lots de la vente, un retour fournisseur prend d'abord les lots de
  l'achat. Écran des lots (bientôt périmés, périmés, perte), alerte au tableau de bord.
- **Numéros de série** (`App\Commerce\Serials`, `shop_serials`, `shop_sale_lines.serials`) : facultatifs
  à la réception, obligatoires à la validation d'une vente (quantité × facteur) ; un numéro inconnu
  est créé vendu, un numéro déjà vendu est refusé. Avoir = retour en stock, transfert = changement de
  magasin, retour fournisseur = « retourné ». Recherche sur l'écran des numéros de série.
- **Double devise** : taux = unités de la seconde devise pour 1 unité de la devise de la boutique
  (`Commerce::secondCurrency`). La session de caisse fixe sa seconde devise à l'ouverture (fond en
  seconde devise) ; un règlement en seconde devise garde `currency`, `foreign_amount`, `rate` et ses
  effets sur le tiroir (`cash_main`, `cash_foreign`). Monnaie rendue dans l'une ou l'autre devise ;
  rapport X/Z et clôture comptés par devise (`Registers::expectedForeign`).
- **Commissions** : taux du vendeur (`users.shop_commission`) ou de la catégorie du produit
  (`shop_categories.commission_rate`, prioritaire), sur les ventes hors taxe ; un avoir réduit la
  commission du vendeur d'origine. Rapport « Commissions des vendeurs ».
- **Fidélité** (`App\Commerce\Loyalty`, `shop_loyalty_entries`) : journal de points immuable et signé,
  solde = somme. Réglages `shop_loyalty_amount` (achat pour 1 point), `shop_loyalty_value` (remise pour
  1 point), `shop_loyalty_min` (solde à atteindre pour utiliser ses points).
  - Gain à la validation de tout ticket ou facture d'un client connu, commandes en ligne comprises, sur
    le total à payer (vente à crédit comprise).
  - Utilisation à la caisse seulement : `reserve` (fiche client verrouillée), `apply` (remise répartie
    sur les lignes, `shop_sale_lines.points_discount`, miroir `calc.js`), `spend`. Cette remise ne compte
    pas dans le plafond du caissier. Prix hors taxe : elle s'applique avant la taxe, comme les autres.
  - Avoir (`reverse`) : gains repris au prorata du montant, points utilisés rendus au prorata des
    articles ; une annulation remet le solde exactement où il était, même option désactivée. Un client
    qui a déjà dépensé des points repris a un solde négatif.
  - Correction par un gérant avec motif (journal d'audit), rapport « Fidélité » (valeur des points en cours).
  - Carte : `shop_customers.card_code`, code au hasard (`GPC` + 14 signes) sans donnée personnelle,
    remplaçable. QR code en SVG par `App\Commerce\QrCode` (sans dépendance ni service extérieur), carte
    seule ou planche A4 de 10. À la caisse, un lecteur 2D « tape » le code dans la recherche de produits
    ou de clients ; l'appareil photo n'est proposé que si le navigateur a `BarcodeDetector` (Chrome sur
    Android et macOS ; pas Windows, Firefox ni Safari) et en HTTPS.
- **Caisse hors ligne** (`App\Commerce\OfflineSales`, `resources/js/pos/offline.js`, `public/pos-sw.js`) : le service
  worker garde la page et ses fichiers, IndexedDB le catalogue et les ventes en attente. Chaque vente a son
  UUID : renvoyée, elle n'est jamais comptée deux fois. À l'arrivée, elle est enregistrée telle qu'elle a eu
  lieu (prix encaissé, heure, vendeur) et les écarts (prix changé, stock négatif) vont au journal. Restent
  à trancher par un gérant : remise ou crédit au-delà du plafond, numéro de série déjà vendu, caisse clôturée
  sans caisse ouverte dans le même magasin. Ni création de client ni points sans connexion. Le ticket remis
  pendant la coupure porte une référence provisoire, gardée sur la vente.
- `Stock::check` (`geniuspress:shop-stock --check`) vérifie aussi la somme des lots et les lots numérotés.

## Favoris, comparaison et codes promo

- **Listes** (`App\Commerce\Online\Lists`) : cookie chiffré `gp_shop_lists` (180 jours, 60 favoris, 4 produits comparés),
  aucun compte ni table. Réglages `favorites` et `compare` de `shop_online`, inactifs sur une boutique déjà réglée.
- **Codes promo** (`App\Commerce\Online\Coupons`, table `shop_coupons`) : pourcentage, montant ou livraison offerte. Le
  code est en session ; la remise est répartie sur les lignes de la commande, donc sur la facture et les taxes. Les limites
  sont revérifiées sous verrou au moment de commander (`reserve`) ; une commande annulée ne compte pas. Une commande
  entièrement offerte est marquée payée sans passer par une passerelle.

## Règles

- Toute écriture d'argent passe par `App\Commerce\Accounts` : jamais de ligne de `shop_transactions`
  créée, modifiée ou supprimée ailleurs.
- Toute écriture de points passe par `App\Commerce\Loyalty`.
- Toute écriture de stock passe par `App\Commerce\Stock` (transaction + verrou de ligne) : jamais
  de mise à jour directe de `shop_stocks`.
- Les documents validés (réception, facture, avoir, clôture) ne sont jamais modifiés ni supprimés ;
  on les annule par un document inverse.
- Montants calculés côté serveur (prix, taxes, remises, totaux) ; le navigateur ne fait qu'afficher.
- Textes de l'interface en français, traduits par `lang/en.json` ; aucun appel réel dans les tests.
