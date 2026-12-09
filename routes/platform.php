<?php

use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\NotificationController;
use App\Platform\Http\Controllers\Admin;
use App\Platform\Http\Controllers\Console;
use App\Platform\Http\Controllers\Customer;
use App\Platform\ConsoleHost;
use App\Platform\Http\Middleware\EnsurePlatformEnabled;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
 * Plateforme commerciale (pages web). Répond 404 sans GP_PLATFORM=true.
 * Voir docs/developpeurs/plateforme-commerciale.md.
 */
Route::middleware(EnsurePlatformEnabled::class)->group(function () {

    // Vitrine : disponibilité et prix d'un nom de domaine, sans compte (widget des offres).
    Route::get('/domaines/disponibilite', \App\Platform\Http\Controllers\DomainSearchController::class)->middleware('throttle:20,1')->name('platform.domains.search');
    // Fichiers téléchargés par l'installateur déposé chez le client (paquet GeniusPress, export du site).
    Route::get('/deploiement/{deployment}/{file}', \App\Platform\Http\Controllers\DeploymentFileController::class)->whereNumber('deployment')->whereIn('file', ['paquet', 'site'])->middleware('throttle:30,1')->name('platform.deployments.file');

    // ─── Espace client ───────────────────────────────────────────────────
    Route::prefix('compte')->name('platform.')->group(function () {
        Route::middleware('guest:customer')->group(function () {
            Route::get('/inscription', [Customer\AuthController::class, 'showRegister'])->name('register');
            Route::post('/inscription', [Customer\AuthController::class, 'register'])->middleware('throttle:platform-auth');
            Route::get('/connexion', [Customer\AuthController::class, 'showLogin'])->name('login');
            Route::post('/connexion', [Customer\AuthController::class, 'login'])->middleware('throttle:platform-auth');

            // Mot de passe oublié (courtier « customers », table platform_password_reset_tokens).
            Route::get('/mot-de-passe-oublie', [PasswordResetController::class, 'request'])->defaults('audience', 'customer')->name('password.request');
            Route::post('/mot-de-passe-oublie', [PasswordResetController::class, 'email'])->defaults('audience', 'customer')->middleware('throttle:6,1')->name('password.email');
            Route::get('/nouveau-mot-de-passe/{token}', [PasswordResetController::class, 'edit'])->defaults('audience', 'customer')->name('password.reset');
            Route::post('/nouveau-mot-de-passe', [PasswordResetController::class, 'update'])->defaults('audience', 'customer')->middleware('throttle:6,1')->name('password.update');

            // « Continuer avec Google » : connexion ou création du compte client.
            Route::get('/google', [GoogleController::class, 'redirect'])->defaults('audience', 'customer')->middleware('throttle:20,1')->name('google.redirect');
            Route::get('/google/retour', [GoogleController::class, 'callback'])->defaults('audience', 'customer')->middleware('throttle:20,1')->name('google.callback');
        });

        // Confirmation de l'adresse e-mail : le lien marche connecté ou non.
        Route::get('/confirmer/{customer}/{hash}', [Customer\EmailVerificationController::class, 'verify'])->whereNumber('customer')->where('hash', '[0-9a-f]{64}')->middleware('throttle:20,1')->name('email.verify');

        // auth.session : un mot de passe changé ferme les sessions ouvertes ailleurs.
        Route::middleware(['auth:customer', 'auth.session', \App\Platform\Http\Middleware\EnsureCustomerActive::class])->group(function () {
            Route::post('/confirmer', [Customer\EmailVerificationController::class, 'send'])->middleware('throttle:3,1,email-verify')->name('email.send');
            Route::post('/deconnexion', [Customer\AuthController::class, 'logout'])->name('logout');

            Route::name('customer.')->group(function () {
                Route::get('/', [Customer\DashboardController::class, 'index'])->name('dashboard');
                Route::get('/credits', [Customer\DashboardController::class, 'credits'])->name('credits');
                Route::get('/mon-compte', [Customer\DashboardController::class, 'account'])->name('account');
                Route::get('/commandes', [Customer\OrderController::class, 'index'])->name('orders');
                Route::put('/pays', [Customer\DashboardController::class, 'country'])->name('country');
                Route::put('/facturation', [Customer\DashboardController::class, 'billing'])->name('billing');
                Route::put('/sms', [Customer\DashboardController::class, 'sms'])->name('sms');
                Route::get('/affiliation', [Customer\ReferralController::class, 'index'])->name('referrals');
                Route::post('/affiliation/retrait', [Customer\ReferralController::class, 'payout'])->middleware('throttle:5,1')->name('referrals.payout');
                // Encaissements : demande de marchand (informations, pièces, contrat), ventes, solde, reversements.
                Route::get('/encaissements', [Customer\MerchantController::class, 'index'])->name('merchant');
                Route::post('/encaissements', [Customer\MerchantController::class, 'start'])->middleware('throttle:10,1,merchant-start')->name('merchant.start');
                Route::put('/encaissements', [Customer\MerchantController::class, 'update'])->middleware('throttle:30,1,merchant-update')->name('merchant.update');
                Route::post('/encaissements/pieces', [Customer\MerchantController::class, 'storeDocument'])->middleware('throttle:30,1,merchant-documents-store')->name('merchant.documents.store');
                Route::get('/encaissements/pieces/{document}', [Customer\MerchantController::class, 'showDocument'])->whereNumber('document')->name('merchant.documents.show');
                Route::delete('/encaissements/pieces/{document}', [Customer\MerchantController::class, 'destroyDocument'])->whereNumber('document')->name('merchant.documents.destroy');
                Route::post('/encaissements/envoyer', [Customer\MerchantController::class, 'submit'])->middleware('throttle:10,1,merchant-submit')->name('merchant.submit');
                Route::post('/encaissements/reversement', [Customer\MerchantController::class, 'payout'])->middleware('throttle:10,1,merchant-payout')->name('merchant.payout');
                Route::post('/encaissements/ventes/{payment}/rembourser', [Customer\MerchantController::class, 'refund'])->whereNumber('payment')->middleware('throttle:10,1,merchant-refund')->name('merchant.refund');
                Route::put('/encaissements/compte', [Customer\MerchantController::class, 'changePayout'])->middleware('throttle:5,1,merchant-account')->name('merchant.account');
                Route::get('/notifications', [NotificationController::class, 'index'])->defaults('audience', 'customer')->name('notifications.index');
                Route::post('/notifications/tout-lire', [NotificationController::class, 'readAll'])->defaults('audience', 'customer')->name('notifications.read');
                Route::get('/notifications/{id}', [NotificationController::class, 'open'])->defaults('audience', 'customer')->whereUuid('id')->name('notifications.open');
                Route::get('/offres', [Customer\ShopController::class, 'plans'])->name('plans');
                Route::post('/offres/{plan:slug}', [Customer\ShopController::class, 'buyPlan'])->name('plans.buy');
                // Hébergement cPanel : cPanel et webmail en un clic, domaine relié à l'hébergement.
                Route::post('/services/{service}/ouvrir/{target}', [Customer\ServiceAccessController::class, 'open'])->whereIn('target', ['cpanel', 'webmail'])->middleware('throttle:20,1')->name('services.open');
                Route::post('/services/{service}/domaine', [Customer\ServiceAccessController::class, 'pointDomain'])->middleware('throttle:10,1')->name('services.domain');
                Route::post('/services/{service}/renouveler', [Customer\ShopController::class, 'renewService'])->middleware('throttle:10,1')->name('services.renew');
                // Installer un site GeniusPress sur un hébergement cPanel, fait par le client lui-même.
                Route::get('/installer-sur-mon-hebergement', [Customer\DeploymentController::class, 'create'])->name('deployments.create');
                Route::post('/installer-sur-mon-hebergement', [Customer\DeploymentController::class, 'store'])->middleware('throttle:10,1')->name('deployments.store');
                Route::get('/installations/{deployment}', [Customer\DeploymentController::class, 'show'])->whereNumber('deployment')->name('deployments.show');
                Route::post('/installations/{deployment}/avancer', [Customer\DeploymentController::class, 'advance'])->whereNumber('deployment')->middleware('throttle:120,1')->name('deployments.advance');
                Route::post('/installations/{deployment}/reessayer', [Customer\DeploymentController::class, 'retry'])->whereNumber('deployment')->middleware('throttle:20,1')->name('deployments.retry');
                Route::get('/modeles', [Customer\ShopController::class, 'templates'])->name('templates');
                Route::post('/modeles/{template}', [Customer\ShopController::class, 'buyTemplate'])->where('template', '[a-z0-9-]{2,60}')->name('templates.buy');
                Route::post('/abonnements/{subscription}/resilier', [Customer\ShopController::class, 'cancel'])->name('subscriptions.cancel');
                Route::post('/abonnements/{subscription}/renouveler', [Customer\ShopController::class, 'renewSubscription'])->middleware('throttle:10,1')->name('subscriptions.renew');

                Route::get('/domaines', [Customer\DomainController::class, 'index'])->name('domains');
                Route::post('/domaines', [Customer\DomainController::class, 'buy'])->middleware('throttle:20,1')->name('domains.buy');
                // Domaine acheté ailleurs, relié à un site hébergé.
                Route::post('/domaines/externes', [Customer\ExternalDomainController::class, 'store'])->middleware('throttle:20,1')->name('domains.external.store');
                Route::post('/domaines/externes/{external}/brancher', [Customer\ExternalDomainController::class, 'connect'])->middleware('throttle:20,1')->name('domains.external.connect');
                Route::delete('/domaines/externes/{external}', [Customer\ExternalDomainController::class, 'destroy'])->name('domains.external.destroy');
                Route::post('/domaines/{domain}/renouveler', [Customer\DomainController::class, 'renew'])->name('domains.renew');
                Route::post('/domaines/{domain}/brancher', [Customer\DomainController::class, 'connect'])->middleware('throttle:10,1')->name('domains.connect');
                Route::post('/domaines/{domain}/debrancher', [Customer\DomainController::class, 'disconnect'])->name('domains.disconnect');
                // Gestion d'un domaine par son propriétaire : zone DNS, serveurs de noms, redirection, verrou.
                Route::get('/domaines/{domain}/gerer', [Customer\DomainManageController::class, 'show'])->name('domains.manage');
                // Un seul compteur pour toutes les modifications (chaque action appelle le registraire).
                Route::middleware('throttle:60,1')->group(function () {
                    Route::post('/domaines/{domain}/dns', [Customer\DomainManageController::class, 'storeRecord'])->name('domains.records.store');
                    Route::put('/domaines/{domain}/dns/{record}', [Customer\DomainManageController::class, 'updateRecord'])->where('record', '[0-9A-Za-z_-]{1,40}')->name('domains.records.update');
                    Route::delete('/domaines/{domain}/dns/{record}', [Customer\DomainManageController::class, 'destroyRecord'])->where('record', '[0-9A-Za-z_-]{1,40}')->name('domains.records.destroy');
                    Route::put('/domaines/{domain}/serveurs-de-noms', [Customer\DomainManageController::class, 'nameservers'])->name('domains.nameservers');
                    Route::match(['put', 'delete'], '/domaines/{domain}/redirection', [Customer\DomainManageController::class, 'redirect'])->name('domains.redirect');
                    Route::put('/domaines/{domain}/verrou', [Customer\DomainManageController::class, 'lock'])->name('domains.lock');
                });
                Route::post('/domaines/{domain}/code-transfert', [Customer\DomainController::class, 'authCode'])->middleware('throttle:platform-authcode')->name('domains.authcode');

                Route::get('/commandes/{order:number}', [Customer\OrderController::class, 'show'])->name('orders.show');
                Route::get('/commandes/{order:number}/facture', [Customer\OrderController::class, 'invoice'])->middleware('throttle:30,1,invoice')->name('orders.invoice');
                Route::get('/commandes/{order:number}/avoirs/{refund}', [Customer\OrderController::class, 'creditNote'])->whereNumber('refund')->middleware('throttle:30,1,invoice')->name('orders.credit-note');
                Route::post('/commandes/{order:number}/payer', [Customer\OrderController::class, 'pay'])->middleware('throttle:10,1')->name('orders.pay');
                Route::post('/commandes/{order:number}/verifier', [Customer\OrderController::class, 'check'])->middleware('throttle:20,1')->name('orders.check');
                Route::post('/commandes/{order:number}/code', [Customer\OrderController::class, 'authorizePayment'])->middleware('throttle:platform-otp')->name('orders.authorize');

                Route::post('/licences', [Customer\LicenseController::class, 'store'])->middleware('throttle:10,1')->name('licenses.store');
                Route::delete('/licences/{license}', [Customer\LicenseController::class, 'destroy'])->name('licenses.destroy');

                // « Connecter mon compte GeniusPress » depuis l'administration d'un site.
                Route::get('/connecter-un-site', [Customer\ConnectSiteController::class, 'show'])->name('connect');
                Route::post('/connecter-un-site', [Customer\ConnectSiteController::class, 'approve'])->middleware('throttle:20,1')->name('connect.approve');
                Route::post('/connecter-un-site/refuser', [Customer\ConnectSiteController::class, 'deny'])->name('connect.deny');
            });

            // Prestataire de test : simulation du paiement (jamais en production sauf GP_PLATFORM_SANDBOX=true).
            Route::get('/paiement-test/{payment:reference}', [Customer\SandboxController::class, 'show'])->name('sandbox.show');
            Route::post('/paiement-test/{payment:reference}', [Customer\SandboxController::class, 'complete'])->name('sandbox.complete');
        });
    });

    // ─── Administration de l'exploitant ──────────────────────────────────
    // ─── Console d'exploitation (module séparé du CMS, comptes « operator ») ───
    // Sous /console, ou à la racine de son sous-domaine (GP_CONSOLE_DOMAIN, voir App\Platform\ConsoleHost).
    $consoleDomain = ConsoleHost::domain();
    $console = fn () => $consoleDomain !== null ? Route::domain($consoleDomain) : Route::prefix('console');

    $console()->name('console.')->middleware('guest:operator')->group(function () {
        Route::get('/connexion', [Console\AuthController::class, 'show'])->name('login');
        Route::post('/connexion', [Console\AuthController::class, 'login'])->middleware('throttle:platform-auth');
        Route::get('/connexion/code', [Console\AuthController::class, 'challenge'])->name('two-factor.challenge');
        Route::post('/connexion/code', [Console\AuthController::class, 'verify'])->middleware('throttle:5,1');
        Route::post('/connexion/code/telephone-perdu', [Console\AuthController::class, 'lostDevice'])->middleware('throttle:3,10')->name('two-factor.lost');
        Route::get('/mot-de-passe-oublie', [PasswordResetController::class, 'request'])->defaults('audience', 'operator')->name('password.request');
        Route::post('/mot-de-passe-oublie', [PasswordResetController::class, 'email'])->defaults('audience', 'operator')->middleware('throttle:6,1')->name('password.email');
        Route::get('/nouveau-mot-de-passe/{token}', [PasswordResetController::class, 'edit'])->defaults('audience', 'operator')->name('password.reset');
        Route::post('/nouveau-mot-de-passe', [PasswordResetController::class, 'update'])->defaults('audience', 'operator')->middleware('throttle:6,1')->name('password.update');
    });

    // Lien « téléphone perdu » reçu par e-mail (signé, 30 minutes, une fois).
    $console()->name('console.')->middleware(['signed', 'throttle:10,1'])->group(function () {
        Route::get('/securite/recuperer/{operator}', [Console\TwoFactorController::class, 'recoverForm'])->name('two-factor.recover');
        Route::post('/securite/recuperer/{operator}', [Console\TwoFactorController::class, 'recover']);
    });

    $console()->name('console.')->middleware(['auth:operator', 'auth.session', \App\Platform\Http\Middleware\EnsureOperatorActive::class, \App\Platform\Http\Middleware\EnsureOperatorTwoFactor::class])->group(function () {
        Route::post('/deconnexion', [Console\AuthController::class, 'logout'])->name('logout');
        // Double authentification (obligatoire : tant qu'elle n'est pas configurée, la console mène ici).
        Route::get('/securite', [Console\TwoFactorController::class, 'show'])->name('two-factor.show');
        Route::post('/securite', [Console\TwoFactorController::class, 'confirm'])->middleware('throttle:10,1')->name('two-factor.confirm');
        Route::post('/securite/codes-de-secours', [Console\TwoFactorController::class, 'recovery'])->middleware('throttle:10,1')->name('two-factor.recovery');
        Route::put('/exploitants/{operator}/double-authentification', [Console\TwoFactorController::class, 'reset'])->name('operators.two-factor');
        Route::get('/notifications', [NotificationController::class, 'index'])->defaults('audience', 'operator')->name('notifications.index');
        Route::post('/notifications/tout-lire', [NotificationController::class, 'readAll'])->defaults('audience', 'operator')->name('notifications.read');
        Route::get('/notifications/{id}', [NotificationController::class, 'open'])->defaults('audience', 'operator')->whereUuid('id')->name('notifications.open');

        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        // Affiliation : réglages, commissions, retraits Mobile Money.
        Route::get('/affiliation', [Console\ReferralController::class, 'index'])->name('referrals.index');
        Route::put('/factures/reglages', [Console\OperatorController::class, 'invoices'])->name('invoices.settings');
        Route::put('/affiliation/reglages', [Console\ReferralController::class, 'settings'])->name('referrals.settings');
        Route::post('/affiliation/commissions/{commission}/annuler', [Console\ReferralController::class, 'cancel'])->name('referrals.cancel');
        Route::post('/affiliation/retraits/{payout}/envoye', [Console\ReferralController::class, 'paid'])->name('referrals.payouts.paid');
        Route::post('/affiliation/retraits/{payout}/refuser', [Console\ReferralController::class, 'reject'])->name('referrals.payouts.reject');

        // Marchands : demandes d'encaissement CinetPay, pièces, contrat, soldes, reversements et remboursements.
        Route::get('/marchands', [Console\MerchantController::class, 'index'])->name('merchants.index');
        Route::put('/marchands/reglages', [Console\MerchantController::class, 'settings'])->name('merchants.settings');
        Route::put('/marchands/contrat', [Console\MerchantController::class, 'contract'])->name('merchants.contract');
        Route::get('/marchands/{merchant}', [Console\MerchantController::class, 'show'])->whereNumber('merchant')->name('merchants.show');
        Route::post('/marchands/{merchant}/decision', [Console\MerchantController::class, 'decide'])->whereNumber('merchant')->name('merchants.decide');
        Route::post('/marchands/{merchant}/compte', [Console\MerchantController::class, 'payoutAccount'])->whereNumber('merchant')->name('merchants.payout');
        Route::post('/marchands/{merchant}/correction', [Console\MerchantController::class, 'adjust'])->whereNumber('merchant')->name('merchants.adjust');
        Route::get('/marchands/pieces/{document}', [Console\MerchantController::class, 'document'])->whereNumber('document')->middleware('throttle:60,1,merchants-document')->name('merchants.document');
        Route::get('/marchands/contrats/{contract}', [Console\MerchantController::class, 'signed'])->whereNumber('contract')->name('merchants.signed');
        Route::post('/marchands/ventes/{payment}/rembourser', [Console\MerchantController::class, 'refund'])->whereNumber('payment')->name('merchants.refund');
        Route::post('/marchands/envois/{transfer}/{action}', [Console\MerchantController::class, 'transfer'])->whereNumber('transfer')->whereIn('action', ['cinetpay', 'verifier', 'remettre', 'envoye', 'refuser'])->middleware('throttle:30,1,merchants-transfer')->name('merchants.transfer');

        Route::get('/customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/{customer}', [Admin\CustomerController::class, 'show'])->name('customers.show');
        Route::put('/customers/{customer}/status', [Admin\CustomerController::class, 'status'])->name('customers.status');
        Route::post('/customers/{customer}/credits', [Admin\CustomerController::class, 'credits'])->name('customers.credits');
        Route::delete('/licenses/{license}', [Admin\CustomerController::class, 'revokeLicense'])->name('licenses.revoke');
        Route::put('/licenses/{license}/cap', [Admin\CustomerController::class, 'licenseCap'])->name('licenses.cap');

        Route::get('/plans', [Admin\PlanController::class, 'index'])->name('plans.index');
        Route::get('/plans/create', [Admin\PlanController::class, 'create'])->name('plans.create');
        Route::post('/plans', [Admin\PlanController::class, 'store'])->name('plans.store');
        Route::post('/plans/verifier', [Admin\PlanController::class, 'checkAvailability'])->middleware('throttle:10,1')->name('plans.availability');
        Route::get('/plans/{plan}/edit', [Admin\PlanController::class, 'edit'])->name('plans.edit');
        Route::put('/plans/{plan}', [Admin\PlanController::class, 'update'])->name('plans.update');

        Route::get('/pricing', [Admin\PricingController::class, 'index'])->name('pricing.index');
        Route::put('/pricing/settings', [Admin\PricingController::class, 'settings'])->name('pricing.settings');
        Route::post('/pricing/ai-rates', [Admin\PricingController::class, 'storeRate'])->name('pricing.rates.store');
        Route::put('/pricing/ai-rates/{rate}', [Admin\PricingController::class, 'updateRate'])->name('pricing.rates.update');
        Route::delete('/pricing/ai-rates/{rate}', [Admin\PricingController::class, 'destroyRate'])->name('pricing.rates.destroy');
        Route::post('/pricing/templates', [Admin\PricingController::class, 'storeTemplate'])->name('pricing.templates.store');
        Route::delete('/pricing/templates/{price}', [Admin\PricingController::class, 'destroyTemplate'])->name('pricing.templates.destroy');
        Route::post('/pricing/tlds', [Admin\PricingController::class, 'storeTld'])->name('pricing.tlds.store');
        Route::delete('/pricing/tlds/{tld}', [Admin\PricingController::class, 'destroyTld'])->name('pricing.tlds.destroy');

        Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{order}/facture', [Admin\OrderController::class, 'invoice'])->name('orders.invoice');
        Route::post('/orders/{order}/deliver', [Admin\OrderController::class, 'deliver'])->name('orders.deliver');
        Route::post('/orders/{order}/annuler', [Admin\OrderController::class, 'cancel'])->name('orders.cancel');
        Route::post('/orders/{order}/payee', [Admin\OrderController::class, 'markPaid'])->name('orders.paid');
        Route::post('/orders/{order}/rembourser', [Admin\OrderController::class, 'refund'])->name('orders.refund');
        Route::get('/orders/{order}/avoirs/{refund}', [Admin\OrderController::class, 'creditNote'])->whereNumber('refund')->name('orders.credit-note');
        Route::post('/orders/{order}/paiements/{payment}/verifier', [Admin\OrderController::class, 'verify'])->middleware('throttle:30,1,orders-verify')->name('orders.payments.verify');
        Route::post('/orders/{order}/paiements/{payment}/accepter', [Admin\OrderController::class, 'accept'])->name('orders.payments.accept');
        Route::post('/orders/{order}/paiements/{payment}/rendre', [Admin\OrderController::class, 'refundExtra'])->name('orders.payments.refund');

        Route::get('/domains', [Admin\OrderController::class, 'domains'])->name('domains.index');

        // Intégrations : état de chaque service, clés IA (Anthropic) et Google, e-mail d'essai.
        Route::get('/integrations', [Console\IntegrationController::class, 'index'])->name('integrations.index');
        Route::put('/integrations', [Console\IntegrationController::class, 'settings'])->name('integrations.settings');
        Route::put('/integrations/email', [Console\IntegrationController::class, 'mailSettings'])->name('integrations.mailer');
        Route::post('/integrations/email-essai', [Console\IntegrationController::class, 'mailTest'])->middleware('throttle:5,1')->name('integrations.mail');

        // Paiements : prestataire actif, clés Monerails, essai de connexion.
        Route::get('/paiements', [Console\PaymentController::class, 'index'])->name('payments.index');
        Route::put('/paiements/reglages', [Console\PaymentController::class, 'settings'])->name('payments.settings');
        Route::post('/paiements/test', [Console\PaymentController::class, 'test'])->middleware('throttle:10,1')->name('payments.test');

        // CinetPay : comptes par pays, essais du sandbox avant la production.
        Route::put('/paiements/cinetpay', [Console\CinetPayController::class, 'settings'])->name('payments.cinetpay');
        Route::post('/paiements/cinetpay/comptes', [Console\CinetPayController::class, 'store'])->name('payments.cinetpay.store');
        Route::delete('/paiements/cinetpay/comptes/{country}', [Console\CinetPayController::class, 'destroy'])->where('country', '[A-Z]{2}')->name('payments.cinetpay.destroy');
        Route::post('/paiements/cinetpay/comptes/{country}/test', [Console\CinetPayController::class, 'test'])->where('country', '[A-Z]{2}')->middleware('throttle:10,1,payments-cinetpay-test')->name('payments.cinetpay.test');
        Route::get('/paiements/cinetpay/essais', [Console\CinetPayController::class, 'tests'])->name('payments.tests');
        Route::post('/paiements/cinetpay/essais/depot', [Console\CinetPayController::class, 'deposit'])->middleware('throttle:20,1,payments-tests-deposit')->name('payments.tests.deposit');
        Route::post('/paiements/cinetpay/essais/retrait', [Console\CinetPayController::class, 'withdraw'])->middleware('throttle:20,1,payments-tests-withdraw')->name('payments.tests.withdraw');
        Route::post('/paiements/cinetpay/essais/{test}/verifier', [Console\CinetPayController::class, 'check'])->whereNumber('test')->middleware('throttle:60,1,payments-tests-check')->name('payments.tests.check');

        // Messagerie : SMS de la plateforme (Africa's Talking).
        Route::get('/messagerie', [Console\MessagingController::class, 'index'])->name('messaging.index');
        Route::put('/messagerie/reglages', [Console\MessagingController::class, 'settings'])->name('messaging.settings');
        Route::post('/messagerie/test', [Console\MessagingController::class, 'test'])->middleware('throttle:5,1')->name('messaging.test');

        // Fournisseurs (LWS) : connexion, coûts et marges, file de livraison des services.
        Route::get('/fournisseurs', [Console\SupplierController::class, 'index'])->name('suppliers.index');
        Route::put('/fournisseurs/reglages', [Console\SupplierController::class, 'settings'])->name('suppliers.settings');
        Route::post('/fournisseurs/taux', [Console\SupplierController::class, 'rates'])->middleware('throttle:10,1')->name('suppliers.rates');
        Route::post('/fournisseurs/test', [Console\SupplierController::class, 'test'])->middleware('throttle:10,1')->name('suppliers.test');
        Route::post('/fournisseurs/synchroniser', [Console\SupplierController::class, 'sync'])->middleware('throttle:10,1')->name('suppliers.sync');
        Route::post('/fournisseurs/extensions/prix-conseilles', [Console\SupplierController::class, 'applyTldPrices'])->name('suppliers.tlds.apply');
        Route::post('/fournisseurs/offres', [Console\SupplierController::class, 'importOffers'])->name('suppliers.offers.import');
        Route::post('/fournisseurs/domaine', [Console\SupplierController::class, 'checkDomain'])->middleware('throttle:20,1')->name('suppliers.domain.check');
        Route::post('/fournisseurs/domaines/synchroniser', [Console\SupplierController::class, 'syncDomains'])->middleware('throttle:5,1')->name('suppliers.domains.sync');
        Route::put('/fournisseurs/cpanel', [Console\SupplierController::class, 'whm'])->name('suppliers.whm');
        Route::post('/fournisseurs/cpanel/test', [Console\SupplierController::class, 'whmTest'])->middleware('throttle:10,1')->name('suppliers.whm.test');
        Route::post('/fournisseurs/services/{service}/cpanel', [Console\SupplierController::class, 'provision'])->middleware('throttle:10,1')->name('suppliers.services.provision');
        Route::put('/fournisseurs/services/{service}/suspension', [Console\SupplierController::class, 'suspend'])->middleware('throttle:20,1')->name('suppliers.services.suspend');
        Route::post('/fournisseurs/services/{service}/livre', [Console\SupplierController::class, 'done'])->name('suppliers.services.done');
        Route::post('/fournisseurs/services/{service}/echec', [Console\SupplierController::class, 'fail'])->name('suppliers.services.fail');
        Route::get('/usage', [Admin\UsageController::class, 'index'])->name('usage.index');

        // Sites hébergés (*.geniuspress.site) : ouvrir pour l'assistance, suspendre, prolonger, supprimer.
        Route::get('/sites', [Console\SiteController::class, 'index'])->name('sites.index');
        Route::post('/sites/{site}/ouvrir', [Console\SiteController::class, 'open'])->middleware('throttle:20,1')->name('sites.open');
        Route::post('/sites/{site}/suspendre', [Console\SiteController::class, 'suspend'])->name('sites.suspend');
        Route::post('/sites/{site}/retablir', [Console\SiteController::class, 'resume'])->name('sites.resume');
        Route::post('/sites/{site}/prolonger', [Console\SiteController::class, 'extend'])->name('sites.extend');
        Route::delete('/sites/{site}', [Console\SiteController::class, 'destroy'])->name('sites.destroy');

        // Comptes cPanel du serveur revendeur : espace occupé, ouverture, suspension, formule.
        Route::get('/cpanel', [Console\CpanelController::class, 'index'])->name('cpanel.index');
        Route::get('/cpanel/{user}/ouvrir', [Console\CpanelController::class, 'open'])->where('user', '[a-z0-9]+')->middleware('throttle:20,1')->name('cpanel.open');
        Route::put('/cpanel/{user}/suspension', [Console\CpanelController::class, 'suspend'])->where('user', '[a-z0-9]+')->middleware('throttle:20,1')->name('cpanel.suspend');
        Route::put('/cpanel/{user}/formule', [Console\CpanelController::class, 'package'])->where('user', '[a-z0-9]+')->middleware('throttle:20,1')->name('cpanel.package');

        // Installations « mon site sur mon hébergement ».
        Route::get('/installations', [Console\DeploymentController::class, 'index'])->name('deployments.index');
        Route::post('/installations/{deployment}/reprendre', [Console\DeploymentController::class, 'retry'])->name('deployments.retry');
        Route::post('/installations/{deployment}/avancer', [Console\DeploymentController::class, 'advance'])->middleware('throttle:120,1')->name('deployments.advance');

        // Exploitants de la console et réglages généraux de la plateforme.
        Route::get('/exploitants', [Console\OperatorController::class, 'index'])->name('operators.index');
        Route::post('/exploitants', [Console\OperatorController::class, 'store'])->middleware('throttle:10,1')->name('operators.store');
        Route::post('/exploitants/{operator}/lien', [Console\OperatorController::class, 'resend'])->middleware('throttle:10,1')->name('operators.resend');
        Route::put('/exploitants/{operator}/etat', [Console\OperatorController::class, 'status'])->name('operators.status');
        Route::put('/reglages', [Console\OperatorController::class, 'settings'])->name('operators.settings');
        // Finances de l'IA : crédits vendus, consommation, coût réel, marge, par client et par site.
        Route::get('/credits-ia', [Console\AiFinanceController::class, 'index'])->name('credits.index');
    });

    if ($consoleDomain !== null) {
        // Anciennes adresses geniuspress.site/console/… : redirection permanente vers le sous-domaine
        // (chemin et paramètres gardés). Rien d'autre n'y répond : la console n'est plus sur le domaine principal.
        Route::any('/console/{path?}', function (Request $request, ?string $path = null) {
            abort_unless($request->isMethod('GET') || $request->isMethod('HEAD'), 404);
            $query = $request->getQueryString();

            return redirect()->away(rtrim(route('console.dashboard'), '/').'/'.ltrim((string) $path, '/').($query ? '?'.$query : ''), 301);
        })->where('path', '.*');

        // Le sous-domaine ne sert que la console : ni pages publiques, ni /admin, ni /compte.
        Route::domain($consoleDomain)->any('/{any?}', fn () => abort(404))->where('any', '.*');
    }
});
