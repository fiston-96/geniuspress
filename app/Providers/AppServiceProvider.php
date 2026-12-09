<?php

namespace App\Providers;

use App\Ai\AnthropicGateway;
use App\Ai\LlmGateway;
use App\Builder\WidgetRegistry;
use App\Builder\Widgets;
use App\Install\EnvironmentFile;
use App\Install\InstallState;
use App\Models\User;
use App\Plugins\PluginManager;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** Widgets du cœur, déclarés comme ceux des plugins. */
    public const CORE_WIDGETS = [
        Widgets\HeadingWidget::class,
        Widgets\TextWidget::class,
        Widgets\ImageWidget::class,
        Widgets\ButtonWidget::class,
        Widgets\SpacerWidget::class,
        Widgets\DividerWidget::class,
        Widgets\VideoWidget::class,
        Widgets\LinksWidget::class,
        Widgets\IconWidget::class,
        Widgets\IconBoxWidget::class,
        Widgets\ImageBoxWidget::class,
        Widgets\IconListWidget::class,
        Widgets\TestimonialWidget::class,
        Widgets\CounterWidget::class,
        Widgets\ProgressWidget::class,
        Widgets\AccordionWidget::class,
        Widgets\TabsWidget::class,
        Widgets\GalleryWidget::class,
        Widgets\PricingWidget::class,
        Widgets\TeamMemberWidget::class,
        Widgets\SocialIconsWidget::class,
        Widgets\MapWidget::class,
        Widgets\CountdownWidget::class,
        Widgets\ContactFormWidget::class,
        Widgets\FormWidget::class,
        Widgets\MegaMenuWidget::class,
        Widgets\GlobalBlockWidget::class,
        Widgets\NewsletterWidget::class,
        // Boutique en ligne (rien n'est affiché tant que la vente en ligne est fermée)
        Widgets\ProductGridWidget::class,
        Widgets\ProductCategoriesWidget::class,
        Widgets\ProductCardWidget::class,
        Widgets\BuyButtonWidget::class,
        Widgets\CartWidget::class,
        // Widgets avancés
        Widgets\FlipBoxWidget::class,
        Widgets\PromoBoxWidget::class,
        Widgets\DualHeadingWidget::class,
        Widgets\PriceListWidget::class,
        Widgets\BusinessHoursWidget::class,
        Widgets\DataTableWidget::class,
        Widgets\TimelineWidget::class,
        Widgets\StarRatingWidget::class,
        Widgets\AlertWidget::class,
        Widgets\HotspotsWidget::class,
        Widgets\ImageAccordionWidget::class,
        Widgets\DualButtonWidget::class,
        Widgets\UnfoldWidget::class,
        Widgets\TickerWidget::class,
        Widgets\ImageScrollWidget::class,
        Widgets\SliderWidget::class,
        Widgets\CarouselWidget::class,
        Widgets\TestimonialCarouselWidget::class,
        Widgets\BeforeAfterWidget::class,
        Widgets\ContentToggleWidget::class,
        Widgets\ShareButtonsWidget::class,
        Widgets\FloatingButtonWidget::class,
        Widgets\BackToTopWidget::class,
        Widgets\ReadingProgressWidget::class,
        Widgets\VideoPlaylistWidget::class,
        Widgets\PageNavWidget::class,
        Widgets\ChartWidget::class,
        Widgets\AnimatedHeadingWidget::class,
        Widgets\AudioWidget::class,
        Widgets\EmbedWidget::class,
        Widgets\DocumentsWidget::class,
        Widgets\DonationWidget::class,
        Widgets\LottieWidget::class,
        Widgets\DecorWidget::class,
        Widgets\MarqueeWidget::class,
        Widgets\ParallaxLayersWidget::class,
        // Widgets dynamiques du thème (articles, archives, en-tête)
        Widgets\PostTitleWidget::class,
        Widgets\PostContentWidget::class,
        Widgets\PostImageWidget::class,
        Widgets\PostMetaWidget::class,
        Widgets\PostExcerptWidget::class,
        Widgets\PostNavigationWidget::class,
        Widgets\ArchiveTitleWidget::class,
        Widgets\PostsWidget::class,
        Widgets\BreadcrumbsWidget::class,
        Widgets\SearchFormWidget::class,
        Widgets\SiteLogoWidget::class,
        Widgets\NavMenuWidget::class,
        Widgets\TermsListWidget::class,
        Widgets\OffcanvasWidget::class,
        Widgets\PostAuthorWidget::class,
        Widgets\PostCommentsWidget::class,
    ];

    public function register(): void
    {
        // IA : Anthropic avec la clé du site, ou le relais de la plateforme GeniusPress
        // quand une clé de licence est configurée (jamais sur la plateforme elle-même).
        $this->app->bind(LlmGateway::class, fn ($app) => ! config('geniuspress.platform.enabled') && \App\Platform\Client\PlatformClient::licenseKey() !== null
            ? $app->make(\App\Platform\Client\PlatformAiGateway::class)
            : $app->make(AnthropicGateway::class));

        $this->app->singleton(WidgetRegistry::class, function () {
            $registry = new WidgetRegistry;
            foreach (self::CORE_WIDGETS as $class) {
                $registry->register(new $class);
            }

            return $registry;
        });

        $this->app->singleton(EnvironmentFile::class, fn () => new EnvironmentFile(config('geniuspress.env_path') ?? $this->app->environmentFilePath()));
        $this->app->singleton(InstallState::class, fn ($app) => new InstallState(config('geniuspress.install_lock'), $app->make(EnvironmentFile::class)));

        // Gabarits du thème : chargés une fois par requête.
        $this->app->scoped(\App\Site\ThemeLayouts::class);
        $this->app->singleton(PluginManager::class, fn () => new PluginManager(config('geniuspress.plugins_path')));
    }

    public function boot(): void
    {
        // Un vrai cron lance le planificateur en ligne de commande : les visites n'ont plus à le faire.
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Console\Events\CommandStarting::class, function ($event) {
            if ($event->command === 'schedule:run' && $this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
                rescue(fn () => \App\Scheduling\WebCron::markCli(), report: false);
            }
        });

        // Windows sans fichier de certificats (WAMP, XAMPP…) : magasin de certificats du système.
        if ($curl = \App\Support\TrustedCertificates::curlOptions()) {
            \Illuminate\Support\Facades\Http::globalOptions(['curl' => $curl]);
        }

        // Avant l'installation : .env, clé de chiffrement et sessions en fichiers.
        if (! $this->app->runningUnitTests()) {
            $this->app->make(InstallState::class)->prepare();
        }

        // Fuseau horaire du site (réglage) : heures, journées de vente, programmation.
        if ($this->app->runningUnitTests() || $this->app->make(InstallState::class)->isInstalled()) {
            rescue(fn () => \App\Support\SiteTimezone::apply(), report: false);
            // Serveur d'envoi réglé dans l'administration (site installé depuis le zip).
            rescue(fn () => \App\Support\SiteMail::apply(), report: false);
        }

        Gate::define('admin', fn (User $user) => $user->isAdmin());
        // Pages, catégories, gabarits d'articles des autres : administrateurs et éditeurs (pas les auteurs).
        Gate::define('pages', fn (User $user) => $user->canEditSite());
        // Un auteur ne modifie que ses propres articles.
        Gate::define('edit-post', fn (User $user, \App\Models\Post $post) => $user->canEditSite() || $post->author_id === $user->id);
        // Boutique (app/Commerce) : droits selon le rôle boutique de l'utilisateur.
        \App\Commerce\Commerce::registerGates();
        // Dernière connexion (liste des utilisateurs).
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function ($event) {
            if ($event->user instanceof User) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }
        });

        // Par adresse et machine, par adresse seule (plusieurs machines) et par machine seule (adresses au hasard).
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perHour(20)->by('login-email|'.strtolower((string) $request->input('email'))),
            Limit::perMinute(10)->by('login-ip|'.$request->ip()),
        ]);

        // Formulaires de contact : 5 envois par minute et 30 par jour par visiteur.
        RateLimiter::for('forms', fn (Request $request) => [
            Limit::perMinute(5)->by('forms|'.$request->ip()),
            Limit::perDay(30)->by('forms-day|'.$request->ip()),
        ]);

        RateLimiter::for('ai', function (Request $request) {
            return Limit::perMinute((int) config('geniuspress.ai.per_minute'))->by('ai|'.$request->user()?->id)
                ->response(fn () => response()->json(['message' => __('Trop de demandes à l’assistant IA. Patientez une minute.')], 429));
        });

        $this->app->make(PluginManager::class)->bootActive();
    }
}
