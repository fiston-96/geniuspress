<?php

namespace Tests\Feature;

use App\Builder\ContentSanitizer;
use App\Builder\Decor;
use App\Builder\Embeds;
use App\Builder\Renderer;
use App\Builder\WidgetRegistry;
use App\Models\Layout;
use App\Models\Media;
use App\Models\Page;
use App\Models\User;
use App\Site\Navigation;
use App\Transfer\SiteExporter;
use App\Transfer\SiteImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Widgets du lot 3 : audio, intégration, documents, dons, Lottie, formes, menu latéral, galerie avancée. */
class MediaWidgetsTest extends TestCase
{
    use RefreshDatabase;

    private function render(string $type, array $settings): array
    {
        return app(Renderer::class)->render(['version' => 2, 'elements' => [['id' => 'w000000001', 'type' => $type, 'settings' => $settings]]]);
    }

    private function clean(string $type, array $settings): array
    {
        return app(ContentSanitizer::class)->sanitize(['version' => 2, 'elements' => [['id' => 'w000000001', 'type' => $type, 'settings' => $settings]]])['elements'][0]['settings'];
    }

    public function test_every_new_widget_is_registered_and_keeps_its_settings(): void
    {
        $samples = [
            'audio' => ['url' => '/storage/uploads/episode.mp3', 'media_id' => 4, 'title' => 'Épisode 1', 'subtitle' => '24 min', 'cover' => '/c.jpg', 'cover_media_id' => 5, 'live' => false, 'download' => true, 'accent' => 'global:primary', 'bg_color' => '#ffffff', 'text_color' => '#111111', 'radius' => 12],
            'embed' => ['url' => 'https://open.spotify.com/episode/abc123', 'title' => 'Podcast', 'height' => 200, 'height_mobile' => 240, 'radius' => 10],
            'documents' => ['items' => [['title' => 'Statuts', 'url' => '/storage/statuts.pdf', 'media_id' => 3, 'description' => 'Version signée', 'date' => '2026']], 'layout' => 'grid', 'columns' => 2, 'columns_mobile' => 1, 'button_text' => 'Obtenir', 'show_size' => false, 'accent' => '#ff0000', 'title_color' => '#111111', 'card_bg' => '#ffffff', 'radius' => 8],
            'donation' => ['items' => [['kind' => 'mobile', 'label' => 'M-Pesa', 'number' => '+243 810 000 000', 'holder' => 'ONG Espoir', 'note' => 'Merci', 'url' => 'https://pay.example.org', 'button_text' => 'Payer']], 'columns' => 2, 'copy_label' => 'Copier le numéro', 'accent' => 'global:accent', 'card_bg' => '#ffffff', 'radius' => 14],
            'lottie' => ['url' => '/storage/anim.json', 'media_id' => 7, 'alt' => 'Une fusée', 'trigger' => 'hover', 'loop' => false, 'speed' => 150, 'max_width' => 300, 'max_width_mobile' => 200, 'align' => 'left', 'link' => '/projets'],
            'decor' => ['shape' => 'wave-line', 'color' => 'global:primary', 'color_2' => '#ff0000', 'size' => 400, 'size_mobile' => 200, 'rotate' => 45, 'opacity' => 60, 'flip' => true, 'align' => 'right'],
            'offcanvas' => ['label' => 'Menu', 'side' => 'left', 'width' => 400, 'show_languages' => false, 'show_cta' => true, 'align' => 'right', 'color' => '#111111', 'panel_bg' => '#ffffff', 'link_color' => '#222222', 'link_color_hover' => '#ff0000', 'font_size' => 20],
            'gallery' => ['images' => [['url' => '/a.jpg', 'alt' => 'A', 'caption' => 'Légende', 'category' => 'Événements']], 'layout' => 'masonry', 'filters' => true, 'all_label' => 'Toutes'],
        ];
        $registry = app(WidgetRegistry::class);
        foreach ($samples as $type => $settings) {
            $this->assertTrue($registry->has($type), $type);
            $clean = $this->clean($type, $settings);
            $this->assertSame([], array_values(array_diff(array_keys($settings), array_keys($clean))), "{$type} : réglages refusés");
        }

        // Valeurs dangereuses ou hors liste refusées.
        $this->assertArrayNotHasKey('url', $this->clean('audio', ['url' => 'javascript:alert(1)']));
        $this->assertArrayNotHasKey('shape', $this->clean('decor', ['shape' => 'inconnue']));
        $this->assertSame('mobile', $this->clean('donation', ['items' => [['kind' => 'crypto', 'label' => 'X']]])['items'][0]['kind'] ?? 'mobile');
        $this->assertArrayNotHasKey('trigger', $this->clean('lottie', ['trigger' => 'auto']));
    }

    public function test_audio_player_is_progressive_and_handles_live_radio(): void
    {
        $html = $this->render('audio', ['url' => '/storage/uploads/episode.mp3', 'title' => 'Épisode 1', 'download' => true, 'accent' => '#ff0000'])['html'];
        $this->assertStringContainsString('<audio class="gp-audio__native" controls preload="none" src="/storage/uploads/episode.mp3"', $html);
        $this->assertStringContainsString('<div class="gp-audio__ui" hidden>', $html, 'Commandes du site seulement avec le script.');
        $this->assertStringContainsString('class="gp-audio__seek"', $html);
        $this->assertStringContainsString('class="gp-audio__download" href="/storage/uploads/episode.mp3" download', $html);

        $live = $this->render('audio', ['url' => 'https://radio.example.org/flux', 'live' => true, 'download' => true]);
        $this->assertStringContainsString('gp-audio--live', $live['html']);
        $this->assertStringContainsString('<span class="gp-audio__live">En direct</span>', $live['html']);
        $this->assertStringNotContainsString('gp-audio__seek', $live['html'], 'Pas de barre de position pour un direct.');
        $this->assertStringNotContainsString('gp-audio__download', $live['html']);

        $this->assertStringNotContainsString('<audio', $this->render('audio', ['title' => 'Sans son'])['html']);
    }

    public function test_embeds_only_accept_known_services(): void
    {
        $this->assertSame('https://open.spotify.com/embed/track/4uLU6hMCjMI75M1A2tKUQC', Embeds::resolve('https://open.spotify.com/track/4uLU6hMCjMI75M1A2tKUQC?si=x')['src']);
        $this->assertSame('https://docs.google.com/forms/d/e/1FAIpQLSf/viewform?embedded=true', Embeds::resolve('https://docs.google.com/forms/d/e/1FAIpQLSf/viewform?usp=sf_link')['src']);
        $this->assertSame('pdf', Embeds::resolve('/storage/uploads/2026/12/statuts-ab12cd.pdf')['provider']);
        foreach (['https://evil.example.org/page', 'javascript:alert(1)', 'https://open.spotify.com.evil.org/track/x', 'http://docs.google.com/forms/d/e/x/', '//evil.example.org/a.pdf', 'data:text/html,<script>'] as $bad) {
            $this->assertNull(Embeds::resolve($bad), $bad);
        }

        $out = $this->render('embed', ['url' => 'https://open.spotify.com/episode/abc123', 'title' => 'Podcast']);
        $this->assertStringContainsString('<iframe src="https://open.spotify.com/embed/episode/abc123" title="Podcast" loading="lazy"', $out['html']);
        $this->assertStringContainsString('#gp-w000000001 .gp-embed iframe{height:calc(152 * var(--gp-u, 1px))}', $out['css']);
        $this->assertStringNotContainsString('<iframe', $this->render('embed', ['url' => 'https://evil.example.org/page'])['html']);
    }

    public function test_documents_show_type_size_and_download_link(): void
    {
        Storage::fake('public');
        $path = Storage::disk('public')->putFileAs('uploads/2026/12', UploadedFile::fake()->create('statuts.pdf', 1536, 'application/pdf'), 'statuts-ab12cd.pdf');
        $media = Media::create(['disk' => 'public', 'path' => $path, 'original_name' => 'Statuts 2026.pdf', 'mime_type' => 'application/pdf', 'size' => 1536 * 1024]);

        $html = $this->render('documents', ['items' => [
            ['media_id' => $media->id, 'url' => $media->url, 'date' => 'mars 2026'],
            ['url' => 'https://example.org/budget.xlsx', 'title' => 'Budget', 'description' => 'Prévisionnel'],
            ['title' => 'Sans fichier'],
        ]])['html'];
        $this->assertSame(2, substr_count($html, 'class="gp-docs__item"'));
        $this->assertStringContainsString('href="'.e($media->url).'" download', $html);
        $this->assertStringContainsString('<span class="gp-docs__title">Statuts 2026</span>', $html, 'Nom du fichier par défaut.');
        $this->assertStringContainsString('<span class="gp-docs__meta">PDF · 1,5 Mo · mars 2026</span>', $html);
        $this->assertStringContainsString('gp-docs__badge--sheet', $html);
        $this->assertStringContainsString('Télécharger</span>', $html);
    }

    public function test_donation_cards_copy_numbers(): void
    {
        $html = $this->render('donation', ['items' => [
            ['kind' => 'mobile', 'label' => 'Mobile Money', 'number' => '+243 810 000 000', 'holder' => 'ONG Espoir'],
            ['kind' => 'card', 'label' => 'Carte', 'url' => 'https://pay.example.org/don'],
        ]])['html'];
        $this->assertStringContainsString('data-gp-copy="+243 810 000 000"', $html);
        $this->assertStringContainsString('data-done="Copié"', $html);
        $this->assertStringContainsString('<p class="gp-donate__holder">Au nom de ONG Espoir</p>', $html);
        $this->assertStringContainsString('href="https://pay.example.org/don" target="_blank" rel="noopener">Payer en ligne</a>', $html);
        $this->assertStringContainsString('gp-donate__card--card', $html);
    }

    public function test_lottie_and_shape(): void
    {
        $lottie = $this->render('lottie', ['url' => '/storage/anim.json', 'alt' => 'Une fusée', 'trigger' => 'click', 'loop' => false, 'speed' => 150, 'max_width' => 320]);
        $this->assertStringContainsString('data-gp-lottie data-src="/storage/anim.json" data-trigger="click" data-loop="0" data-speed="1.5" role="img" aria-label="Une fusée"', $lottie['html']);
        $this->assertStringContainsString('#gp-w000000001 .gp-lottie{max-width:calc(320 * var(--gp-u, 1px))}', $lottie['css']);

        $plain = $this->render('decor', ['shape' => 'circle', 'color' => '#ff0000', 'size' => 120, 'rotate' => 30]);
        $this->assertStringContainsString('<div class="gp-deco"><svg viewBox="0 0 200 200"', $plain['html']);
        $this->assertStringContainsString('fill="currentColor"', $plain['html']);
        $this->assertStringContainsString('#gp-w000000001 .gp-deco svg{width:calc(120 * var(--gp-u, 1px))}', $plain['css']);
        $this->assertStringContainsString('color:#ff0000', $plain['css']);
        $this->assertStringContainsString('transform:rotate(30deg)', $plain['css']);

        $gradient = $this->render('decor', ['shape' => 'blob-2', 'color' => 'global:primary', 'color_2' => '#00ff00']);
        $this->assertStringContainsString('<linearGradient id="g-w000000001"', $gradient['html']);
        $this->assertStringContainsString('url(#g-w000000001)', $gradient['html']);
        $this->assertStringContainsString('--gp-deco-to:#00ff00', $gradient['css']);

        // Chaque forme du fichier partagé avec le builder a sa boîte et son tracé.
        foreach (Decor::shapes() as $name => $shape) {
            $this->assertMatchesRegularExpression('/^\d+ \d+ \d+ \d+$/', $shape['box'], $name);
            $this->assertStringContainsString('FILL', $shape['svg'], $name);
            $this->assertDoesNotMatchRegularExpression('/<script|on\w+=|href/i', $shape['svg'], $name);
        }
    }

    public function test_gallery_masonry_and_filters(): void
    {
        $out = $this->render('gallery', ['layout' => 'masonry', 'filters' => true, 'columns' => 4, 'images' => [
            ['url' => '/a.jpg', 'category' => 'Événements'],
            ['url' => '/b.jpg', 'category' => 'Écoles'],
            ['url' => '/c.jpg', 'category' => 'Événements'],
            ['url' => '/d.jpg'],
        ]]);
        $this->assertStringContainsString('gp-gallery__grid gp-gallery__grid--masonry', $out['html']);
        $this->assertStringContainsString('data-gp-filters="gp-w000000001" hidden', $out['html'], 'Filtres cachés sans script.');
        $this->assertStringContainsString('<button type="button" aria-pressed="true" data-filter="">Tout</button>', $out['html']);
        $this->assertSame(1, substr_count($out['html'], 'data-filter="evenements"'), 'Une seule fois chaque catégorie.');
        $this->assertSame(2, substr_count($out['html'], 'data-category="evenements"'));
        $this->assertStringContainsString('#gp-w000000001 .gp-gallery__grid{column-count:4;column-gap:calc(12 * var(--gp-u, 1px))}', $out['css']);

        // Sans catégorie ni réglage : la grille d'avant, sans filtres.
        $grid = $this->render('gallery', ['images' => [['url' => '/a.jpg']], 'filters' => true]);
        $this->assertStringNotContainsString('gp-gallery__filters', $grid['html']);
        $this->assertStringContainsString('grid-template-columns:repeat(3, minmax(0, 1fr))', $grid['css']);
    }

    public function test_offcanvas_menu_on_a_page(): void
    {
        $this->withoutVite();
        User::create(['name' => 'Admin', 'email' => 'a@test.local', 'password' => 'secret-password-1', 'role' => 'admin']);
        \App\Models\Setting::write(['site_name' => 'ONG Espoir', 'locales' => ['fr', 'en']]);
        Navigation::save([
            'header' => ['enabled' => '1'], 'footer' => ['enabled' => '1'],
            'locales' => ['fr' => ['menu' => [['label' => 'Projets', 'url' => '/projets'], ['label' => 'Contact', 'url' => '#contact']], 'cta_label' => 'Faire un don', 'cta_url' => '/dons']],
        ], ['fr', 'en']);
        Layout::create(['name' => 'En-tête', 'type' => 'header', 'status' => 'published', 'content' => ['version' => 2, 'elements' => [
            ['id' => 'oc00000001', 'type' => 'offcanvas', 'settings' => ['label' => 'Menu', 'side' => 'left', 'width' => 420]],
        ]]]);
        Page::create(['title' => 'Accueil', 'slug' => 'accueil', 'status' => 'published', 'is_home' => true, 'content' => ['version' => 2, 'elements' => []]]);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('class="gp-offcanvas gp-offcanvas--left" data-gp-offcanvas', $html);
        $this->assertStringContainsString('<input type="checkbox" id="oc-oc00000001" class="gp-offcanvas__toggle"', $html);
        $this->assertStringContainsString('aria-controls="oc-oc00000001-panel" aria-expanded="false"><span class="gp-offcanvas__burger" aria-hidden="true"><span></span></span><span>Menu</span></label>', $html);
        $this->assertStringContainsString('<li><a href="/projets">Projets</a></li>', $html);
        $this->assertStringContainsString('class="gp-btn gp-offcanvas__cta" href="/dons">Faire un don</a>', $html);
        $this->assertStringContainsString('hreflang="en"', $html);
        $this->assertStringContainsString('width:min(420px, 92vw)', $html);
    }

    public function test_media_library_accepts_sounds_documents_and_lottie_files(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin);

        $this->postJson(route('admin.media.store'), ['file' => UploadedFile::fake()->create('episode.mp3', 15000, 'audio/mpeg')])->assertCreated();
        $this->postJson(route('admin.media.store'), ['file' => UploadedFile::fake()->create('statuts.docx', 80, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')])->assertCreated();
        $lottie = json_encode(['v' => '5.7.4', 'w' => 200, 'h' => 200, 'fr' => 30, 'ip' => 0, 'op' => 60, 'layers' => []]);
        $this->postJson(route('admin.media.store'), ['file' => UploadedFile::fake()->createWithContent('fusee.json', $lottie)])->assertCreated();
        $this->assertSame(['mp3', 'docx', 'json'], Media::orderBy('id')->get()->map(fn ($m) => pathinfo($m->path, PATHINFO_EXTENSION))->all());

        // Un JSON qui n'est pas une animation, un script, un document trop lourd : refusés.
        $this->postJson(route('admin.media.store'), ['file' => UploadedFile::fake()->createWithContent('config.json', '{"cle":"valeur"}')])->assertStatus(422);
        $this->postJson(route('admin.media.store'), ['file' => UploadedFile::fake()->createWithContent('outil.php', '<?php echo 1;')])->assertStatus(422);
        $this->postJson(route('admin.media.store'), ['file' => UploadedFile::fake()->create('gros.pdf', 12000, 'application/pdf')])->assertStatus(422);
        $this->assertSame(3, Media::count());
    }

    public function test_import_rewrites_every_media_reference(): void
    {
        Storage::fake('public');
        $admin = User::create(['name' => 'Admin', 'email' => 'a@test.local', 'password' => 'secret-password-1', 'role' => 'admin']);
        $store = function (string $name, string $mime, string $content) {
            $path = Storage::disk('public')->putFileAs('uploads/2026/12', UploadedFile::fake()->createWithContent($name, $content), $name);

            return Media::create(['disk' => 'public', 'path' => $path, 'original_name' => $name, 'mime_type' => $mime, 'size' => strlen($content)]);
        };
        $sound = $store('episode.mp3', 'audio/mpeg', str_repeat("\0", 64));
        $image = UploadedFile::fake()->image('p.jpg', 20, 20);
        $cover = $store('pochette.jpg', 'image/jpeg', (string) file_get_contents($image->getRealPath()));
        Page::create(['title' => 'Accueil', 'slug' => 'accueil', 'status' => 'published', 'is_home' => true, 'content' => ['version' => 2, 'elements' => [
            ['id' => 'audio00001', 'type' => 'audio', 'settings' => ['url' => $sound->url, 'media_id' => $sound->id, 'cover' => $cover->url, 'cover_media_id' => $cover->id, 'title' => 'Épisode']],
        ]]]);
        $zip = app(SiteExporter::class)->export($this->sandbox.'/export.zip');

        Page::query()->forceDelete();
        foreach (Media::all() as $m) {
            Storage::disk('public')->delete($m->path);
            $m->delete();
        }
        $store('autre.mp3', 'audio/mpeg', 'x'); // décale les identifiants
        $report = app(SiteImporter::class)->import($zip, $admin, replace: true);
        $this->assertSame(2, $report['media']);

        $settings = Page::where('is_home', true)->sole()->content['elements'][0]['settings'];
        $newSound = Media::where('original_name', 'episode.mp3')->sole();
        $newCover = Media::where('original_name', 'pochette.jpg')->sole();
        $this->assertSame($newSound->id, $settings['media_id']);
        $this->assertSame($newSound->url, $settings['url']);
        $this->assertSame($newCover->id, $settings['cover_media_id']);
        $this->assertSame($newCover->url, $settings['cover']);
    }
}
