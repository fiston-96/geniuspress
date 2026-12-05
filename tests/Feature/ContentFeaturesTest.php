<?php

namespace Tests\Feature;

use App\Builder\ContentSanitizer;
use App\Builder\Renderer;
use App\Builder\WidgetRegistry;
use App\Models\Comment;
use App\Models\Layout;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Term;
use App\Models\User;
use App\Notifications\CommentReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Lot 2 : grille magazine, cartes de catégories, auteur et commentaires, FAQ avec recherche,
 * pages protégées, texte défilant, texte rempli d'une image, particules, parallaxe à couches,
 * mode maintenance.
 */
class ContentFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private function tree(array $widgets): array
    {
        return ['version' => 2, 'elements' => array_map(fn ($w) => ['id' => 'w'.str_pad((string) ++$this->n, 9, '0', STR_PAD_LEFT), 'type' => $w[0], 'settings' => $w[1]], $widgets)];
    }

    private function render(string $type, array $settings): array
    {
        return app(Renderer::class)->render(['version' => 2, 'elements' => [['id' => 'w000000001', 'type' => $type, 'settings' => $settings]]]);
    }

    private function clean(string $type, array $settings): array
    {
        return app(ContentSanitizer::class)->sanitize(['version' => 2, 'elements' => [['id' => 'w000000001', 'type' => $type, 'settings' => $settings]]])['elements'][0]['settings'];
    }

    private function admin(): User
    {
        return User::create(['name' => 'Marie Kabila', 'email' => 'admin@test.local', 'password' => 'secret-password-1', 'role' => 'admin']);
    }

    private function site(): User
    {
        $this->withoutVite();
        $admin = $this->admin();
        Setting::write(['site_name' => 'Le Journal', 'locales' => ['fr', 'en']]);
        Page::create(['title' => 'Accueil', 'slug' => 'accueil', 'is_home' => true, 'status' => 'published', 'content' => $this->tree([['heading', ['text' => 'Bienvenue au Journal']]])]);

        return $admin;
    }

    private function article(User $author, string $title, array $widgets = []): Post
    {
        return Post::create(['title' => $title, 'slug' => Post::normalizeSlug($title), 'status' => 'published', 'published_at' => now()->subHours(++$this->n),
            'author_id' => $author->id, 'locale' => 'fr', 'content' => $this->tree($widgets ?: [['text', ['html' => '<p>Corps</p>']]])]);
    }

    public function test_new_widgets_are_registered_and_keep_their_settings(): void
    {
        $samples = [
            'marquee' => ['items' => [['text' => 'Design'], ['text' => 'Code']], 'separator' => 'dot', 'style' => 'outline', 'direction' => 'right', 'speed' => 40, 'pause' => false, 'rotate' => -3, 'font_size' => 80, 'font_size_mobile' => 40, 'gap' => 24, 'color' => '#111111', 'separator_color' => 'global:primary', 'bg_color' => '#ffffff', 'padding' => 20],
            'parallax-layers' => ['layers' => [['url' => '/storage/ciel.png', 'media_id' => 3, 'depth' => -20, 'x' => 50, 'y' => 40, 'width' => 120]], 'trigger' => 'mouse', 'height' => 500, 'height_mobile' => 300, 'bg_color' => '#000000', 'radius' => 20, 'alt' => 'Un paysage'],
            'post-author' => ['label' => 'Par', 'show_bio' => false, 'layout' => 'center', 'avatar_bg' => '#ff0000', 'bg_color' => '#ffffff', 'name_color' => '#111111', 'radius' => 12],
            'post-comments' => ['title' => 'Vos réactions', 'show_form' => false, 'button_text' => 'Envoyer', 'accent' => 'global:accent', 'card_bg' => '#ffffff', 'radius' => 10],
            'accordion' => ['items' => [['title' => 'Q ?', 'html' => '<p>R</p>']], 'search' => true, 'search_placeholder' => 'Chercher…'],
            'heading' => ['text' => 'Titre', 'fill_image' => '/storage/texture.jpg', 'fill_media_id' => 9, 'fill_fixed' => true],
            'posts' => ['layout' => 'magazine'],
            'terms-list' => ['layout' => 'cards', 'columns' => 4, 'columns_mobile' => 1, 'show_description' => false],
        ];
        $registry = app(WidgetRegistry::class);
        foreach ($samples as $type => $settings) {
            $this->assertTrue($registry->has($type), $type);
            $clean = $this->clean($type, $settings);
            $this->assertSame([], array_values(array_diff(array_keys($settings), array_keys($clean))), "{$type} : réglages refusés");
        }
        $this->assertArrayNotHasKey('fill_image', $this->clean('heading', ['text' => 'T', 'fill_image' => 'javascript:alert(1)']));
        $this->assertArrayNotHasKey('trigger', $this->clean('parallax-layers', ['trigger' => 'tilt']));
        $this->assertArrayNotHasKey('separator', $this->clean('marquee', ['separator' => 'heart']));

        // Particules : réglage des conteneurs, effet pris dans une liste.
        $container = app(ContentSanitizer::class)->sanitize(['version' => 2, 'elements' => [['id' => 'c000000001', 'type' => 'container', 'settings' => ['particles' => 'links', 'particles_color' => '#ffffff', 'particles_count' => 90, 'particles_speed' => 4], 'children' => []]]])['elements'][0]['settings'];
        $this->assertSame(['particles' => 'links', 'particles_color' => '#ffffff', 'particles_count' => 90, 'particles_speed' => 4], array_intersect_key($container, array_flip(['particles', 'particles_color', 'particles_count', 'particles_speed'])));
        $bad = app(ContentSanitizer::class)->sanitize(['version' => 2, 'elements' => [['id' => 'c000000001', 'type' => 'container', 'settings' => ['particles' => 'fire'], 'children' => []]]])['elements'][0]['settings'];
        $this->assertArrayNotHasKey('particles', $bad);
    }

    public function test_marquee_repeats_words_and_is_read_once(): void
    {
        $out = $this->render('marquee', ['items' => [['text' => 'Design'], ['text' => 'Code']], 'separator' => 'dot', 'style' => 'outline', 'direction' => 'right', 'speed' => 40, 'rotate' => -3, 'gap' => 24]);
        $html = $out['html'];
        $this->assertStringContainsString('class="gp-marquee gp-marquee--right gp-marquee--outline gp-marquee--pause"', $html);
        $this->assertStringContainsString('<p class="gp-sr-only">Design · Code</p>', $html, 'Lu une seule fois par les lecteurs d’écran.');
        $this->assertStringContainsString('<div class="gp-marquee__track" aria-hidden="true">', $html);
        $this->assertSame(2, substr_count($html, '<ul class="gp-marquee__group">'), 'Deux copies pour une boucle sans saut.');
        $this->assertGreaterThan(10, substr_count($html, '<li>Design</li>'), 'Mots répétés pour remplir un écran large.');
        $this->assertStringContainsString('<li class="gp-marquee__sep" aria-hidden="true">•</li>', $html);
        $this->assertStringContainsString('--gp-marquee-duration:40s', $out['css']);
        $this->assertStringContainsString('transform:rotate(-3deg)', $out['css']);
        $this->assertStringNotContainsString('gp-marquee__', $this->render('marquee', ['items' => [['text' => '  ']]])['html'], 'Rien sans mots.');
    }

    public function test_heading_filled_with_an_image(): void
    {
        $out = $this->render('heading', ['text' => 'Océan', 'tag' => 'h1', 'fill_image' => '/storage/uploads/vagues.jpg', 'fill_fixed' => true]);
        $this->assertStringContainsString('<h1>Océan</h1>', $out['html']);
        $this->assertStringContainsString('background-image:url("/storage/uploads/vagues.jpg")', $out['css']);
        $this->assertStringContainsString('background-clip:text', $out['css']);
        $this->assertStringContainsString('-webkit-text-fill-color:transparent', $out['css']);
        $this->assertStringContainsString('background-attachment:fixed', $out['css']);
        $this->assertStringNotContainsString('background-clip', $this->render('heading', ['text' => 'Simple'])['css']);
    }

    public function test_accordion_search_is_hidden_without_script(): void
    {
        $html = $this->render('accordion', ['items' => [['title' => 'Horaires ?', 'html' => '<p>9 h</p>'], ['title' => 'Tarifs ?', 'html' => '<p>Gratuit</p>']], 'search' => true])['html'];
        $this->assertStringContainsString('<div class="gp-acc__search" data-gp-acc-search hidden>', $html);
        $this->assertStringContainsString('placeholder="Rechercher une question…"', $html);
        $this->assertStringContainsString('<p class="gp-acc__none" role="status" hidden>Aucune question ne correspond à votre recherche.</p>', $html);
        $this->assertStringNotContainsString('gp-acc__search', $this->render('accordion', ['items' => [['title' => 'Q', 'html' => '<p>R</p>']]])['html']);
    }

    public function test_parallax_layers_and_particles(): void
    {
        $out = $this->render('parallax-layers', ['layers' => [
            ['url' => '/storage/ciel.png', 'depth' => -20, 'x' => 50, 'y' => 40, 'width' => 120],
            ['url' => '/storage/arbre.png', 'depth' => 60],
            ['depth' => 10],
        ], 'trigger' => 'mouse', 'height' => 500, 'alt' => 'Une forêt']);
        $this->assertStringContainsString('<div class="gp-layers" data-gp-layers="mouse" role="img" aria-label="Une forêt">', $out['html']);
        $this->assertStringContainsString('style="left:50%;top:40%;width:120%;--d:-20;z-index:1"', $out['html']);
        $this->assertStringContainsString('src="/storage/arbre.png" alt="" style="left:50%;top:50%;width:60%;--d:60;z-index:2"', $out['html']);
        $this->assertSame(2, substr_count($out['html'], '<img'), 'Couche sans image ignorée.');
        $this->assertStringContainsString('height:', $out['css']);
        $this->assertStringNotContainsString('gp-layers', $this->render('parallax-layers', ['layers' => []])['html']);

        $con = app(Renderer::class)->render(['version' => 2, 'elements' => [['id' => 'c000000001', 'type' => 'container', 'settings' => ['particles' => 'snow', 'particles_count' => 80, 'particles_color' => '#ffffff'], 'children' => []]]]);
        $this->assertStringContainsString('<canvas class="gp-particles" data-gp-particles="snow" data-count="80" data-speed="3" style="color:#ffffff" aria-hidden="true"></canvas>', $con['html']);
        $plain = app(Renderer::class)->render(['version' => 2, 'elements' => [['id' => 'c000000001', 'type' => 'container', 'settings' => [], 'children' => []]]]);
        $this->assertStringNotContainsString('gp-particles', $plain['html']);
    }

    public function test_magazine_grid_categories_cards_and_author_box(): void
    {
        $admin = $this->site();
        $admin->update(['bio' => "Journaliste depuis 2010.\nPassionnée de sciences."]);
        $sport = Term::create(['taxonomy' => Term::CATEGORY, 'name' => 'Sport', 'description' => 'Résultats et reportages.']);
        Term::create(['taxonomy' => Term::CATEGORY, 'name' => 'Culture']);
        foreach (['Un', 'Deux', 'Trois', 'Quatre'] as $t) {
            $this->article($admin, 'Article '.$t)->terms()->attach($sport->id);
        }
        Page::create(['title' => 'Magazine', 'slug' => 'magazine', 'status' => 'published', 'content' => $this->tree([
            ['posts', ['source' => 'latest', 'count' => 4, 'layout' => 'magazine']],
            ['terms-list', ['taxonomy' => 'category', 'layout' => 'cards', 'columns' => 3]],
        ])]);

        $html = $this->get('/magazine')->assertOk()->getContent();
        $this->assertStringContainsString('gp-plist gp-plist--magazine', $html);
        $this->assertMatchesRegularExpression('/#gp-w\d+ \.gp-plist__item:first-child\{grid-row:span 3\}/', $html, 'Le premier article occupe la hauteur des trois autres.');
        $this->assertStringContainsString('gp-terms gp-terms--cards', $html);
        $this->assertStringContainsString('<span class="gp-terms__desc">Résultats et reportages.</span>', $html);
        $this->assertStringContainsString('<span class="gp-terms__count">4 articles</span>', $html);
        $this->assertMatchesRegularExpression('/#gp-w\d+ \.gp-terms\{grid-template-columns:repeat\(3, minmax\(0, 1fr\)\)\}/', $html);

        // Encadré auteur dans le gabarit des articles : initiales, nom, présentation ; jamais l'e-mail.
        Layout::create(['name' => 'Article', 'type' => 'single', 'status' => 'published', 'content' => $this->tree([['post-content', []], ['post-author', ['label' => 'Écrit par']]])]);
        $post = $this->get('/blog/article-un')->assertOk()->getContent();
        $this->assertStringContainsString('<span class="gp-author__avatar" aria-hidden="true">MK</span>', $post);
        $this->assertStringContainsString('<p class="gp-author__name">Marie Kabila</p>', $post);
        $this->assertStringContainsString("Journaliste depuis 2010.<br>\nPassionnée de sciences.", $post);
        $this->assertStringNotContainsString('admin@test.local', $post);
        $this->assertStringNotContainsString('gp-author', $this->render('post-author', [])['html'], 'Rien hors d’un article.');
    }

    public function test_account_bio_is_saved(): void
    {
        $this->withoutVite();
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.account.edit'))->assertOk()->assertSee('name="bio"', false);
        $this->put(route('admin.account.update'), ['name' => 'Marie Kabila', 'email' => 'admin@test.local', 'bio' => '  Journaliste.  ', 'profile_password' => 'secret-password-1'])->assertSessionHasNoErrors();
        $this->assertSame('Journaliste.', $admin->fresh()->bio);
        $this->put(route('admin.account.update'), ['name' => 'Marie Kabila', 'email' => 'admin@test.local', 'bio' => str_repeat('a', 601), 'profile_password' => 'secret-password-1'])->assertSessionHasErrors('bio');
    }

    public function test_password_protected_page(): void
    {
        $admin = $this->site();
        $page = Page::create(['title' => 'Espace membres', 'slug' => 'membres', 'status' => 'published', 'content' => $this->tree([['heading', ['text' => 'Contenu réservé aux membres']]])]);
        $page->forceFill(['password' => Hash::make('sesame-2026')])->save();
        $this->assertArrayNotHasKey('password', $page->fresh()->toArray(), 'Jamais exposé.');

        $locked = $this->get('/membres')->assertOk();
        $locked->assertSee('Cette page est protégée. Saisissez le mot de passe pour la voir.')
            ->assertDontSee('Contenu réservé aux membres')
            ->assertHeader('X-Robots-Tag', 'noindex');
        $this->assertStringContainsString('no-store', (string) $locked->headers->get('Cache-Control'));
        $this->assertStringContainsString('noindex', $locked->getContent());
        $this->assertStringNotContainsString('/membres', $this->get('/sitemap.xml')->getContent(), 'Absente du plan du site.');

        $this->from('/membres')->post(route('page.unlock', $page), ['password' => 'mauvais'])->assertRedirect('/membres')->assertSessionHasErrors('password');
        $this->get('/membres')->assertDontSee('Contenu réservé aux membres');

        $this->post(route('page.unlock', $page), ['password' => 'sesame-2026'])->assertRedirect($page->url());
        $this->get('/membres')->assertSee('Contenu réservé aux membres');

        // Nouveau mot de passe : l'ancien accès ne vaut plus.
        $page->forceFill(['password' => Hash::make('autre-code')])->save();
        $this->get('/membres')->assertDontSee('Contenu réservé aux membres');

        // L'administrateur connecté voit la page ; il règle et retire le mot de passe depuis le formulaire.
        $this->actingAs($admin)->get('/membres')->assertSee('Contenu réservé aux membres');
        $form = ['title' => 'Espace membres', 'slug' => 'membres', 'locale' => 'fr', 'status' => 'published'];
        $this->put(route('admin.pages.update', $page), $form + ['access_password' => 'nouveau-1'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('nouveau-1', $page->fresh()->password));
        $this->put(route('admin.pages.update', $page), $form)->assertSessionHasNoErrors();
        $this->assertTrue($page->fresh()->isProtected(), 'Champ vide : mot de passe gardé.');
        $this->put(route('admin.pages.update', $page), $form + ['remove_password' => '1'])->assertSessionHasNoErrors();
        $this->assertFalse($page->fresh()->isProtected());
    }

    public function test_maintenance_mode(): void
    {
        $admin = $this->site();
        Setting::write(['maintenance_enabled' => true, 'maintenance_title' => 'Nouveau site en vue']);

        $res = $this->get('/')->assertStatus(503)->assertSee('Nouveau site en vue')->assertDontSee('Bienvenue au Journal');
        $res->assertHeader('Retry-After', '3600');
        $this->get('/une-page-inconnue')->assertStatus(503);

        // Page d'attente construite dans le builder.
        $soon = Page::create(['title' => 'Bientôt', 'slug' => 'bientot', 'status' => 'published', 'content' => $this->tree([['heading', ['text' => 'Ouverture le 1er mars']]])]);
        Setting::write(['maintenance_page' => $soon->id]);
        $this->get('/')->assertStatus(503)->assertSee('Ouverture le 1er mars');

        // Connecté : le site normal, avec un rappel.
        $this->actingAs($admin)->get('/')->assertOk()->assertSee('Bienvenue au Journal')
            ->assertSee('Mode maintenance : les visiteurs voient la page d’attente. Vous voyez le site parce que vous êtes connecté.');

        // Réglages : enregistrés seulement avec le formulaire qui les contient.
        $settings = ['site_name' => 'Le Journal', 'primary_color' => '#2563eb', 'secondary_color' => '#0f172a', 'accent_color' => '#f59e0b', 'font_family' => 'Inter', 'locales' => ['fr'], 'default_locale' => 'fr'];
        $this->put(route('admin.settings.update'), $settings)->assertSessionHasNoErrors();
        $this->assertTrue((bool) Setting::read('maintenance_enabled'), 'Autre formulaire : état gardé.');
        $this->put(route('admin.settings.update'), $settings + ['maintenance_enabled' => '0'])->assertSessionHasNoErrors();
        $this->assertFalse((bool) Setting::read('maintenance_enabled'));
        auth()->logout();
        $this->get('/')->assertOk()->assertSee('Bienvenue au Journal');
    }

    public function test_comments_are_moderated_before_publication(): void
    {
        Notification::fake();
        $admin = $this->site();
        $post = $this->article($admin, 'Le grand match', [['text', ['html' => '<p>Récit du match</p>']], ['post-comments', []]]);
        $other = $this->article($admin, 'Autre article', [['post-comments', []]]);

        $html = $this->get('/blog/le-grand-match')->assertOk()->getContent();
        $this->assertStringContainsString('Soyez le premier à réagir.', $html);
        $this->assertStringContainsString('action="'.route('comments.store').'"', $html);
        $this->assertStringContainsString('name="website"', $html);

        $form = fn (array $extra = []) => $extra + ['post' => $post->id, 'widget' => 'w000000002', '_ts' => Crypt::encryptString((string) (time() - 10)),
            'name' => 'Paul Ilunga', 'email' => 'Paul@Exemple.org', 'body' => 'Quel match !'];

        // Robots : champ piège rempli ou envoi trop rapide → faux succès, rien d'enregistré.
        $this->post(route('comments.store'), $form(['website' => 'http://spam.test']))->assertRedirect();
        $this->post(route('comments.store'), $form(['_ts' => Crypt::encryptString((string) time())]))->assertRedirect();
        $this->assertSame(0, Comment::count());

        $this->post(route('comments.store'), $form(['email' => 'pas-une-adresse']))->assertSessionHasErrorsIn('gp_comment', 'email');
        $this->post(route('comments.store'), $form(['post' => 999999]))->assertNotFound();

        $this->post(route('comments.store'), $form())->assertRedirect($post->url().'#gp-comments-w000000002')->assertSessionHas('gp_comment_sent', $post->id);
        $comment = Comment::sole();
        $this->assertSame(Comment::PENDING, $comment->status);
        $this->assertSame('paul@exemple.org', $comment->email);
        $this->assertSame(64, strlen($comment->ip_hash));
        Notification::assertSentTo($admin, CommentReceived::class);

        // En attente : invisible sur le site.
        $this->assertStringNotContainsString('Quel match !', $this->get('/blog/le-grand-match')->getContent());

        // Modération : réservée aux administrateurs.
        $editor = User::create(['name' => 'Éditeur', 'email' => 'e@test.local', 'password' => 'secret-password-1', 'role' => 'editor']);
        $this->actingAs($editor)->get(route('admin.comments.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.comments.index'))->assertOk()->assertSee('Quel match !')->assertSee('Le grand match');
        $this->put(route('admin.comments.update', $comment), ['status' => 'approved'])->assertSessionHasNoErrors();
        auth()->logout();

        $html = $this->get('/blog/le-grand-match')->getContent();
        $this->assertStringContainsString('Quel match !', $html);
        $this->assertStringContainsString('<strong>Paul Ilunga</strong>', $html);
        $this->assertStringContainsString('1 commentaire', $html);
        $this->assertStringNotContainsString('paul@exemple.org', $html, 'Adresse jamais publiée.');
        $this->assertStringNotContainsString('Quel match !', $this->get('/blog/autre-article')->getContent(), 'Chaque article a ses commentaires.');

        $this->actingAs($admin)->put(route('admin.comments.update', $comment), ['status' => 'spam']);
        auth()->logout();
        $this->assertStringNotContainsString('Quel match !', $this->get('/blog/le-grand-match')->getContent());

        $this->actingAs($admin)->delete(route('admin.comments.destroy', $comment))->assertRedirect();
        $this->assertSame(0, Comment::count());

        // Un article supprimé emporte ses commentaires.
        Comment::create(['post_id' => $other->id, 'name' => 'A', 'email' => 'a@b.c', 'body' => 'x', 'status' => 'approved', 'ip_hash' => str_repeat('a', 64)]);
        $other->forceDelete();
        $this->assertSame(0, Comment::count());
    }
}
