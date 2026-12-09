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
}
