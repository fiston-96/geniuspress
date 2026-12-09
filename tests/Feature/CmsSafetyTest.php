<?php

namespace Tests\Feature;

use App\Models\Layout;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Transfer\SiteExporter;
use App\Transfer\SiteImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Audit, lot 4 : corbeille, pages protégées, accueil, aperçu, pages d'erreur. */
class CmsSafetyTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Page $home;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@test.local', 'password' => 'secret-password-1', 'role' => 'admin']);
        $this->home = Page::create(['title' => 'Accueil', 'slug' => 'accueil', 'locale' => 'fr', 'is_home' => true, 'status' => 'published', 'content' => ['version' => 2, 'elements' => []]]);
    }

    private function page(string $slug, array $extra = []): Page
    {
        return Page::create($extra + ['title' => ucfirst($slug), 'slug' => $slug, 'locale' => 'fr', 'status' => 'published', 'content' => ['version' => 2, 'elements' => []]]);
    }

    public function test_a_trashed_page_frees_its_address_and_can_be_restored(): void
    {
        $page = $this->page('tarifs');
        $this->actingAs($this->admin)->delete(route('admin.pages.destroy', $page))->assertRedirect();
        $this->assertSoftDeleted($page);

        // L'adresse est libre : une nouvelle page la prend.
        $this->post(route('admin.pages.store'), ['title' => 'Tarifs 2027', 'slug' => 'tarifs', 'locale' => 'fr'])->assertSessionHasNoErrors();
        $this->get(route('admin.pages.index', ['status' => 'trash']))->assertOk()->assertSee('Tarifs')->assertSee(route('admin.pages.restore', $page), false);

        // Restaurée : l'adresse étant reprise, elle prend une variante.
        $this->post(route('admin.pages.restore', $page))->assertRedirect();
        $page->refresh();
        $this->assertFalse($page->trashed());
        $this->assertSame('tarifs-2', $page->slug);

        // Suppression définitive : seulement depuis la corbeille.
        $this->delete(route('admin.pages.force-destroy', $page))->assertNotFound();
        $page->moveToTrash();
        $this->delete(route('admin.pages.force-destroy', $page))->assertRedirect();
        $this->assertNull(Page::withTrashed()->find($page->id));
    }

    public function test_a_trashed_post_is_restored_with_its_address(): void
    {
        $post = Post::create(['title' => 'Rentrée', 'slug' => 'rentree', 'locale' => 'fr', 'status' => 'published', 'content' => ['version' => 2, 'elements' => []], 'author_id' => $this->admin->id, 'published_at' => now()]);
        $this->actingAs($this->admin)->delete(route('admin.posts.destroy', $post));
        $this->get(route('admin.posts.index', ['status' => 'trash']))->assertOk()->assertSee('Rentrée');
        $this->post(route('admin.posts.restore', $post))->assertRedirect();
        $this->assertSame('rentree', $post->fresh()->slug);
    }

    public function test_a_protected_page_stays_protected_after_export_and_import(): void
    {
        $page = $this->page('espace-membres');
        $page->forceFill(['password' => Hash::make('membres-2026')])->save();
        $zip = app(SiteExporter::class)->export($this->sandbox.'/export.zip');
        $this->assertStringNotContainsString($page->password, file_get_contents('zip://'.$zip.'#pages.json'), 'Jamais le mot de passe, même haché.');

        $page->forceDelete();
        $report = app(SiteImporter::class)->import($zip, $this->admin, replace: true);
        $imported = Page::query()->where('slug', 'espace-membres')->firstOrFail();
        $this->assertTrue($imported->isProtected());
        $this->assertFalse($imported->isPublished(), 'En brouillon jusqu’au choix d’un nouveau mot de passe.');
        $this->assertNotEmpty(array_filter($report['warnings'], fn ($w) => str_contains($w, 'Espace-membres')));
        $this->get('/espace-membres')->assertNotFound();
    }

    public function test_the_home_page_cannot_be_left_without_replacement(): void
    {
        $form = ['title' => 'Accueil', 'slug' => 'accueil', 'locale' => 'fr', 'status' => 'published'];
        $this->actingAs($this->admin)->put(route('admin.pages.update', $this->home), $form)->assertSessionHasErrors('is_home');
        $this->assertTrue($this->home->fresh()->is_home);
        $this->get('/')->assertOk();

        // Une autre page devient l'accueil : l'ancienne peut alors être modifiée librement.
        $other = $this->page('bienvenue');
        $this->put(route('admin.pages.update', $other), ['title' => 'Bienvenue', 'slug' => 'bienvenue', 'locale' => 'fr', 'status' => 'published', 'is_home' => '1'])->assertSessionHasNoErrors();
        $this->assertFalse($this->home->fresh()->is_home);

        // Langue par défaut sans page d'accueil : refusée.
        $settings = ['site_name' => 'Site', 'primary_color' => '#2563eb', 'secondary_color' => '#0f172a', 'accent_color' => '#f59e0b', 'font_family' => 'Inter', 'locales' => ['fr', 'en'], 'default_locale' => 'en'];
        $this->put(route('admin.settings.update'), $settings)->assertSessionHasErrors('default_locale');
        $this->assertSame('fr', Setting::read('locales')[0] ?? 'fr');
    }

    public function test_the_preview_shows_the_theme_header(): void
    {
        Layout::create(['name' => 'En-tête', 'type' => 'header', 'status' => 'published',
            'content' => ['version' => 2, 'elements' => [['id' => 'wbandeau01', 'type' => 'heading', 'settings' => ['text' => 'Bandeau du thème', 'tag' => 'h2']]]]]);
        $page = $this->page('contact', ['status' => 'draft']);
        $this->actingAs($this->admin)->post(route('admin.pages.preview', $page), ['content' => json_encode(['version' => 2, 'elements' => []])])
            ->assertOk()->assertSee('Bandeau du thème');
    }

    public function test_error_pages_are_translated_and_hide_technical_messages(): void
    {
        $this->actingAs($this->admin)->get(route('admin.pages.edit', 999999))->assertNotFound()->assertSee('Page introuvable')->assertDontSee('No query results');
        $editor = User::create(['name' => 'Auteur', 'email' => 'auteur@test.local', 'password' => 'secret-password-1', 'role' => 'author']);
        $this->actingAs($editor)->get(route('admin.settings.edit'))->assertForbidden()->assertSee('Accès refusé')->assertDontSee('This action is unauthorized');
    }
    public function test_a_site_sets_its_own_mail_server_without_showing_the_password(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        config(['mail.default' => 'log']);
        $this->actingAs($this->admin)->get(route('admin.messages.index'))->assertSee('Les e-mails du site ne partent pas encore');
        $this->get(route('admin.settings.edit'))->assertSee('Aucun e-mail ne part');

        $this->put(route('admin.settings.mail'), ['mail_host' => 'mail.mondomaine.org', 'mail_port' => 465, 'mail_scheme' => 'smtps',
            'mail_username' => 'contact@mondomaine.org', 'mail_password' => 'SecretSmtp-42', 'mail_from_address' => 'contact@mondomaine.org'])->assertSessionHasNoErrors();
        $stored = (string) Setting::read('mail_password');
        $this->assertNotSame('SecretSmtp-42', $stored);
        $this->assertSame('SecretSmtp-42', \Illuminate\Support\Facades\Crypt::decryptString($stored));
        $this->assertArrayNotHasKey('mail_password', Setting::publicValues());
        $this->get(route('admin.settings.edit'))->assertDontSee('SecretSmtp-42')->assertSee('…42');

        // Appliqué : l'adresse d'expédition et le serveur sont ceux du site (les tests n'envoient jamais vraiment).
        \App\Support\SiteMail::apply();
        $this->assertSame('mail.mondomaine.org', config('mail.mailers.smtp.host'));
        $this->assertSame('contact@mondomaine.org', config('mail.from.address'));

        // Mot de passe laissé vide : gardé.
        $this->put(route('admin.settings.mail'), ['mail_host' => 'mail.mondomaine.org', 'mail_port' => 587, 'mail_scheme' => 'smtp', 'mail_from_address' => 'contact@mondomaine.org']);
        $this->assertSame($stored, Setting::read('mail_password'));

        $this->post(route('admin.settings.mail-test'))->assertRedirect()->assertSessionHasNoErrors();
    }
    public function test_menu_links_offer_the_site_pages(): void
    {
        $this->page('tarifs');
        $this->actingAs($this->admin)->get(route('admin.appearance.edit'))->assertOk()
            ->assertSee('<datalist id="gp-links-fr">', false)->assertSee('<option value="/tarifs">Tarifs</option>', false)
            ->assertSee('list="gp-links-fr"', false);
    }

    public function test_the_whole_media_library_is_reachable_and_used_files_are_kept(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $make = fn (string $name, string $mime = 'image/jpeg', ?int $user = null) => \App\Models\Media::create(['disk' => 'public', 'path' => 'uploads/2026/12/'.$name, 'original_name' => $name, 'mime_type' => $mime, 'size' => 10, 'user_id' => $user]);
        $logo = $make('logo-abc123.png', 'image/png');
        foreach (range(1, 50) as $n) {
            $make("photo-{$n}-x1y2z3.jpg");
        }
        $make('statuts-q9w8e7.pdf', 'application/pdf');

        // Plus de 48 fichiers : page suivante, recherche et filtre par sorte.
        $this->actingAs($this->admin);
        $this->getJson(route('admin.media.index', ['page' => 2]))->assertOk()->assertJsonPath('total', 52);
        $this->getJson(route('admin.media.index', ['q' => 'logo']))->assertJsonPath('total', 1);
        $this->getJson(route('admin.media.index', ['kind' => 'document']))->assertJsonPath('total', 1)->assertJsonPath('data.0.original_name', 'statuts-q9w8e7.pdf');

        // Logo du site : jamais supprimé tant qu'il est utilisé.
        Setting::write(['logo_url' => $logo->url]);
        $this->deleteJson(route('admin.media.destroy', $logo))->assertStatus(422);
        $this->assertNotNull($logo->fresh());

        // Un auteur ne supprime que ses propres fichiers.
        $author = User::create(['name' => 'Auteur', 'email' => 'auteur2@test.local', 'password' => 'secret-password-1', 'role' => 'author']);
        $other = $make('autre-k5l6m7.jpg');
        $own = $make('mien-p0o9i8.jpg', 'image/jpeg', $author->id);
        $this->actingAs($author)->deleteJson(route('admin.media.destroy', $other))->assertForbidden();
        $this->deleteJson(route('admin.media.destroy', $own))->assertNoContent();
    }
    public function test_site_search_finds_pages_by_their_visible_text(): void
    {
        $this->page('services', ['content' => ['version' => 2, 'elements' => [['id' => 'wsrv000001', 'type' => 'heading', 'settings' => ['text' => 'Formation des enseignants', 'tag' => 'h2']]]]]);
        $this->page('secret', ['content' => ['version' => 2, 'elements' => [['id' => 'wsrv000002', 'type' => 'heading', 'settings' => ['text' => 'Formation interne', 'tag' => 'h2']]]]])
            ->forceFill(['password' => Hash::make('code-1234')])->save();
        $this->page('brouillon', ['status' => 'draft', 'content' => ['version' => 2, 'elements' => [['id' => 'wsrv000003', 'type' => 'heading', 'settings' => ['text' => 'Formation à venir', 'tag' => 'h2']]]]]);

        $this->get('/?s=formation enseignants')->assertOk()->assertSee('Services')->assertSee('Formation des enseignants');
        $html = $this->get('/?s=formation')->assertOk()->getContent();
        $this->assertStringNotContainsString('/secret', $html, 'Jamais une page protégée.');
        $this->assertStringNotContainsString('/brouillon', $html, 'Jamais un brouillon.');
        // Les noms de réglages (« heading », « tag »…) ne sont pas du texte.
        $this->assertStringNotContainsString('gp-search-pages', $this->get('/?s=heading')->getContent());
    }

    public function test_a_moved_page_redirects_from_its_old_address(): void
    {
        $page = $this->page('equipe');
        $form = ['title' => 'Équipe', 'locale' => 'fr', 'status' => 'published'];
        $this->actingAs($this->admin)->put(route('admin.pages.update', $page), $form + ['slug' => 'notre-equipe'])->assertSessionHasNoErrors();
        $this->put(route('admin.pages.update', $page), $form + ['slug' => 'qui-sommes-nous'])->assertSessionHasNoErrors();

        auth()->logout();
        // Pas de chaîne : les deux anciennes adresses mènent directement à la dernière.
        $this->get('/equipe?ref=lettre')->assertRedirect(url('/qui-sommes-nous').'?ref=lettre')->assertStatus(301);
        $this->get('/notre-equipe')->assertRedirect(url('/qui-sommes-nous'));
        $this->get('/qui-sommes-nous')->assertOk();
        $this->assertSame(1, \App\Models\Redirect::query()->where('from_path', '/equipe')->value('hits'));

        // Une nouvelle page qui reprend une ancienne adresse l'emporte sur la redirection.
        $this->page('equipe', ['title' => 'Nouvelle équipe']);
        $this->get('/equipe')->assertOk()->assertSee('Nouvelle équipe');

        // Redirection ajoutée à la main.
        $this->actingAs($this->admin)->post(route('admin.redirects.store'), ['from_path' => '/ancien-site/contact.html', 'to_path' => '/qui-sommes-nous'])->assertSessionHasNoErrors();
        $this->get(route('admin.redirects.index'))->assertOk()->assertSee('/ancien-site/contact.html');
        auth()->logout();
        $this->get('/ancien-site/contact.html')->assertRedirect(url('/qui-sommes-nous'));
    }

    public function test_translations_are_linked_by_hand(): void
    {
        Setting::write(['locales' => ['fr', 'en']]);
        $fr = $this->page('a-propos', ['title' => 'À propos']);
        $en = Page::create(['title' => 'About us', 'slug' => 'about', 'locale' => 'en', 'status' => 'published', 'content' => ['version' => 2, 'elements' => []]]);
        $this->assertNotSame($fr->translation_group, $en->translation_group);

        $this->actingAs($this->admin)->get(route('admin.pages.edit', $fr))->assertOk()->assertSee('name="translations[en]"', false)->assertSee('About us');
        $this->put(route('admin.pages.update', $fr), ['title' => 'À propos', 'slug' => 'a-propos', 'locale' => 'fr', 'status' => 'published', 'translations' => ['en' => $en->id]])->assertSessionHasNoErrors();
        $this->assertSame($fr->translation_group, $en->fresh()->translation_group);

        // Retirée : l'anglaise repart seule.
        $this->put(route('admin.pages.update', $fr), ['title' => 'À propos', 'slug' => 'a-propos', 'locale' => 'fr', 'status' => 'published', 'translations' => ['en' => '']]);
        $this->assertNotSame($fr->translation_group, $en->fresh()->translation_group);
    }
    public function test_form_answers_can_be_searched_and_exported(): void
    {
        $fields = [['name' => 'nom', 'label' => 'Nom', 'type' => 'text'], ['name' => 'ville', 'label' => 'Ville', 'type' => 'text']];
        \App\Models\FormSubmission::create(['widget_id' => 'wform00001', 'form_name' => 'Inscription', 'data' => ['nom' => 'Amani', 'ville' => 'Bukavu', '_fields' => $fields]]);
        \App\Models\FormSubmission::create(['widget_id' => 'wform00001', 'form_name' => 'Inscription', 'data' => ['nom' => 'Zoé', 'ville' => 'Goma', '_fields' => $fields]]);
        \App\Models\FormSubmission::create(['widget_id' => 'wform00001', 'form_name' => 'Contact', 'data' => ['name' => 'Paul', 'email' => 'paul@test.local', 'message' => 'Bonjour']]);

        $this->actingAs($this->admin);
        $this->get(route('admin.messages.index', ['q' => 'Bukavu']))->assertOk()->assertSee('Amani')->assertDontSee('Zoé')->assertDontSee('Paul');
        $this->get(route('admin.messages.index', ['q' => 'Zoé']))->assertSee('Zoé')->assertDontSee('Amani');
        $this->get(route('admin.messages.index', ['form' => 'Contact']))->assertSee('Paul')->assertDontSee('Amani');

        $csv = $this->get(route('admin.messages.export', ['form' => 'Inscription']))->assertOk()->streamedContent();
        $this->assertStringContainsString('"Reçu le";Formulaire;Page;Nom;Ville', $csv);
        $this->assertStringContainsString('Inscription;—;Zoé;Goma', $csv);
        $this->assertStringNotContainsString('Paul', $csv);

        // Données personnelles : administrateurs seulement.
        $editor = User::create(['name' => 'Éditeur', 'email' => 'editeur@test.local', 'password' => 'secret-password-1', 'role' => 'editor']);
        $this->actingAs($editor)->get(route('admin.messages.export'))->assertForbidden();
    }
    public function test_large_photos_get_smaller_versions_used_by_pages(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD sans WebP.');
        }
        \Illuminate\Support\Facades\Storage::fake('public');
        $file = \Illuminate\Http\UploadedFile::fake()->image('paysage.jpg', 3000, 1500);
        $this->actingAs($this->admin)->postJson(route('admin.media.store'), ['file' => $file])->assertCreated();
        $media = \App\Models\Media::query()->latest('id')->firstOrFail();

        // Original ramené à 2 400 px, trois versions WebP à côté.
        $this->assertSame(2400, $media->width);
        $this->assertSame(['480', '960', '1600'], array_map('strval', array_keys($media->variants)));
        foreach ($media->variants as $path) {
            \Illuminate\Support\Facades\Storage::disk('public')->assertExists($path);
        }

        $page = $this->page('galerie', ['content' => ['version' => 2, 'elements' => [['id' => 'wimg000001', 'type' => 'image', 'settings' => ['media_id' => $media->id, 'alt' => 'Paysage']]]]]);
        $this->get('/galerie')->assertOk()->assertSee('-960.webp 960w', false)->assertSee('sizes="', false);

        // Utilisée par la page : gardée. Une fois la page supprimée, les versions partent avec l'original.
        $this->deleteJson(route('admin.media.destroy', $media))->assertStatus(422);
        $page->forceDelete();
        $this->deleteJson(route('admin.media.destroy', $media))->assertNoContent();
        \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($media->variants['480']);
    }
    public function test_two_editors_do_not_overwrite_each_other_silently(): void
    {
        $page = $this->page('contact', ['status' => 'draft']);
        $base = \App\Builder\EditGuard::stamp($page);
        $content = fn (string $text) => ['version' => 2, 'elements' => [['id' => 'wtxt000001', 'type' => 'heading', 'settings' => ['text' => $text, 'tag' => 'h2']]]];
        $editor = User::create(['name' => 'Marie', 'email' => 'marie@test.local', 'password' => 'secret-password-1', 'role' => 'editor']);

        // Présence : chacun voit l'autre.
        $this->actingAs($this->admin)->postJson(route('admin.builder.presence'), ['type' => 'page', 'id' => $page->id])->assertJsonPath('others', []);
        $this->actingAs($editor)->postJson(route('admin.builder.presence'), ['type' => 'page', 'id' => $page->id])->assertJsonPath('others', ['Admin']);

        // Marie enregistre ; l'administrateur, parti de l'ancienne version, est arrêté.
        $this->travel(5)->seconds();
        $this->putJson(route('admin.pages.content', $page), ['content' => $content('Version de Marie'), 'base' => $base])->assertOk();
        $this->actingAs($this->admin)->putJson(route('admin.pages.content', $page), ['content' => $content('Version admin'), 'base' => $base])
            ->assertStatus(409)->assertJsonPath('conflict', true)->assertJson(fn ($json) => $json->where('message', fn ($m) => str_contains($m, 'Marie'))->etc());
        $this->assertStringContainsString('Version de Marie', json_encode($page->fresh()->content));
        // Il choisit de remplacer : enregistré.
        $this->putJson(route('admin.pages.content', $page), ['content' => $content('Version admin'), 'base' => $base, 'force' => true])->assertOk();

        // Enregistrements automatiques successifs : une seule version « automatique » dans l'historique.
        $revisions = $page->revisions()->count();
        $stamp = \App\Builder\EditGuard::stamp($page->fresh());
        $saved = $this->putJson(route('admin.pages.content', $page), ['content' => $content('Auto 1'), 'base' => $stamp, 'auto' => true])->assertOk()->json('saved_at');
        $this->putJson(route('admin.pages.content', $page), ['content' => $content('Auto 2'), 'base' => $saved, 'auto' => true])->assertOk();
        $this->assertSame($revisions + 1, $page->revisions()->count());
        $this->assertStringContainsString('Auto 2', json_encode($page->revisions()->first()->content));
    }
    public function test_visits_are_counted_without_cookies_and_trackers_wait_for_consent(): void
    {
        $this->page('tarifs');
        $visitor = ['HTTP_USER_AGENT' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) Mobile', 'HTTP_REFERER' => 'https://www.google.com/search'];
        $this->withServerVariables($visitor)->get('/tarifs')->assertOk()->assertCookieMissing('gp_consent');
        $this->withServerVariables($visitor)->get('/')->assertOk();
        $this->withServerVariables(['HTTP_USER_AGENT' => 'Googlebot/2.1'])->get('/tarifs');
        $this->actingAs($this->admin)->get('/tarifs');

        $report = \App\Site\Analytics::report(7);
        $this->assertSame(2, $report['views'], 'Ni le robot ni l’administrateur connecté.');
        $this->assertSame(1, $report['visitors']);
        $this->assertSame(['label' => 'google.com', 'total' => 2], $report['sources'][0]);
        $this->assertSame('mobile', $report['devices'][0]['label']);
        $this->get(route('admin.stats.index'))->assertOk()->assertSee('/tarifs')->assertSee('google.com');

        // Sans code de suivi : pas de bannière.
        auth()->logout();
        $this->get('/tarifs')->assertDontSee('data-gp-consent', false);

        // Avec Google Analytics : chargé seulement depuis la bannière, après acceptation.
        $this->actingAs($this->admin)->put(route('admin.stats.settings'), ['analytics_enabled' => '1', 'tracking_ga' => 'g-ab12cd34ef'])->assertSessionHasNoErrors();
        auth()->logout();
        $html = $this->get('/tarifs')->assertOk()->getContent();
        $this->assertStringContainsString('data-gp-consent', $html);
        $this->assertMatchesRegularExpression('#<template id="gp-consent-scripts"><script async src="https://www.googletagmanager.com/gtag/js\?id=G-AB12CD34EF">#', $html);
        $this->assertSame(1, substr_count($html, 'googletagmanager.com'), 'Seulement dans le modèle inerte.');

        $this->actingAs($this->admin)->put(route('admin.stats.settings'), ['tracking_ga' => 'UA-123'])->assertSessionHasErrors('tracking_ga');
    }
    public function test_the_logo_is_picked_from_the_media_library(): void
    {
        $this->actingAs($this->admin)->get(route('admin.settings.edit'))->assertOk()
            ->assertSee('Choisir dans la médiathèque')->assertSee('id="gp-media-dialog"', false)->assertSee('data-media-field', false);
        $this->actingAs($this->admin)->get(route('admin.appearance.edit'))->assertOk()->assertSee('name="favicon_url"', false)->assertSee('data-media-open', false);

        $media = \App\Models\Media::create(['disk' => 'public', 'path' => 'uploads/logo.png', 'original_name' => 'logo.png', 'mime_type' => 'image/png', 'size' => 10, 'user_id' => $this->admin->id]);
        $this->actingAs($this->admin)->get(route('admin.media.index'))->assertOk()->assertSee('data-copy-url="'.$media->url.'"', false)->assertSee('Copier l’adresse');
        $this->actingAs($this->admin)->getJson(route('admin.media.index', ['kind' => 'image']))->assertOk()->assertJsonPath('data.0.url', $media->url);
    }
}
