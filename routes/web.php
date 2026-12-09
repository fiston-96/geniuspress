<?php

use App\Http\Controllers\Admin\AiController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Admin\AppearanceController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LayoutController;
use App\Http\Controllers\Admin\LocaleController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\NewsletterController as AdminNewsletterController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PluginController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TemplateController;
use App\Http\Controllers\Admin\TermController;
use App\Http\Controllers\Admin\TransferController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CatalogDemoController;
use App\Http\Controllers\FormController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PluginAssetController;
use App\Http\Controllers\PublicPageController;
use Illuminate\Support\Facades\Route;

// Installation (inaccessible une fois GeniusPress installé)
Route::prefix('install')->middleware(\App\Http\Middleware\InstallerOpen::class)->group(function () {
    Route::get('/', [InstallController::class, 'show'])->name('install');
    Route::get('/database', [InstallController::class, 'database'])->name('install.database');
    Route::post('/database', [InstallController::class, 'saveDatabase'])->middleware('throttle:20,1');
    Route::get('/site', [InstallController::class, 'site'])->name('install.site');
    Route::post('/site', [InstallController::class, 'saveSite'])->middleware('throttle:10,1');
    Route::get('/language/{locale}', [InstallController::class, 'language'])->name('install.language');
});

// Connexion
Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [LoginController::class, 'show'])->name('login');
    Route::post('/admin/login', [LoginController::class, 'login'])->middleware('throttle:login');

    // Mot de passe oublié (même contrôleur que l'espace client, courtier « users »).
    Route::get('/admin/mot-de-passe-oublie', [PasswordResetController::class, 'request'])->defaults('audience', 'admin')->name('password.request');
    Route::post('/admin/mot-de-passe-oublie', [PasswordResetController::class, 'email'])->defaults('audience', 'admin')->middleware('throttle:6,1')->name('password.email');
    Route::get('/admin/nouveau-mot-de-passe/{token}', [PasswordResetController::class, 'edit'])->defaults('audience', 'admin')->name('password.reset');
    Route::post('/admin/nouveau-mot-de-passe', [PasswordResetController::class, 'update'])->defaults('audience', 'admin')->middleware('throttle:6,1')->name('password.update');

    // « Continuer avec Google » : comptes existants seulement (introuvable sans GOOGLE_CLIENT_ID).
    Route::get('/admin/google', [GoogleController::class, 'redirect'])->defaults('audience', 'admin')->middleware('throttle:20,1')->name('google.redirect');
    Route::get('/admin/google/retour', [GoogleController::class, 'callback'])->defaults('audience', 'admin')->middleware('throttle:20,1')->name('google.callback');
});
Route::post('/admin/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// Administration (auth.session : un mot de passe changé ferme les sessions ouvertes ailleurs)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'auth.session'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::put('/locale', LocaleController::class)->name('locale');
    Route::get('/recherche', \App\Http\Controllers\Admin\SearchController::class)->name('search');

    // Notifications de la personne connectée (cloche).
    Route::get('/notifications', [NotificationController::class, 'index'])->defaults('audience', 'admin')->name('notifications.index');
    Route::post('/notifications/tout-lire', [NotificationController::class, 'readAll'])->defaults('audience', 'admin')->name('notifications.read');
    Route::get('/notifications/{id}', [NotificationController::class, 'open'])->defaults('audience', 'admin')->whereUuid('id')->name('notifications.open');

    // Mon compte : nom, e-mail et mot de passe (essais limités : mot de passe actuel demandé).
    Route::get('/account', [\App\Http\Controllers\Admin\AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account', [\App\Http\Controllers\Admin\AccountController::class, 'update'])->middleware('throttle:6,1')->name('account.update');
    Route::put('/account/password', [\App\Http\Controllers\Admin\AccountController::class, 'password'])->middleware('throttle:6,1')->name('account.password');

    // Pages : administrateurs et éditeurs (les auteurs n'écrivent que des articles).
    Route::middleware('can:pages')->group(function () {
        Route::get('/pages', [PageController::class, 'index'])->name('pages.index');
        Route::get('/pages/create', [PageController::class, 'create'])->name('pages.create');
        Route::post('/pages', [PageController::class, 'store'])->name('pages.store');
        Route::get('/pages/{page}/edit', [PageController::class, 'edit'])->name('pages.edit');
        Route::get('/pages/{page}/builder', [PageController::class, 'builder'])->name('pages.builder');
        Route::put('/pages/{page}', [PageController::class, 'update'])->name('pages.update');
        Route::put('/pages/{page}/content', [PageController::class, 'saveContent'])->name('pages.content');
        Route::post('/pages/{page}/preview', [PageController::class, 'preview'])->name('pages.preview');
        Route::post('/pages/{page}/revisions/{revision}/restore', [PageController::class, 'restoreRevision'])->name('pages.revisions.restore');
        Route::delete('/pages/{page}', [PageController::class, 'destroy'])->name('pages.destroy');
        Route::post('/pages/{page}/restore', [PageController::class, 'restore'])->withTrashed()->name('pages.restore');
        Route::delete('/pages/{page}/force', [PageController::class, 'forceDestroy'])->withTrashed()->name('pages.force-destroy');

    });

    // Builder : « Mes blocs », éléments réutilisables sur toutes les pages.
    Route::get('/builder/blocks', [\App\Http\Controllers\Admin\BuilderBlockController::class, 'index'])->name('builder.blocks.index');
    Route::post('/builder/presence', [\App\Http\Controllers\Admin\BuilderPresenceController::class, '__invoke'])->middleware('throttle:20,1')->name('builder.presence');
    Route::post('/builder/blocks', [\App\Http\Controllers\Admin\BuilderBlockController::class, 'store'])->middleware('throttle:30,1')->name('builder.blocks.store');
    Route::delete('/builder/blocks/{block}', [\App\Http\Controllers\Admin\BuilderBlockController::class, 'destroy'])->name('builder.blocks.destroy');
    // Builder : sections globales (gabarits « block »), créées par les administrateurs.
    Route::post('/builder/globals', [\App\Http\Controllers\Admin\BuilderBlockController::class, 'storeGlobal'])->middleware(['can:admin', 'throttle:30,1'])->name('builder.globals.store');
    Route::get('/builder/globals/{layout}', [\App\Http\Controllers\Admin\BuilderBlockController::class, 'renderGlobal'])->name('builder.globals.render');
    // Builder : bibliothèque de sections prêtes à l'emploi.
    Route::get('/builder/sections', [\App\Http\Controllers\Admin\SectionLibraryController::class, 'index'])->name('builder.sections.index');
    Route::get('/builder/sections/photo/{slot}', [\App\Http\Controllers\Admin\SectionLibraryController::class, 'photo'])->name('builder.sections.photo');
    Route::get('/builder/sections/{section}/preview', [\App\Http\Controllers\Admin\SectionLibraryController::class, 'preview'])->where('section', '[a-z0-9-]{3,120}')->name('builder.sections.preview');
    Route::post('/builder/sections/{section}', [\App\Http\Controllers\Admin\SectionLibraryController::class, 'insert'])->where('section', '[a-z0-9-]{3,120}')->middleware('throttle:60,1')->name('builder.sections.insert');

    // Articles, catégories et étiquettes
    Route::get('/posts', [PostController::class, 'index'])->name('posts.index');
    Route::get('/posts/create', [PostController::class, 'create'])->name('posts.create');
    Route::post('/posts', [PostController::class, 'store'])->name('posts.store');
    Route::get('/posts/{post}/edit', [PostController::class, 'edit'])->name('posts.edit');
    Route::get('/posts/{post}/builder', [PostController::class, 'builder'])->name('posts.builder');
    Route::put('/posts/{post}', [PostController::class, 'update'])->name('posts.update');
    Route::put('/posts/{post}/content', [PostController::class, 'saveContent'])->name('posts.content');
    Route::post('/posts/{post}/preview', [PostController::class, 'preview'])->name('posts.preview');
    Route::post('/posts/{post}/revisions/{revision}/restore', [PostController::class, 'restoreRevision'])->name('posts.revisions.restore');
    Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');
    Route::post('/posts/{post}/restore', [PostController::class, 'restore'])->withTrashed()->name('posts.restore');
    Route::delete('/posts/{post}/force', [PostController::class, 'forceDestroy'])->withTrashed()->name('posts.force-destroy');
    // Boutique et gestion commerciale (routes/shop.php).
    require __DIR__.'/shop.php';

    Route::get('/terms', [TermController::class, 'index'])->middleware('can:pages')->name('terms.index');
    Route::post('/terms', [TermController::class, 'store'])->middleware('can:pages')->name('terms.store');
    Route::put('/terms/{term}', [TermController::class, 'update'])->middleware('can:pages')->name('terms.update');
    Route::delete('/terms/{term}', [TermController::class, 'destroy'])->middleware('can:pages')->name('terms.destroy');

    // Assistant IA
    Route::get('/ai/status', [AiController::class, 'status'])->name('ai.status');
    Route::put('/pages/{page}/meta', [AiController::class, 'applyMeta'])->middleware('can:pages')->name('pages.meta');
    Route::middleware('throttle:ai')->group(function () {
        Route::post('/ai/text', [AiController::class, 'text'])->name('ai.text');
        Route::post('/ai/pages/{page}/generate', [AiController::class, 'generate'])->middleware('can:pages')->name('ai.generate');
        Route::post('/ai/pages/{page}/translate', [AiController::class, 'translate'])->middleware('can:pages')->name('ai.translate');
        Route::post('/ai/pages/{page}/audit', [AiController::class, 'audit'])->middleware('can:pages')->name('ai.audit');
        Route::post('/ai/pages/{page}/fill', [AiController::class, 'fill'])->middleware('can:admin')->name('ai.fill');
    });

    Route::get('/media', [MediaController::class, 'index'])->name('media.index');
    Route::post('/media', [MediaController::class, 'store'])->name('media.store');
    Route::patch('/media/{media}', [MediaController::class, 'update'])->name('media.update');
    Route::delete('/media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');

    Route::middleware('can:admin')->group(function () {
        Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::put('/settings/emails', [\App\Http\Controllers\Admin\MailSettingController::class, 'update'])->name('settings.mail');
        Route::post('/settings/emails/test', [\App\Http\Controllers\Admin\MailSettingController::class, 'test'])->middleware('throttle:5,1')->name('settings.mail-test');

        // Compte GeniusPress : le site se relie au compte client (crédits IA, modèles achetés).
        Route::post('/geniuspress/connecter', [\App\Http\Controllers\Admin\PlatformConnectController::class, 'connect'])->name('platform.connect');
        Route::get('/geniuspress/retour', [\App\Http\Controllers\Admin\PlatformConnectController::class, 'callback'])->name('platform.callback');
        Route::post('/geniuspress/deconnecter', [\App\Http\Controllers\Admin\PlatformConnectController::class, 'disconnect'])->name('platform.disconnect');

        // Utilisateurs de l'administration : rôles, invitations, suppression protégée.
        Route::get('/users', [\App\Http\Controllers\Admin\UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [\App\Http\Controllers\Admin\UserController::class, 'create'])->name('users.create');
        Route::post('/users', [\App\Http\Controllers\Admin\UserController::class, 'store'])->middleware('throttle:20,1')->name('users.store');
        Route::get('/users/{user}/edit', [\App\Http\Controllers\Admin\UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [\App\Http\Controllers\Admin\UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/link', [\App\Http\Controllers\Admin\UserController::class, 'sendLink'])->middleware('throttle:10,1')->name('users.link');
        Route::delete('/users/{user}', [\App\Http\Controllers\Admin\UserController::class, 'destroy'])->name('users.destroy');

        Route::get('/templates', [TemplateController::class, 'index'])->name('templates.index');
        Route::post('/templates/recommend', [TemplateController::class, 'recommend'])->middleware('throttle:ai')->name('templates.recommend');
        Route::post('/templates/{template}/install', [TemplateController::class, 'install'])->where('template', '[a-z0-9-]{2,60}')->name('templates.install');
        Route::get('/templates/fill', [TemplateController::class, 'fill'])->name('templates.fill');

        Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
        Route::get('/messages/export', [MessageController::class, 'export'])->name('messages.export');
        Route::get('/messages/{message}', [MessageController::class, 'show'])->name('messages.show');
        Route::delete('/messages/{message}', [MessageController::class, 'destroy'])->name('messages.destroy');

        // Commentaires des articles : modération (à relire, publiés, indésirables).
        Route::get('/commentaires', [\App\Http\Controllers\Admin\CommentController::class, 'index'])->name('comments.index');
        Route::put('/commentaires/{comment}', [\App\Http\Controllers\Admin\CommentController::class, 'update'])->name('comments.update');
        Route::delete('/commentaires/{comment}', [\App\Http\Controllers\Admin\CommentController::class, 'destroy'])->name('comments.destroy');

        // Statistiques sans cookie, codes de suivi avec consentement.
        Route::get('/statistiques', [\App\Http\Controllers\Admin\StatsController::class, 'index'])->name('stats.index');
        Route::put('/statistiques/reglages', [\App\Http\Controllers\Admin\StatsController::class, 'settings'])->name('stats.settings');

        // Redirections 301 (anciennes adresses).
        Route::get('/redirections', [\App\Http\Controllers\Admin\RedirectController::class, 'index'])->name('redirects.index');
        Route::post('/redirections', [\App\Http\Controllers\Admin\RedirectController::class, 'store'])->name('redirects.store');
        Route::delete('/redirections/{redirect}', [\App\Http\Controllers\Admin\RedirectController::class, 'destroy'])->name('redirects.destroy');

        // Newsletter : abonnés et campagnes (données personnelles : administrateurs seulement).
        Route::prefix('newsletter')->name('newsletter.')->group(function () {
            Route::get('/', [AdminNewsletterController::class, 'index'])->name('index');
            Route::get('/export', [AdminNewsletterController::class, 'export'])->name('export');
            Route::put('/reglages', [AdminNewsletterController::class, 'settings'])->name('settings');
            Route::delete('/abonnes/{subscriber}', [AdminNewsletterController::class, 'destroySubscriber'])->name('subscribers.destroy');
            Route::get('/campagnes/nouvelle', [AdminNewsletterController::class, 'create'])->name('campaigns.create');
            Route::post('/campagnes', [AdminNewsletterController::class, 'store'])->name('campaigns.store');
            Route::get('/campagnes/{campaign}', [AdminNewsletterController::class, 'edit'])->name('campaigns.edit');
            Route::put('/campagnes/{campaign}', [AdminNewsletterController::class, 'update'])->name('campaigns.update');
            Route::delete('/campagnes/{campaign}', [AdminNewsletterController::class, 'destroy'])->name('campaigns.destroy');
            Route::post('/campagnes/{campaign}/essai', [AdminNewsletterController::class, 'test'])->middleware('throttle:10,1')->name('campaigns.test');
            Route::post('/campagnes/{campaign}/envoyer', [AdminNewsletterController::class, 'send'])->name('campaigns.send');
        });

        Route::put('/posts-settings', [PostController::class, 'settings'])->name('posts.settings');

        // Constructeur de thème
        Route::get('/layouts', [LayoutController::class, 'index'])->name('layouts.index');
        Route::post('/layouts', [LayoutController::class, 'store'])->name('layouts.store');
        // Modèles de thème prêts à l'emploi (en-têtes, pieds de page, articles, blog, recherche, 404).
        Route::get('/layouts/modeles/{template}/apercu', [LayoutController::class, 'libraryPreview'])->where('template', '[a-z0-9-]{2,60}')->name('layouts.library.preview');
        Route::post('/layouts/modeles/{template}', [LayoutController::class, 'libraryInstall'])->where('template', '[a-z0-9-]{2,60}')->name('layouts.library.install');
        Route::get('/layouts/{layout}/edit', [LayoutController::class, 'edit'])->name('layouts.edit');
        Route::get('/layouts/{layout}/builder', [LayoutController::class, 'builder'])->name('layouts.builder');
        Route::put('/layouts/{layout}', [LayoutController::class, 'update'])->name('layouts.update');
        Route::put('/layouts/{layout}/content', [LayoutController::class, 'saveContent'])->name('layouts.content');
        Route::post('/layouts/{layout}/preview', [LayoutController::class, 'preview'])->name('layouts.preview');
        Route::post('/layouts/{layout}/revisions/{revision}/restore', [LayoutController::class, 'restoreRevision'])->name('layouts.revisions.restore');
        Route::delete('/layouts/{layout}', [LayoutController::class, 'destroy'])->name('layouts.destroy');

        Route::get('/appearance', [AppearanceController::class, 'edit'])->name('appearance.edit');
        Route::put('/appearance', [AppearanceController::class, 'update'])->name('appearance.update');

        Route::get('/transfer', [TransferController::class, 'index'])->name('transfer.index');
        Route::get('/transfer/export', [TransferController::class, 'export'])->name('transfer.export');
        // Sauvegardes complètes (base de données et fichiers envoyés).
        Route::post('/sauvegardes', [\App\Http\Controllers\Admin\BackupController::class, 'store'])->middleware('throttle:6,1')->name('backups.store');
        Route::put('/sauvegardes/reglages', [\App\Http\Controllers\Admin\BackupController::class, 'settings'])->name('backups.settings');
        Route::put('/sauvegardes/taches', [\App\Http\Controllers\Admin\BackupController::class, 'cron'])->middleware('throttle:10,1')->name('backups.cron');
        Route::post('/sauvegardes/restaurer', [\App\Http\Controllers\Admin\BackupController::class, 'upload'])->middleware('throttle:3,1')->name('backups.upload');
        Route::get('/sauvegardes/{name}', [\App\Http\Controllers\Admin\BackupController::class, 'download'])->where('name', '[a-z0-9-]+\.zip')->name('backups.download');
        Route::post('/sauvegardes/{name}/restaurer', [\App\Http\Controllers\Admin\BackupController::class, 'restore'])->where('name', '[a-z0-9-]+\.zip')->middleware('throttle:3,1')->name('backups.restore');
        Route::delete('/sauvegardes/{name}', [\App\Http\Controllers\Admin\BackupController::class, 'destroy'])->where('name', '[a-z0-9-]+\.zip')->name('backups.destroy');
        Route::post('/transfer/import', [TransferController::class, 'import'])->name('transfer.import');

        // Mises à jour de GeniusPress (sites installés depuis le paquet zip).
        Route::get('/mises-a-jour', [\App\Http\Controllers\Admin\UpdateController::class, 'index'])->name('updates.index');
        Route::post('/mises-a-jour/verifier', [\App\Http\Controllers\Admin\UpdateController::class, 'check'])->middleware('throttle:10,1')->name('updates.check');
        Route::post('/mises-a-jour/menage', [\App\Http\Controllers\Admin\UpdateController::class, 'clean'])->middleware('throttle:10,1')->name('updates.clean');
        Route::post('/mises-a-jour/{step}', [\App\Http\Controllers\Admin\UpdateController::class, 'step'])->whereIn('step', \App\Updates\Updates::STEPS)->middleware('throttle:30,1')->name('updates.step');

        Route::get('/plugins', [PluginController::class, 'index'])->name('plugins.index');
        Route::post('/plugins/{slug}/activate', [PluginController::class, 'activate'])->name('plugins.activate');
        Route::post('/plugins/{slug}/deactivate', [PluginController::class, 'deactivate'])->name('plugins.deactivate');
    });
});

// Tâches planifiées sans cron : adresse secrète pour le cron de l'hébergeur ou un service en ligne.
Route::get('/cron/{token}', function (string $token) {
    abort_unless(hash_equals(\App\Scheduling\WebCron::token(), $token), 404);
    $ok = \App\Scheduling\WebCron::run('url');

    return response($ok ? 'OK' : 'ERREUR', $ok ? 200 : 500)->header('Content-Type', 'text/plain')->header('Cache-Control', 'no-store');
})->where('token', '[A-Za-z0-9]{32,64}')->middleware('throttle:10,1')->name('cron.run');

// Paquet prêt à l'emploi de GeniusPress (dernière version), lien de la page « Télécharger ».
Route::get('/telecharger/geniuspress.zip', \App\Http\Controllers\PackageDownloadController::class)->middleware('throttle:20,1')->name('package.download');
// Mises à jour en un clic : fiche signée de la dernière version, et son paquet.
Route::get('/telecharger/version.json', [\App\Http\Controllers\PackageDownloadController::class, 'release'])->middleware('throttle:60,1')->name('package.release');
Route::get('/telecharger/geniuspress-{version}.zip', [\App\Http\Controllers\PackageDownloadController::class, 'version'])->where('version', '\d+\.\d+\.\d+')->middleware('throttle:20,1')->name('package.version');

// Catalogue public des modèles (index.json et zips), consulté par les sites installés ailleurs.
// Avant les démonstrations : « v1 » n'est pas un modèle.
Route::get('/catalogue/v1/{file}', \App\Http\Controllers\CatalogFileController::class)
    ->where('file', 'index\.json|[a-z0-9-]{2,60}\.zip|previews/[a-z0-9-]{2,64}\.jpg')->middleware('throttle:240,1')->name('catalog.file');

// Démonstrations des modèles du catalogue (en local, et sur geniuspress.site)
Route::get('/catalogue/{template}/media/{file}', [CatalogDemoController::class, 'media'])->name('catalog.media');
Route::post('/catalogue/{template}/panier', [CatalogDemoController::class, 'cart'])->middleware('throttle:60,1')->name('catalog.cart');
Route::post('/catalogue/{template}/listes', [CatalogDemoController::class, 'lists'])->middleware('throttle:60,1')->name('catalog.lists');
Route::get('/catalogue/{template}/{path?}', [CatalogDemoController::class, 'show'])->where('path', '.*')->name('catalog.demo');

// Pages protégées par mot de passe : déverrouillage pour la session du visiteur.
Route::post('/page-protegee/{page}', [\App\Http\Controllers\ProtectedPageController::class, 'unlock'])->whereNumber('page')->middleware('throttle:10,1')->name('page.unlock');

// Commentaires des articles (toujours en attente de relecture)
Route::post('/commentaires', [\App\Http\Controllers\CommentController::class, 'store'])->middleware('throttle:forms')->name('comments.store');

// Formulaires de contact du site public
Route::post('/formulaire', [FormController::class, 'submit'])->middleware('throttle:forms')->name('forms.submit');

// Fichiers publics des plugins (dossier public/ de chaque plugin)
Route::get('/plugin-assets/{slug}/{path}', PluginAssetController::class)
    ->where('path', '.*')->name('plugin.asset');

// Newsletter : inscription (widget), confirmation, désinscription (même adresse en GET et en POST,
// pour le bouton « Se désinscrire » des messageries : en-tête List-Unsubscribe-Post, sans jeton CSRF).
Route::post('/newsletter', [NewsletterController::class, 'subscribe'])->middleware('throttle:forms')->name('newsletter.subscribe');
Route::get('/newsletter/confirmer/{token}', [NewsletterController::class, 'confirm'])->where('token', '[A-Za-z0-9]{20,64}')->middleware('throttle:30,1')->name('newsletter.confirm');
Route::get('/newsletter/desinscription/{token}', [NewsletterController::class, 'showUnsubscribe'])->where('token', '[A-Za-z0-9]{20,64}')->middleware('throttle:30,1')->name('newsletter.unsubscribe');
Route::post('/newsletter/desinscription/{token}', [NewsletterController::class, 'unsubscribe'])->where('token', '[A-Za-z0-9]{20,64}')->middleware('throttle:30,1')->name('newsletter.unsubscribe.post');

// Boutique en ligne : panier, commande, paiement, notifications des passerelles (pages : PublicPageController).
Route::post('/boutique-en-ligne/panier', [\App\Http\Controllers\StorefrontController::class, 'cart'])->middleware('throttle:60,1')->name('shop.cart');
Route::post('/boutique-en-ligne/listes', [\App\Http\Controllers\StorefrontController::class, 'lists'])->middleware('throttle:60,1')->name('shop.lists');
Route::post('/boutique-en-ligne/code-promo', [\App\Http\Controllers\StorefrontController::class, 'coupon'])->middleware('throttle:10,1')->name('shop.coupon');
Route::post('/boutique-en-ligne/commande', [\App\Http\Controllers\StorefrontController::class, 'checkout'])->middleware('throttle:forms')->name('shop.checkout');
Route::get('/boutique-en-ligne/document/{sale}', [\App\Http\Controllers\ShopDocumentController::class, 'show'])->whereNumber('sale')->middleware(['signed', 'throttle:30,1'])->name('shop.document');
Route::post('/boutique-en-ligne/commande/{token}/payer', [\App\Http\Controllers\StorefrontController::class, 'pay'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:10,1')->name('shop.pay');
Route::post('/boutique-en-ligne/commande/{token}/code', [\App\Http\Controllers\StorefrontController::class, 'authorizePayment'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:10,1')->name('shop.authorize');
Route::get('/boutique-en-ligne/commande/{token}/etat', [\App\Http\Controllers\StorefrontController::class, 'paymentState'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:30,1')->name('shop.payment-state');
Route::post('/boutique-en-ligne/notification/{gateway}', [\App\Http\Controllers\StorefrontController::class, 'webhook'])->where('gateway', '[a-z]{3,20}')->middleware('throttle:120,1')->name('shop.webhook');

// Plan du site pour les moteurs de recherche
Route::get('/sitemap.xml', \App\Http\Controllers\SitemapController::class)->name('sitemap');
Route::get('/robots.txt', \App\Http\Controllers\RobotsController::class)->name('robots');

// Site public. La route de secours passe après toutes les autres, y compris
// celles déclarées par les plugins.
Route::get('/', PublicPageController::class)->name('home');
Route::fallback(PublicPageController::class)->name('page.show');
