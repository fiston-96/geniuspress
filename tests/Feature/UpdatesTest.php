<?php

namespace Tests\Feature;

use App\Backup\Backups;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\UpdateAvailable;
use App\Updates\Release;
use App\Updates\Swap;
use App\Updates\Updates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

/** Mises à jour en un clic : sur un faux site dans le bac à sable, jamais sur le projet. */
class UpdatesTest extends TestCase
{
    use RefreshDatabase;

    private string $private = '';

    private string $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        // Stockage isolé : la sauvegarde ne copie pas les fichiers du vrai site.
        File::ensureDirectoryExists($this->sandbox.'/storage/app/public');
        $this->app->useStoragePath($this->sandbox.'/storage');
        $ssl = $this->sandbox.'/ssl.cnf';
        File::put($ssl, "[req]\ndistinguished_name=dn\n[dn]\n");
        $options = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA, 'config' => $ssl];
        $key = openssl_pkey_new($options);
        openssl_pkey_export($key, $this->private, null, $options);
        File::put($this->sandbox.'/public-key.txt', openssl_pkey_get_details($key)['key']);

        $this->site = str_replace('\\', '/', $this->sandbox).'/site';
        config(['geniuspress.updates' => [
            'enabled' => true, 'url' => 'https://maj.test/telecharger', 'public_key' => $this->sandbox.'/public-key.txt', 'health' => false,
            'releases' => $this->sandbox.'/dist', 'root' => $this->site, 'work' => $this->sandbox.'/travail', 'guard' => $this->sandbox.'/maintenance.php',
            'compiled' => [$this->sandbox.'/vues/*.php'],
        ]]);
        $this->write($this->sandbox, ['vues/a.php' => 'ancienne vue compilée']);
        File::ensureDirectoryExists($this->sandbox.'/dist');

        // Site installé : l'ancien code, et tout ce qui appartient à son propriétaire.
        $this->write($this->site, [
            'artisan' => 'ancien', 'app/Ancien.php' => 'ancien', 'app/Commun.php' => 'ancien', 'vendor/autoload.php' => 'ancien', 'config/geniuspress.php' => 'ancien',
            'public/index.php' => 'ancien', 'public/build/ancien.js' => 'ancien', 'lang/en.json' => 'ancien', 'bootstrap/app.php' => 'ancien',
            '.env' => 'secret', '.htaccess' => 'PHP de l’hébergeur', 'public/.htaccess' => 'réglage', 'storage/app/public/photo.jpg' => 'photo',
            'public/google123.html' => 'preuve', 'public/storage/photo.jpg' => 'photo', 'database/geniuspress.sqlite' => 'données', 'plugins/a-moi/plugin.json' => 'à moi', 'lang/sw.json' => 'à moi',
        ]);
    }

    private function write(string $root, array $files): void
    {
        foreach ($files as $name => $content) {
            File::ensureDirectoryExists(dirname($root.'/'.$name));
            File::put($root.'/'.$name, $content);
        }
    }

    /** Publie une version dans dist/ et la fait servir par le faux serveur. */
    private function publish(string $version = '9.1.0', array $files = [], ?string $key = null): string
    {
        $zipPath = $this->sandbox.'/dist/geniuspress-'.$version.'.zip';
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $all = $files + [
            'geniuspress/artisan' => 'nouveau', 'geniuspress/app/Commun.php' => 'nouveau', 'geniuspress/app/Updates/Swap.php' => 'nouveau', 'geniuspress/vendor/autoload.php' => 'nouveau',
            'geniuspress/config/geniuspress.php' => "<?php return ['version' => '{$version}'];", 'geniuspress/public/index.php' => 'nouveau', 'geniuspress/public/build/nouveau.js' => 'nouveau',
            'geniuspress/public/.htaccess' => 'nouveau', 'geniuspress/.htaccess' => 'nouveau', 'geniuspress/lang/en.json' => 'nouveau', 'geniuspress/bootstrap/app.php' => 'nouveau',
            'geniuspress/database/migrations/m.php' => 'nouveau', 'geniuspress/plugins/citation/plugin.json' => 'nouveau', 'geniuspress/templates/x.php' => 'nouveau', 'geniuspress/storage/logs/.gitignore' => 'nouveau',
        ];
        foreach (array_filter($all, fn ($c) => $c !== null) as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();
        $json = Release::sign($zipPath, $version, '8.3', ['fr' => ['Caisse plus rapide'], 'en' => ['Faster till']], $key ?? $this->private);
        File::put(substr($zipPath, 0, -4).'.json', $json);
        $bytes = file_get_contents($zipPath);
        Http::fake(['maj.test/telecharger/version.json' => Http::response($json), 'maj.test/telecharger/geniuspress-*' => fn () => Http::response($bytes)]);

        return $zipPath;
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function read(string $file): ?string
    {
        return is_file($this->site.'/'.$file) ? file_get_contents($this->site.'/'.$file) : null;
    }

    private function assertOldSite(): void
    {
        foreach (['artisan', 'app/Ancien.php', 'app/Commun.php', 'vendor/autoload.php', 'public/index.php', 'public/build/ancien.js', 'lang/en.json', 'bootstrap/app.php'] as $file) {
            $this->assertSame('ancien', $this->read($file), $file);
        }
        $this->assertFileDoesNotExist($this->site.'/templates');
        $this->assertFileDoesNotExist($this->site.'/plugins/citation');
        $this->assertOwnerFiles();
    }

    private function assertOwnerFiles(): void
    {
        foreach (['.env' => 'secret', '.htaccess' => 'PHP de l’hébergeur', 'public/.htaccess' => 'réglage', 'storage/app/public/photo.jpg' => 'photo', 'public/google123.html' => 'preuve',
            'public/storage/photo.jpg' => 'photo', 'database/geniuspress.sqlite' => 'données', 'plugins/a-moi/plugin.json' => 'à moi', 'lang/sw.json' => 'à moi'] as $file => $content) {
            $this->assertSame($content, $this->read($file), $file);
        }
    }

    public function test_an_administrator_updates_the_site_in_one_click(): void
    {
        $this->publish();
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.updates.check'))->assertSessionHas('status');
        $this->get(route('admin.updates.index'))->assertOk()->assertSee('GeniusPress 9.1.0 est disponible')->assertSee('Caisse plus rapide')->assertSee('data-update-start', false);

        $this->postJson(route('admin.updates.step', 'download'))->assertOk();
        $this->postJson(route('admin.updates.step', 'extract'))->assertOk();
        $this->assertOldSite();
        $this->postJson(route('admin.updates.step', 'backup'))->assertOk();
        $backup = app(Backups::class)->all()[0];
        $this->assertSame('avant-mise-a-jour', $backup['kind']);
        $this->assertNotNull(app(Backups::class)->path($backup['name']));

        $token = $this->postJson(route('admin.updates.step', 'install'))->assertOk()->json('token');
        $this->assertFileExists($this->sandbox.'/maintenance.php');
        foreach (['artisan', 'app/Commun.php', 'vendor/autoload.php', 'public/index.php', 'public/build/nouveau.js', 'lang/en.json', 'database/migrations/m.php', 'plugins/citation/plugin.json', 'templates/x.php'] as $file) {
            $this->assertSame('nouveau', $this->read($file), $file);
        }
        $this->assertFileDoesNotExist($this->site.'/app/Ancien.php');
        $this->assertFileDoesNotExist($this->site.'/public/build/ancien.js');
        $this->assertOwnerFiles();
        $this->assertFileDoesNotExist($this->sandbox.'/vues/a.php');

        $this->postJson(route('admin.updates.step', 'finish'), [], ['X-GP-Update' => 'faux'])->assertStatus(422);
        $this->postJson(route('admin.updates.step', 'finish'), [], ['X-GP-Update' => $token])->assertOk()->assertJson(['to' => '9.1.0']);
        $this->assertFileDoesNotExist($this->sandbox.'/maintenance.php');
        $this->post(route('admin.updates.clean'))->assertNoContent();
        $this->assertSame([], glob($this->sandbox.'/travail*'));
        $this->assertSame('9.1.0', Setting::read('update_last')['to']);
        $this->assertArrayNotHasKey('update_last', Setting::publicValues());
    }

    public function test_only_administrators_and_only_signed_newer_versions(): void
    {
        $this->publish();
        $this->actingAs(User::factory()->create(['role' => 'editor']))->get(route('admin.updates.index'))->assertForbidden();
        $this->postJson(route('admin.updates.step', 'download'))->assertForbidden();

        // Signée par une autre clé.
        $other = openssl_pkey_new($o = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA, 'config' => $this->sandbox.'/ssl.cnf']);
        openssl_pkey_export($other, $foreign, null, $o);
        $json = Release::sign($this->sandbox.'/dist/geniuspress-9.1.0.zip', '9.1.0', '8.3', [], $foreign);
        $this->expectExceptionMessage('La signature de cette version n’est pas valable');
        Release::parse($json, Release::publicKey());
    }

    public function test_an_older_version_or_no_version_proposes_nothing(): void
    {
        $this->publish('0.0.1');
        $this->assertNull(app(Updates::class)->check());
        $this->actingAs($this->admin())->get(route('admin.updates.index'))->assertOk()->assertDontSee('data-update-start', false);
        $this->postJson(route('admin.updates.step', 'download'))->assertStatus(422);
        $this->assertOldSite();
    }

    public function test_no_published_version_is_not_an_error(): void
    {
        Http::fake(['maj.test/*' => Http::response('', 404)]);
        Notification::fake();
        $this->assertNull(app(Updates::class)->check());
        $this->artisan('geniuspress:update-check')->assertSuccessful();
        Notification::assertNothingSent();

        // Sans clé publique, aucune requête ne part.
        config(['geniuspress.updates.public_key' => $this->sandbox.'/absente.txt']);
        Http::fake(fn () => throw new RuntimeException('aucun appel attendu'));
        $this->assertNull(app(Updates::class)->check());
    }

    public function test_a_modified_package_is_refused(): void
    {
        $this->publish();
        app(Updates::class)->check();
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['maj.test/*' => Http::response('autre chose')]);
        $this->actingAs($this->admin())->postJson(route('admin.updates.step', 'download'))->assertStatus(422)->assertJson(['ok' => false]);
        $this->postJson(route('admin.updates.step', 'extract'))->assertStatus(422);
        $this->postJson(route('admin.updates.step', 'install'))->assertStatus(422);
        $this->assertOldSite();
    }

    public function test_a_package_that_writes_outside_or_is_incomplete_is_refused(): void
    {
        foreach ([['geniuspress/../../pirate.php' => 'x'], ['ailleurs/x.php' => 'x'], ['geniuspress/vendor/autoload.php' => null], ['geniuspress/config/geniuspress.php' => "'version' => '9.0.0'"]] as $files) {
            Http::swap(new \Illuminate\Http\Client\Factory);
            $this->publish('9.1.0', $files);
            $updates = app(Updates::class);
            $updates->check();
            $updates->download();
            try {
                $updates->extract();
                $this->fail('Paquet accepté : '.json_encode($files));
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('incomplet ou abîmé', $e->getMessage());
            }
        }
        $this->assertOldSite();
    }

    public function test_the_old_version_comes_back(): void
    {
        $this->publish();
        $updates = app(Updates::class);
        $updates->check();
        $updates->download();
        $updates->extract();
        $updates->backup();
        $updates->install();
        $this->assertSame('nouveau', $this->read('artisan'));

        $swap = Swap::open($this->sandbox.'/travail/journal.json');
        $this->assertTrue($swap->rollback());
        $this->assertOldSite();
        // Relancé : sans effet.
        $this->assertFalse($swap->rollback());
        $this->assertOldSite();
    }

    public function test_an_interrupted_exchange_is_undone(): void
    {
        $new = $this->sandbox.'/neuf';
        $this->write($new, ['artisan' => 'nouveau', 'app/Commun.php' => 'nouveau', 'templates/x.php' => 'nouveau', 'vendor/autoload.php' => 'nouveau']);
        $swap = new Swap($this->sandbox.'/journal.json', ['root' => $this->site, 'new' => $new, 'previous' => $this->sandbox.'/vieux',
            'entries' => ['app', 'artisan', 'manquant', 'templates', 'vendor'], 'created' => ['manquant', 'templates'], 'purge' => [], 'state' => 'ready', 'token' => 't', 'expires' => 0, 'guard' => $this->sandbox.'/g', 'from' => '1', 'to' => '2']);
        $swap->save();
        try {
            $swap->apply();
            $this->fail('« manquant » n’existe pas dans la nouvelle version.');
        } catch (RuntimeException) {
        }
        $this->assertOldSite();
    }

    /** La page d'attente, exécutée seule comme le fait public/index.php. */
    public function test_the_waiting_page_protects_the_site(): void
    {
        $this->publish();
        $updates = app(Updates::class);
        $updates->check();
        $updates->download();
        $updates->extract();
        $updates->backup();
        $token = $updates->install();
        $guard = $this->sandbox.'/maintenance.php';
        $visit = function (string $header, string $then) use ($guard) {
            File::put($this->sandbox.'/visite.php', '<?php $_SERVER["HTTP_X_GP_UPDATE"] = '.var_export($header, true).'; require '.var_export($guard, true).'; '.$then);
            exec(escapeshellarg(PHP_BINARY).' -d display_errors=0 '.escapeshellarg($this->sandbox.'/visite.php').' 2>&1', $out);

            return implode("\n", $out);
        };

        // Un visiteur patiente ; la mise à jour passe.
        $this->assertStringContainsString('De retour dans un instant', $visit('', 'echo "site";'));
        $this->assertSame('site', $visit($token, 'echo "site";'));
        $this->assertSame('nouveau', $this->read('artisan'));

        // La nouvelle version plante : l'ancienne revient, la page d'attente disparaît.
        $visit($token, 'fonction_absente();');
        $this->assertOldSite();
        $this->assertFileDoesNotExist($guard);
    }

    public function test_an_abandoned_update_is_undone_by_the_next_visit(): void
    {
        $this->publish();
        $updates = app(Updates::class);
        $updates->check();
        $updates->download();
        $updates->extract();
        $updates->backup();
        $updates->install();
        Swap::open($this->sandbox.'/travail/journal.json')->save(['expires' => time() - 1]);

        File::put($this->sandbox.'/visite.php', '<?php require '.var_export($this->sandbox.'/maintenance.php', true).'; echo "site";');
        exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($this->sandbox.'/visite.php').' 2>&1', $out);
        $this->assertSame('site', implode("\n", $out));
        $this->assertOldSite();
        $this->assertFileDoesNotExist($this->sandbox.'/maintenance.php');
    }

    public function test_the_daily_check_warns_administrators_once(): void
    {
        $this->publish();
        Notification::fake();
        $admin = $this->admin();
        $this->artisan('geniuspress:update-check')->assertSuccessful();
        $this->artisan('geniuspress:update-check')->assertSuccessful();
        Notification::assertSentToTimes($admin, UpdateAvailable::class, 1);
    }

    public function test_a_git_checkout_is_never_replaced(): void
    {
        $this->publish();
        app(Updates::class)->check();
        File::ensureDirectoryExists($this->site.'/.git');
        $this->assertSame('git', app(Updates::class)->blocker());
        $this->actingAs($this->admin())->get(route('admin.updates.index'))->assertOk()->assertSee('git pull')->assertDontSee('data-update-start', false);
        $this->postJson(route('admin.updates.step', 'download'))->assertStatus(422);
    }

    public function test_the_publisher_serves_only_signed_versions(): void
    {
        $this->admin(); // site installé
        File::put($this->sandbox.'/dist/geniuspress-9.2.0.zip', 'non signée');
        $this->get('/telecharger/version.json')->assertNotFound();
        $this->publish('9.1.0');
        $this->publish('9.0.10');
        $json = $this->get('/telecharger/version.json')->assertOk()->getContent();
        $this->assertSame('9.1.0', Release::parse($json, Release::publicKey())->version);
        $this->get('/telecharger/geniuspress-9.1.0.zip')->assertOk();
        $this->get('/telecharger/geniuspress-9.2.0.zip')->assertNotFound();
    }

    public function test_the_release_key_stays_outside_the_project(): void
    {
        config(['geniuspress.updates.public_key' => $this->sandbox.'/neuve.txt']);
        $this->artisan('geniuspress:release-key', ['path' => base_path('cle.pem')])->assertFailed();
        $this->assertFileDoesNotExist(base_path('cle.pem'));
        $path = sys_get_temp_dir().'/gp-cle-'.uniqid().'.pem';
        $this->artisan('geniuspress:release-key', ['path' => $path])->assertSuccessful();
        $this->assertStringContainsString('PRIVATE KEY', file_get_contents($path));
        $this->assertStringContainsString('PUBLIC KEY', file_get_contents($this->sandbox.'/neuve.txt'));
        $this->artisan('geniuspress:release-key', ['path' => $path.'2'])->assertFailed();
        unlink($path);
    }
}
