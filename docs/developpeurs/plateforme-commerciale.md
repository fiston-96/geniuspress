# Plateforme commerciale de GeniusPress

La plateforme commerciale est la partie de GeniusPress qui tourne **chez nous** (l'exploitant) : comptes clients, offres payantes, modèles payants, noms de domaine, crédits IA et licences. Le code est dans `app/Platform/`. Il est livré avec le cœur (AGPL) mais reste **inactif** tant que `GP_PLATFORM=true` n'est pas dans le `.env` : une installation ordinaire de GeniusPress n'expose aucune de ces pages.

Une installation ordinaire (locale ou sur le serveur du client) peut, elle, **utiliser** la plateforme grâce à une **clé de licence** : l'IA passe par notre relais, et les modèles payants s'achètent dans l'espace client.

```
Site GeniusPress du client ──(clé de licence)──▶ Plateforme ──(clé Anthropic)──▶ Claude
   (local, serveur du client,                    geniuspress.site
    ou site hébergé chez nous)                   comptes, crédits, journal
```

## 1. Qui est qui

| Rôle | Où | Connexion |
|---|---|---|
| **Exploitant** (nous) | `/admin/platform` sur le site de la plateforme | administrateur GeniusPress (`users`, rôle `admin`) |
| **Client** de la plateforme | `/compte` (espace client) | table `platform_customers`, garde `customer`, distinct des utilisateurs d'un site |
| **Site** d'un client | n'importe où | clé de licence `gpl_…` (en-tête `Authorization: Bearer`) |

Les comptes clients sont volontairement séparés des utilisateurs (`users`) : un client peut avoir plusieurs sites, et chaque site a ses propres utilisateurs.

## 2. Modèle de données

Toutes les tables commencent par `platform_`. Les montants d'argent sont des **entiers en plus petite unité** de la devise (centimes ; francs pour XOF, XAF, RWF… qui n'ont pas de décimales, voir `Money`). Les crédits IA sont des **entiers en micro-dollars** (1 µ$ = 0,000001 USD), l'unité dans laquelle Anthropic publie ses tarifs par million de jetons : `jetons × prix par million (USD) = coût en µ$`, sans arrondi intermédiaire.

| Table | Rôle | Colonnes principales |
|---|---|---|
| `platform_customers` | comptes clients | nom, e-mail, mot de passe (haché), téléphone, pays, langue, `status` (active/suspended), `trial_used_at`, `ai_balance` (µ$, solde mis en cache) |
| `platform_plans` | offres : hébergement, options, packs de crédits IA | `slug`, `kind` (hosting/option/ai_credits), nom et description FR/EN, `price`, `currency`, `period` (month/year/once), `trial_days`, `ai_credits` (µ$ inclus), `features`, `active` |
| `platform_subscriptions` | abonnements | client, offre, `status` (trialing/active/canceled/expired), `trial_ends_at`, `current_period_end`, `site_reference` (site hébergé, rempli par `app/Hosting`) |
| `platform_template_prices` | modèles payants | `template_id` (identifiant du catalogue), `price`, `currency`, `active`. Un modèle absent de la table est gratuit. |
| `platform_entitlements` | accès achetés | client, `kind` (template), `reference`, commande d'origine, `expires_at` |
| `platform_orders` / `platform_order_items` | commandes et lignes | numéro, `status` (pending/paid/failed/canceled), total, devise ; ligne : `kind` (plan/template/ai_credits/domain_register/domain_renew), `reference`, montant, `fulfilled_at` |
| `platform_payments` | tentatives de paiement | commande, prestataire, moyen (card/mobile_money), opérateur, `reference` du prestataire, `status`, montant |
| `platform_tld_prices` | prix de vente des extensions de domaine | `tld`, prix d'achat 1 an, prix de renouvellement, devise, `active` |
| `platform_domains` | domaines des clients | nom, client, `status`, registraire, `registered_at`, `expires_at` |
| `platform_ai_rates` | **tarifs Claude par modèle**, renseignés par l'exploitant | `model`, libellé, `input_price` et `output_price` (USD par million de jetons), `active` |
| `platform_credit_transactions` | grand livre des crédits IA | client, `amount` (µ$, signé), `balance_after`, `kind` (purchase/usage/grant/adjustment), référence, description |
| `platform_licenses` | clés de licence | client, nom du site, `key_prefix` (public), `key_hash` (SHA-256), `site_url`, `status`, `monthly_cap` (µ$, facultatif), `last_used_at`, `last_ip` |
| `platform_ai_usages` | journal du relais IA | client, licence, action, modèle, jetons d'entrée/sortie, `cost` (coût réel µ$), `billed` (µ$ débités), `status`, IP, durée |

Le multiplicateur de prix de l'IA est le réglage privé `platform_ai_multiplier` (2 par défaut), modifiable dans l'administration. Aucun prix n'est codé en dur : la table des tarifs est vide à l'installation, et un modèle sans tarif actif est **refusé** par le relais.

## 3. Parcours d'achat

1. Le client choisit une offre, un pack de crédits, un modèle payant ou un domaine dans `/compte`.
2. `Checkout` crée une **commande** `pending` (lignes et prix lus en base, jamais dans le formulaire).
3. Le client choisit son moyen de paiement : **Mobile Money** (numéro + opérateur : Orange Money, MTN MoMo, Airtel Money, M-Pesa, Moov, Wave) ou **carte**. `PaymentGateway::start()` renvoie soit une adresse de paiement (page du prestataire), soit « en attente de confirmation sur le téléphone ».
4. Le prestataire prévient la plateforme (webhook `POST /api/platform/v1/payments/{gateway}/webhook`, signature vérifiée par la passerelle) ; le client revient aussi sur `/compte/commandes/{numéro}`. Dans les deux cas, la plateforme **redemande l'état au prestataire** (`verify()`) : un paramètre d'adresse ou un webhook seul ne valide jamais un paiement.
5. Paiement confirmé et montant/devise identiques à la commande → `OrderFulfiller` passe la commande à `paid` **une seule fois** (verrou sur la ligne de commande) et livre chaque ligne :
   - offre → abonnement créé ou prolongé d'une période, crédits IA inclus ajoutés ;
   - pack de crédits → crédit dans le grand livre ;
   - modèle payant → accès (`platform_entitlements`) ;
   - domaine → enregistrement ou renouvellement chez le registraire. En cas d'échec du registraire, la ligne reste non livrée et apparaît dans l'administration (remboursement ou nouvel essai manuel). Voir § 16 pour tout ce qui peut mal se passer.

Interfaces :

- `App\Platform\Payments\PaymentGateway` — `name()`, `methods()`, `start(Payment, array $details)`, `verify(Payment)`, `webhookReference(Request)`. Implémentation de test : `SandboxPaymentGateway` (aucun appel réseau : une page `/compte/paiement-test/{référence}` permet de simuler la réussite ou l'échec). Choix par `GP_PAYMENT_GATEWAY` (défaut `sandbox`).
- `App\Platform\Domains\DomainRegistrar` — `name()`, `check(array $domains)`, `register(string $domain, int $years, array $contact)`, `renew(string $domain, int $years)`. Implémentation de test : `SandboxRegistrar` (règles déterministes, aucun appel réseau). Choix par `GP_DOMAIN_REGISTRAR` (défaut `sandbox`).

**Prestataire de paiement retenu : Monerails** (`MonerailsGateway`, `GP_PAYMENT_GATEWAY=monerails`, documentation : https://docs.monerails.com). Une seule API pour le Mobile Money dans 22 pays africains, dont la RDC (Airtel Money, M-Pesa, Orange Money, Afrimoney, Vodacom).

- Encaissement : `POST /v1/collections` avec `Idempotency-Key` et `client_reference` = notre référence de paiement ; l'identifiant de la collecte est gardé dans `platform_payments.gateway_reference`. État relu par `GET /v1/collections/{id}` (montant et devise comparés à la commande).
- Notifications : `POST /api/platform/v1/payments/monerails/webhook`, à déclarer dans le tableau de bord Monerails (événements `collection.*`). Signature `Monerail-Signature: t=…,v1=…` (HMAC-SHA256 de `t.corps` avec le secret `whsec_…`), horodatage à ±5 minutes.
- Clés dans le `.env` seulement : `GP_MONERAILS_KEY` (`mr_test_…` ou `mr_live_…`) et `GP_MONERAILS_WEBHOOK_SECRET`. Une clé de test est refusée en production (elle validerait des paiements sans argent réel), sauf `GP_PLATFORM_SANDBOX=true`.
- **Limites à connaître** : Monerails n'encaisse **pas les cartes** de nos clients (ses cartes Visa virtuelles sont des cartes que nous détenons, rechargées en cryptomonnaie depuis son tableau de bord) ; en RDC, seul le **CDF** est ouvert (l'USD est « en ouverture ») : les offres vendues en RDC doivent donc avoir un prix en CDF, en francs entiers. Les opérateurs qui valident par code SMS (`requires_otp`) ne sont pas encore pris en charge. Les codes d'opérateurs sont à confirmer avec `GET /v1/operators?currency=CDF&country=CD` avant la mise en service. Monerails n'a pas de SDK PHP : l'intégration utilise le client HTTP de Laravel.
- Pour les cartes : CinetPay, proposé en plus du prestataire principal, si CinetPay les a ouvertes sur le compte (voir § 11).

**À décider par l'exploitant** : le registraire (LWS, OVH, Namecheap, ResellerClub… : API revendeur, extensions africaines comme `.cd`, `.ci`, `.sn`, `.cm`). Chaque implémentation réelle est une classe de plus derrière l'interface ; ses clés vont dans le `.env` uniquement.

## 4. Crédits IA et règle de prix

Pour chaque appel : `coût réel (µ$) = jetons d'entrée × prix d'entrée + jetons de sortie × prix de sortie` (prix du modèle qui a réellement répondu, sinon du modèle demandé), puis **débit = arrondi supérieur (coût réel × multiplicateur)**. Le multiplicateur vaut 2 par défaut : le client paie deux fois le coût réel. Les deux montants sont gardés dans le journal (`cost` et `billed`) pour le suivi de la marge.

- Les packs de crédits sont des offres `kind = ai_credits` : l'exploitant fixe le prix de vente (dans n'importe quelle devise) et le montant de crédits (en USD). Les offres d'hébergement peuvent inclure des crédits.
- `CreditAccount` crédite et débite dans une transaction avec verrou sur le compte client : le solde (`ai_balance`) et le grand livre restent cohérents même avec des appels simultanés.
- **Blocage** : un appel est refusé avant d'atteindre Claude si le solde est nul ou négatif, si la licence a dépassé son plafond mensuel, ou si le client est suspendu. Le site reçoit une réponse 402 et l'affiche en français (`AiException` : « Vos crédits IA sont épuisés… »). Le coût n'étant connu qu'après la réponse, le dernier appel peut rendre le solde légèrement négatif ; le dépassement est repris au prochain rechargement.
- Une réponse refusée par l'IA (`refusal`) est facturée selon les jetons consommés, comme Anthropic la facture ; une erreur du service n'est pas facturée.

## 5. Licences et relais IA

**Clé** : `gpl_` + 12 caractères publics + `_` + 40 caractères aléatoires (alphabet base62, ≈ 238 bits). La partie publique (`key_prefix`) sert à retrouver la licence ; seule l'empreinte SHA-256 de la clé complète est en base, comparée avec `hash_equals`. La clé n'est affichée **qu'une fois**, à la création ; le client peut la révoquer et en créer une autre. Côté site, elle est chiffrée dans les réglages (`gp_license_key`, réglage privé) ou fournie par `GP_LICENSE_KEY`.

**API de la plateforme** (`/api/platform/v1`, sans session ni cookie, JSON) :

| Méthode | Adresse | Rôle |
|---|---|---|
| `GET` | `/account` | client, offre active, solde, modèles proposés (prix facturés), modèles achetés |
| `POST` | `/ai/messages` | relais IA : `{model, system, content, schema, effort, max_tokens, action}` → `{data, usage, model, billed, balance}` |
| `GET` | `/templates/{id}/download` | modèle payant (accès vérifié) |
| `GET` | `/catalog/prices` | prix publics des modèles payants (sans clé) |
| `POST` | `/payments/{gateway}/webhook` | notifications des prestataires de paiement |

**Côté site** : quand une clé de licence est configurée, `LlmGateway` est lié à `App\Platform\Client\PlatformAiGateway`, qui envoie la demande au relais au lieu d'appeler Anthropic (le reste de l'assistant ne change pas). Sinon, `AnthropicGateway` reste utilisé avec la clé Anthropic du site : GeniusPress reste utilisable sans nous.

**Sur la plateforme**, `RelayController` : vérifie la clé, le client, la taille de la demande (`max_tokens` plafonné, contenu limité), le modèle (tarif actif obligatoire) et le solde ; appelle Claude par `LlmGateway` (clé Anthropic de la plateforme, dans le `.env`) ; débite ; écrit le journal ; répond.

Les sites hébergés chez nous (`app/Hosting`) reçoivent une licence comme les autres : un seul chemin pour la facturation.

## 6. Sécurité

- **Clés** : clés de licence hachées, affichées une fois, révocables ; clés des prestataires (Anthropic, paiement, registraire) uniquement dans le `.env`, jamais en base, jamais affichées, jamais dans les journaux ni dans `Setting::publicValues()`.
- **Limites** : relais limité par licence (`GP_RELAY_PER_MINUTE`, 30/min par défaut) et par IP ; `max_tokens` ≤ 32 000 ; demande ≤ 8 Mo (images comprises) ; plafond mensuel facultatif par licence ; connexion et inscription limitées par adresse et machine (5/min), par adresse seule (20/h) et par machine seule (10/min, 100/jour) ; mots de passe de 10 caractères minimum ; demandes IA simultanées : chacune réserve son coût maximal sous verrou (`RelayController::reserve`), le solde moins les réservations doit rester positif.
- **Journaux** : chaque appel relayé (licence, modèle, jetons, coût, débit, IP, durée, statut) ; chaque mouvement de crédits ; chaque paiement. Le **contenu** des demandes IA n'est jamais enregistré.
- **Argent** : prix toujours relus en base ; paiement toujours revérifié auprès du prestataire ; livraison idempotente ; ajustements manuels de crédits par l'exploitant avec motif obligatoire, inscrits au grand livre.
- **Double authentification de la console** : obligatoire pour chaque exploitant (`EnsureOperatorTwoFactor` mène à `/securite` tant qu'elle n'est pas configurée). Appli à code TOTP sans dépendance (`App\Support\Totp`, QR par `App\Commerce\QrCode`), secret chiffré, chaque code accepté une fois, 8 codes de secours (empreintes chiffrées, montrés une fois). Après le mot de passe, 5 minutes pour donner le code (`/connexion/code`, 5 essais/min). Téléphone perdu : code de secours ; lien « Téléphone perdu ? » sur la page du code, qui envoie à l'adresse de l'exploitant un lien signé (30 minutes, une seule fois grâce à `Operator::twoFactorStamp`, page de confirmation avant tout changement, alerte `TwoFactorReset` à tous les exploitants) ; réinitialisation par un autre exploitant (liste des exploitants) ; ou `geniuspress:operator reset-2fa adresse`. Le lien n'est envoyé qu'après le bon mot de passe ; « Mot de passe oublié » reste ouvert à part. Coupée dans les tests par `geniuspress.platform.operator_two_factor` (testée par `OperatorTwoFactorTest`).
- **Sessions** : `auth.session` sur `/admin`, `/compte` et `/console` (un mot de passe changé ferme les autres sessions) ; un client suspendu est déconnecté (`EnsureCustomerActive`), un exploitant désactivé aussi (`EnsureOperatorActive`). Un remboursement marchand redemande le mot de passe. L'empreinte du mot de passe d'un client n'est jamais copiée dans ses sites hébergés. Appels cPanel fixés sur l'adresse publique vérifiée (`PublicAddress`, `CURLOPT_RESOLVE`).
- **Sauvegardes** : celles de `/admin` (`App\Backup\Backups`, dossier `storage/app/backups`) ne contiennent ni ne remplacent les données de la plateforme (tables `platform_*`, réglages `platform_*`, notifications des clients et exploitants) ; la sauvegarde complète du serveur est `geniuspress:backup` (`withPlatform()`, dossier `storage/app/backups-platform`). Signées (HMAC avec `APP_KEY`, jamais incluse), restaurées en une transaction.
- **Isolement** : routes de la plateforme répondant 404 sans `GP_PLATFORM=true` ; administration réservée aux administrateurs ; garde `customer` séparée de celle des utilisateurs du site.

## 7. Interface pour l'essai hébergé (`app/Hosting`)

La session « Essai hébergé » n'utilise que le service `App\Platform\PlatformAccounts` (injection par le conteneur) :

```php
$accounts = app(\App\Platform\PlatformAccounts::class);

$accounts->register(name: 'Amani', email: 'amani@example.org', password: '…'): Customer; // compte client
$accounts->findByEmail('amani@example.org'): ?Customer;
$accounts->trialPlan(): ?Plan;                       // offre d'hébergement proposée à l'essai (réglage exploitant)
$accounts->canStartTrial($customer): bool;           // compte actif, essai jamais utilisé, offre d'essai disponible
$accounts->startTrial($customer, siteReference: 'site-42'): Subscription; // abonnement « trialing », essai marqué utilisé
$accounts->activeSubscription($customer, kind: 'hosting'): ?Subscription; // offre en cours (essai compris)
$accounts->attachSite($subscription, 'site-42'): void;
$accounts->issueLicense($customer, name: 'Site d’essai', siteUrl: 'https://…'): array; // ['license' => License, 'key' => 'gpl_…'] — clé en clair une seule fois
```

Côté facturation, `activatePlan($customer, $plan)` (appelé à la livraison d'une commande payée) transforme un essai en abonnement payé sans en créer un second, la période payée commençant à la fin de l'essai ; `cancel($subscription)` résilie à l'échéance.

`Subscription` expose `isActive()`, `onTrial()`, `endsAt()` (fin de l'essai ou de la période) et `plan` (avec `features`, `kind`). Une `PlatformException` (message en français) signale un refus (essai déjà utilisé, compte suspendu…).

## 8. Configuration (`.env`)

```
GP_PLATFORM=true                 # active la plateforme sur ce serveur
GP_CONSOLE_DOMAIN=               # facultatif : console.geniuspress.site (console à la racine du sous-domaine, section 13)
GP_PLATFORM_CURRENCY=USD         # devise par défaut des offres
GP_PAYMENT_GATEWAY=sandbox       # prestataire par défaut : sandbox | monerails (la console → Paiements l'emporte)
GP_MONERAILS_KEY=…               # facultatif : de préférence dans la console (Paiements), chiffrée
GP_MONERAILS_WEBHOOK_SECRET=…    # idem (whsec_…)
GP_DOMAIN_REGISTRAR=sandbox      # registraire : sandbox | lws
GP_SERVER_IP=78.24.248.103       # IP des sites hébergés : un domaine branché pointe vers elle
GP_LWS_LOGIN=… / GP_LWS_KEY=…    # facultatif : de préférence dans la console (Fournisseurs), clé chiffrée
GP_RELAY_PER_MINUTE=30
ANTHROPIC_API_KEY=…              # clé de la plateforme pour le relais (jamais affichée)

# Côté site d'un client
GP_LICENSE_KEY=…                 # ou dans Réglages → Assistant IA
GP_PLATFORM_URL=https://geniuspress.site
```

## 9. Fournisseurs (LWS) : domaines, hébergement web, mail pro, stockage

GeniusPress revend des services LWS avec sa marge, sans que LWS apparaisse dans l'espace client
(`app/Platform/Suppliers/`). API : https://docs-api.lws.net/fr/api-client/ (en-têtes `X-Auth-Login`,
`X-Auth-Pass`, `X-Test-Mode` ; achats débités sur le compte prépayé, traités en différé).

- **Connexion** : console → Fournisseurs. Identifiant LWS, clé chiffrée (`Crypt`, jamais réaffichée,
  réglages privés `platform_lws_*`), **mode test activé par défaut** (rien n'est créé ni facturé).
  L'IP du serveur doit être autorisée dans l'espace LWS (onglet « Api LWS »).
- **Domaines** (`GP_DOMAIN_REGISTRAR=lws`, `LwsRegistrar`) : achat au nom du client (contact LWS créé
  une fois avec ses vraies coordonnées, exigées avant le paiement, retenu dans `provider_ids`),
  `POST /hosting` offre « domaine ». Renouvellement un an à la fois (`maxRenewYears`). Code de transfert
  envoyé au titulaire par LWS. Zone DNS : `pointTo()` pose les A `@` et `www` vers `GP_SERVER_IP`.
- **Branchement sur un site hébergé** (espace client → Domaines → Brancher) : zone DNS, puis
  `SiteProvisioner::addHost()` (index `storage/hosting/hosts/`). Le certificat et le fichier Nginx du
  domaine sont faits par `scripts/hosting/certificats-essais.sh` (voir essai-heberge.md).
- **Offres partenaires** : offres de type `web_hosting`, `mail`, `storage` avec un fournisseur
  (`lws` ou `manual`), un nom chez LWS (`provider_ref`) et un coût. L'hébergement web LWS est acheté par
  l'API à la livraison ; le mail pro et le stockage (absents de l'API) et tous les renouvellements vont
  dans la file « À livrer » de la console (`platform_services.pending_action`), les exploitants sont
  prévenus, puis le client quand l'équipe marque le service comme livré (`ServiceDesk`).
- **Marges** : coûts synchronisés chaque nuit (`geniuspress:suppliers sync` : extensions et offres
  « lws » ; `LwsCatalog::packages` lit les prix annuels `prices_by_year` et l'ancien format mensuel, et
  rapproche « LWS Perso » de « Perso » ; une formule d'hébergement web introuvable est signalée dans la
  console et, la nuit, aux exploitants, une fois par semaine au plus), taux de change (1 € = x devise) et marge
  conseillée réglés dans la console (`SupplierPricing`). Les prix de vente restent ceux de l'exploitant ;
  « Appliquer les prix conseillés » les recalcule pour les extensions.
- **Solde** : `geniuspress:suppliers balance` chaque heure, alerte aux exploitants sous le seuil (une fois par jour).
- **Registraire choisi dans la console** (Fournisseurs → Vente des noms de domaine, sinon `GP_DOMAIN_REGISTRAR`).
  En production, la vente LWS reste fermée tant que la connexion manque ou que le mode test est coché :
  le client paierait un domaine simulé. « Vérifier un domaine » interroge LWS en lecture seule, même en mode test.
- **Suivi des achats** (`LwsAccounts`, `geniuspress:suppliers domains` chaque nuit, ou bouton de la console) :
  échéance réelle lue chez LWS (`GET /hosting/{domaine}`), renouvellement automatique LWS coupé à la première
  synchronisation (le client renouvelle et paie dans GeniusPress), alerte aux exploitants si un achat payé
  n'apparaît pas sur le compte LWS après 48 heures (une fois par semaine au plus).
- **Offres conseillées** (`LwsOffers`, console → Fournisseurs → « Importer les offres conseillées ») :
  3 hébergements web (Web Essentiel, Pro, Business), 3 mail pro (10, 20, 50 Go, prix par boîte : le client
  choisit le nombre de boîtes) et 4 stockages (250 Go à 2 To), sous le nom GeniusPress, décrites en français
  et en anglais d'après le catalogue public LWS (tarifs normaux hors promotion). Prix conseillé : coût + marge,
  dans la devise des offres si son taux est réglé, sinon en euros ; une réimportation garde les prix réglés
  à la main, sauf « Recalculer ». Points forts par langue (`Plan::featureList()`).
- **Vitrine** : le widget `platform-offers` regroupe les offres par catégorie (site GeniusPress gratuit,
  noms de domaine, hébergement web, mail pro, stockage), avec un titre et une introduction chacune.
- **Rappels d'échéance** (`geniuspress:renewal-reminders`, chaque matin) : domaines à 30, 7 et 1 jour(s),
  services et abonnements à 15 et 3 jours (7 et 1 pour une offre au mois), par la cloche, l'e-mail et le SMS ;
  un rappel par palier, remis à zéro au renouvellement. Ce qui dépasse son échéance passe à l'état « expiré » et
  le client en est prévenu une fois (`Ended`).
- **Renouvellement** : bouton « Renouveler » dès 30 jours avant l'échéance et après elle, même si l'offre n'est plus
  en vente (`Checkout::forService`, `forSubscription`). La commande désigne le service (`meta.service_id`) et garde
  son nombre de boîtes ; des boîtes mail achetées en plus font un service à part.
- **Vitrine** : widget `platform-offers` (déclaré seulement avec `GP_PLATFORM=true`), page Hébergement de
  `website/showcase.php`. La politique de confidentialité (`website/site.php`) nomme LWS comme prestataire.
- Tests : `tests/Feature/Platform/SuppliersTest.php`, API simulée par `Http::fake`, jamais d'appel réel.

## 10. Paiements Mobile Money (Monerails)

`App\Platform\Payments\MonerailsGateway` (https://docs.monerails.com) : encaissement Mobile Money dans les
pays ouverts par l'API (`MonerailsGateway::COUNTRIES`, chacun dans sa devise : CDF, XAF, XOF, GNF, GMD,
UGX, TZS, RWF). Monerails n'encaisse ni les cartes ni l'USD.

- **Console → Paiements** : prestataire actif, clé API et secret de notification (chiffrés, jamais
  réaffichés, refus d'une clé de test en production), adresse de notification à déclarer chez Monerails
  (`/api/platform/v1/payments/monerails/webhook`), essai de connexion (soldes).
- **Devise locale** : le client choisit le pays de son compte Mobile Money ; une commande dans une autre
  devise (USD) est convertie au taux de la console (Fournisseurs → taux de change, 1 € = x) par
  `Checkout::localAmount()`, arrondie à l'unité entière supérieure. Le paiement garde le montant d'origine
  (`original_amount`, `original_currency`) ; `OrderFulfiller` n'accepte que le total exact de la commande,
  ou sa conversion. Un pays sans taux n'est pas proposé.
- **Opérateurs** : liste en direct (`GET /v1/operators` par devise, gardée 10 minutes), liste de repli
  si l'API ne répond pas. Opérateurs à code (OTP, ou code obtenu par USSD) : le paiement attend le code
  (`awaiting = otp`), saisi sur la page de la commande et transmis par `authorize`.
- **Dollars** : la console active l'USD pays par pays (`platform_monerails_usd`), seulement quand Monerails
  l'ouvre (en cours en RD Congo). Le client choisit alors « pays (devise locale) » ou « pays (USD) ». Un
  message rappelle que l'opérateur prélève le solde de la devise choisie, jamais un solde dans une autre devise.
- **Pays du client** (`App\Platform\Countries`) : choisi à l'inscription (suggéré d'après la langue du
  navigateur) ou dans l'espace client ; les prix y sont aussi affichés dans sa devise, à titre indicatif
  (« ≈ 28 704 CDF », composant `x-platform.local-price`), et son pays est présélectionné au paiement.
- Le contenu d'une notification ne suffit jamais : l'état est redemandé à Monerails (montant et devise
  comparés au paiement demandé).
- Tests : `tests/Feature/Platform/MonerailsGatewayTest.php` (Http::fake, aucune clé réelle).

## 11. CinetPay : offres, essais du sandbox et boutiques des marchands

CinetPay n'accepte que les adresses IP déclarées dans son panneau : tous les appels partent donc du serveur de la plateforme (`App\Platform\Payments\CinetPayClient`), jamais des boutiques. Un compte = un pays et sa devise ; clés chiffrées dans `platform_cinetpay_accounts` (console → Paiements). Une clé `sk_test_…` ne vend rien en production : elle ne sert qu'aux essais.

Préfixe des références, lu par l'unique adresse de notification `/api/platform/v1/payments/cinetpay/webhook` : `GPP-` commande de la plateforme, `GPM-` vente d'un marchand, `GPR-` reversement ou remboursement, `GPT-` essai. Les notifications ne sont pas signées : seule la référence est lue, l'état est toujours redemandé à CinetPay.

**Essais du sandbox** (`CinetPayTests`, console → Paiements → Faire les essais) : dépôts et retraits demandés avant le passage en production. La série de 5 opérations est une proposition, la liste exacte étant dans le panneau CinetPay. L'API n'a ni retrait vers une carte, ni transfert en CDF.

**Marchands** (`App\Platform\Merchants`) : l'argent des boutiques arrive sur le compte CinetPay de GeniusPress.

1. *Demande* (`/compte/encaissements`, `Merchants`) : informations, pièces (chiffrées sur le disque privé, consultations notées), contrat (`Contract`, textes `resources/platform/merchant-contract.*.md` modifiables dans la console). Le texte exact accepté, le nom, la date, l'adresse IP et les conditions sont gardés dans `platform_merchant_contracts`.
2. *Examen* (console → Marchands) : accepter, demander un complément, refuser, suspendre. Les pièces d'une demande refusée sont supprimées après 90 jours.
3. *Vente* (`MerchantPayments`) : la boutique ouvre le guichet avec sa licence (`POST /shop-payments`) et relit l'état (`GET /shop-payments/{référence}`) ; `GET /merchant` dit si l'encaissement est ouvert.
4. *Solde* (`MerchantLedger`) : écritures immuables, une par événement ; la vente et la commission deviennent disponibles après le délai du contrat.
5. *Envois* (`MerchantTransfers`) : le montant quitte le solde dès la demande. Un exploitant envoie par CinetPay ou à la main. Une réponse perdue laisse l'envoi « en cours » : jamais de second envoi sans vérification. Un nouveau compte de reversement est validé par un exploitant avant d'être utilisé.

Tâche planifiée `geniuspress:merchants` (toutes les 10 minutes) : paiements dont la notification s'est perdue, envois en cours, pièces à supprimer.

**Avant d'ouvrir les demandes** : accord écrit de CinetPay pour encaisser au nom d'autres vendeurs, contrat relu par un juriste, commission qui couvre les frais de CinetPay. La console demande de le confirmer.

## 12. Messagerie : SMS de la plateforme (Africa's Talking)

`App\Platform\Messaging` : les notifications importantes partent aussi par SMS (en plus de la cloche
et de l'e-mail) quand la console l'active : paiement reçu, service prêt, site créé, fin d'essai,
retrait envoyé (`Notice::sms()`, canal `SmsChannel`, ajouté en dernier : une erreur SMS ne bloque rien).

- **Africa's Talking** (`AfricasTalkingGateway`) : production `POST /version1/messaging/bulk` (JSON),
  bac à sable avec le nom d'utilisateur « sandbox » (aucun vrai SMS). Clé chiffrée, nom d'utilisateur,
  identifiant d'expéditeur (sender ID) dans la console → Messagerie, avec un SMS d'essai et le journal.
- **Pays couverts** : une vingtaine (`COUNTRY_CODES`), pas la RD Congo ni l'Afrique centrale. Hors
  couverture, l'envoi est journalisé « non envoyé » ; un second prestataire s'ajoutera dans `Sms::GATEWAYS`
  (le premier configuré qui couvre le numéro l'envoie).
- **Client** : numéro au format international (« +221… »), réglable avec son pays dans l'espace client ;
  il peut refuser les SMS (`sms_opt_in`). Le journal (`platform_sms_messages`) garde l'état et le coût,
  jamais le texte.
- Tests : `tests/Feature/Platform/MessagingTest.php` (Http::fake, aucun vrai SMS).

## 13. Console d'exploitation sur son sous-domaine

Par défaut, la console est servie sous `/console` sur le domaine principal. Avec `GP_CONSOLE_DOMAIN`,
elle est servie **à la racine de son propre sous-domaine** (ex. `https://console.geniuspress.site/`,
`/connexion`, `/customers`…). Code : `App\Platform\ConsoleHost`, `routes/platform.php`
(`Route::domain(...)`), middleware `ConsoleSession`. Tests : `tests/Feature/Platform/ConsoleDomainTest.php`.

- **Mêmes noms de routes** (`console.*`) : `route('console.login')` donne l'adresse du sous-domaine, y
  compris dans les e-mails (mot de passe oublié des exploitants, notifications) envoyés en ligne de commande.
- **Anciennes adresses** : `geniuspress.site/console/…` redirige en **301** vers le sous-domaine (chemin et
  paramètres gardés, en GET). Toute autre méthode (POST, PUT…) répond 404 : la console ne répond plus
  sur le domaine principal.
- **Le sous-domaine ne sert que la console** : `/admin`, `/compte`, pages publiques → 404.
- **Session à part** : sur le sous-domaine, le cookie de session s'appelle `{SESSION_COOKIE}_console` et
  n'a pas d'attribut `Domain` (limité à ce seul hôte), même si `SESSION_DOMAIN` est mal réglé. Aucun cookie
  partagé avec `/compte`, `/admin` ni les sites hébergés : un exploitant se connecte une fois sur la console.
- **Jamais un site hébergé** : « console » est un identifiant réservé (`Trials::RESERVED`) ; un client ne
  peut pas rattacher cette adresse à son site (`LocalSiteProvisioner::addHost`) ; la page « Site
  introuvable » des adresses `*.{GP_HOSTING_DOMAIN}` ne s'applique pas à la console ; et si
  `GP_CONSOLE_DOMAIN` est aussi passé par nginx (`fastcgi_param`), `HostedBootstrap` ignore cette adresse
  avant même de lire le `.env`.

### Mise en place sur le serveur (avec l'exploitant, rien d'automatique)

1. **DNS** : un enregistrement `A` (et `AAAA` si IPv6) `console` vers l'IP du VPS. Avec l'enregistrement
   générique `A *` des sites hébergés, le nom résout déjà : l'enregistrement explicite reste conseillé
   (il survit à un changement du générique). Vérifier : `dig +short console.geniuspress.site`.
2. **Nginx** : un bloc à part, `/etc/nginx/sites-available/geniuspress-console` (lien dans
   `sites-enabled/`). Un `server_name` exact l'emporte sur le générique `*.geniuspress.site` des sites
   hébergés. Même dossier `public/` et même pool PHP-FPM que le bloc de `geniuspress.site` :

   ```nginx
   server {
       listen 80;
       listen [::]:80;
       server_name console.geniuspress.site;

       location ^~ /.well-known/acme-challenge/ {
           root /var/www/geniuspress/public;
           default_type text/plain;
           try_files $uri =404;
       }
       location / { return 301 https://$host$request_uri; }
   }

   server {
       listen 443 ssl http2;
       listen [::]:443 ssl http2;
       server_name console.geniuspress.site;

       ssl_certificate     /etc/letsencrypt/live/console.geniuspress.site/fullchain.pem;
       ssl_certificate_key /etc/letsencrypt/live/console.geniuspress.site/privkey.pem;

       root /var/www/geniuspress/public;
       index index.php;
       client_max_body_size 32m;
       charset utf-8;

       add_header X-Content-Type-Options nosniff always;
       add_header Referrer-Policy strict-origin-when-cross-origin always;
       add_header X-Frame-Options DENY always;
       add_header Strict-Transport-Security "max-age=31536000" always;
       # Facultatif : console réservée à quelques adresses IP.
       # allow 203.0.113.10; deny all;

       location / {
           try_files $uri $uri/ /index.php?$query_string;
       }

       location ~ ^/index\.php(/|$) {
           include snippets/fastcgi-php.conf;
           fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
           fastcgi_param DOCUMENT_ROOT $realpath_root;
           # Connu de HostedBootstrap avant le .env : cette adresse n'est jamais un site hébergé.
           fastcgi_param GP_CONSOLE_DOMAIN console.geniuspress.site;
           fastcgi_pass unix:/run/php/php8.3-fpm.sock;   # le socket du pool de geniuspress.site
           fastcgi_read_timeout 120;
       }

       location ~ \.php$ { return 404; }
       location ~ /\.(?!well-known) { deny all; }
   }
   ```

   Pour obtenir le premier certificat, activer d'abord le seul bloc `listen 80` (le bloc 443 ne démarre pas
   sans certificat), `nginx -t && systemctl reload nginx`, puis passer à l'étape 3 et ajouter le bloc 443.
3. **Certificat HTTPS** (root) :
   `certbot certonly --webroot -w /var/www/geniuspress/public -d console.geniuspress.site -m <adresse> --agree-tos`
   puis `nginx -t && systemctl reload nginx`. Le renouvellement est celui de certbot (timer systemd) ; ajouter
   `--deploy-hook "systemctl reload nginx"` si aucun crochet ne recharge déjà nginx. Le script
   `certificats-essais.sh` n'est pas concerné (il ne traite que l'index `storage/hosting/hosts/`).
4. **`.env` de la plateforme** :

   ```
   GP_CONSOLE_DOMAIN=console.geniuspress.site
   SESSION_DOMAIN=                  # vide (null) : cookies limités à chaque hôte, jamais « .geniuspress.site »
   SESSION_SECURE_COOKIE=true
   ```

   puis `php artisan optimize:clear` (ou `config:cache` **et** `route:cache` si le déploiement met en cache :
   le domaine est inscrit dans les routes en cache).
5. **Vérifier** : `curl -I https://geniuspress.site/console/customers` → `301` vers
   `https://console.geniuspress.site/customers` ; `https://console.geniuspress.site/` → page de connexion ;
   `https://console.geniuspress.site/admin` → 404 ; `/compte` et `/admin` toujours sur `geniuspress.site`.

**Retour en arrière** : retirer `GP_CONSOLE_DOMAIN` du `.env` (et la ligne `fastcgi_param`), vider les caches :
la console revient sous `/console`. Les exploitants devront se reconnecter dans les deux sens (sessions séparées).

## 14. Factures et confirmation des adresses

- **Factures** (`App\Platform\Invoices`, table `platform_invoices`) : créées au paiement d'une commande, numérotées par année
  (`F-2026-00001`), contenu figé et jamais modifié. PDF fait par `App\Support\Pdf`, sans dépendance, joint à l'e-mail et
  téléchargeable par le client et dans la console. Tant que l'identité du vendeur n'est pas remplie (console → Exploitants et
  réglages → Factures), le client reçoit un **reçu**, pas une facture.
- **Adresse confirmée** (`App\Platform\EmailVerification`) : lien signé valable 3 jours, envoyé à l'inscription. Google et le
  mot de passe oublié confirment aussi l'adresse. Un compte à mot de passe jamais confirmé, repris par Google, perd son ancien
  mot de passe. Exiger la confirmation avant un essai : réglage de la console, inactif par défaut.

## 15. Ne vendre que ce qui peut être livré

`App\Platform\Availability` décide si une offre peut être montrée et payée. Elle ne s'applique qu'en vente réelle (paiement
simulé fermé).

- **Hébergement web automatique** : le fournisseur doit être connecté, hors mode test, avec un solde prépayé d'au moins 1,2 fois
  le coût de l'offre (LWS), ou une formule et une place libres sur le serveur (WHM). État lu chaque heure par
  `geniuspress:availability`, gardé 24 h dans le réglage privé `platform_supply` : sans contrôle récent, l'offre est masquée.
  **Lancer la commande juste après un déploiement.**
- **Offres livrées par l'équipe** (mail pro, stockage, offre « manuelle ») et **renouvellements** : jamais bloqués.
- Le contrôle est fait à l'affichage (`sellable`), à la commande (`assertSellable`) et au paiement (`assertPayable`). La console
  affiche « Masquée » et la raison dans la liste des offres, avec un bouton pour vérifier tout de suite.
- **Textes de la vitrine** : `Availability::facts()` donne les faits (carte, pays, domaines, CinetPay, boutique hébergée, modèles
  payants) à `website/showcase.php` et `website/site.php`. Ils sont lus quand le site est construit : lancer
  `geniuspress:website --import` **sur le serveur** et le refaire quand un moyen de paiement ou la vente de domaines ouvre ou ferme.
- **Ventes en pause** (`sales` : aucun pays où payer chez un prestataire réel) : l'accueil et la page Hébergement annoncent que les
  offres payantes ouvrent bientôt et ne présentent que l'essai gratuit. Ventes ouvertes, seuls les types d'offres en vente (`kinds`,
  `web_start`) sont décrits. Republier la vitrine après avoir fermé ou rouvert les ventes ; seul le bouton de la carte d'offre
  (« Essayer gratuitement » pendant la pause) change tout de suite.

## 16. Paiements perdus, doublons, annulations et remboursements

Règle : le paiement et la commande changent d'état ensemble (`OrderFulfiller::settle`), et de l'argent reçu n'est jamais ignoré.

- **Réponse perdue** au démarrage (`PaymentUncertain`) : le paiement reste en attente, et une nouvelle demande au même numéro est
  refusée pendant 3 minutes. Un paiement classé « échoué » est encore accepté s'il aboutit plus tard.
- **`geniuspress:payments`** (toutes les 10 minutes) : redemande l'état des paiements en attente, reprend les commandes payées dont
  la suite a été interrompue (`processed_at` vide), annule les commandes jamais payées après 14 jours. Un achat déjà commencé chez
  un fournisseur n'est jamais refait seul : l'exploitant vérifie, puis relance la livraison.
- **À examiner** (`platform_payments.review`) : `duplicate` (commande déjà payée), `canceled` (commande annulée), `mismatch` (autre
  montant). Les exploitants sont prévenus ; dans la commande, ils acceptent le paiement ou notent qu'ils l'ont rendu (`settled`).
- **Console → Commandes** : vérifier un paiement, marquer payée (règlement reçu hors du site, avec sa référence), annuler,
  rembourser. Filtre « À traiter ».
- **Remboursements** (`App\Platform\Refunds`, table `platform_refunds`, jamais modifiée) : en entier ou en partie. L'exploitant envoie
  l'argent lui-même et en note la référence ; une commande payée avec le solde d'affiliation y est recréditée tout de suite. Un avoir
  numéroté (`A-2026-00001`) est créé si la commande avait une facture. Remboursée en entier : commission d'affiliation annulée. Case
  « Reprendre aussi ce qui a été livré » : une période de moins, crédits retirés, compte cPanel suspendu, données gardées.

**Sites des offres payées** : « Mes sites » propose la création tant que l'offre le permet. À l'échéance, 3 jours de grâce, puis
lecture seule (`geniuspress:trial expire`) ; un site payé n'est jamais supprimé tout seul. Les demandes IA de l'offre sont comptées
par période payée (`Manifest::aiSince`) ; un pack de crédits acheté lève ce quota (`PlanLimits::withCredits`), le solde fait limite.

## 17. Conditions générales, remboursements, mentions légales

Textes dans `website/legal.php` (français et anglais), construits avec l'identité du vendeur (console → Exploitants et réglages →
Factures) ; sans elle, ces pages n'existent pas. Dès que la page des conditions est publiée (`App\Platform\Legal`), l'inscription et le
paiement demandent de les accepter, et la date est gardée (`terms_accepted_at` du client et de la commande). **À faire relire par un
juriste avant publication.** Un changement des délais dans le code doit être reporté dans ces textes.

## 18. Reste à faire

- `npm run build` au déploiement : les vues de la plateforme utilisent quelques classes Tailwind nouvelles.

- Prestataire des paiements par carte et registraire, après choix de l'exploitant ; validation des paiements Monerails par code SMS.
- CinetPay en USD pour la RDC : la nouvelle API n'a que le CDF pour ce pays (une devise par pays dans son SDK officiel) ; à ajouter si CinetPay ouvre un compte en dollars.
