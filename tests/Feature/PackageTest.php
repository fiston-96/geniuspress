<?php

namespace Tests\Feature;

use App\Console\Commands\PackageCommand;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Paquet téléchargeable : le projet au complet, jamais un secret ni une copie de configuration. */
class PackageTest extends TestCase
{
    public function test_secrets_and_copies_never_enter_the_package(): void
    {
        $root = $this->sandbox.'/projet';
        $kept = ['.env.example', '.htaccess', 'artisan', 'app/Commerce/Sales.php', 'templates/sectors/boutique-auto.php', 'resources/views/vendor/mail/html/button.blade.php'];
        $refused = ['.env', '.env.avant-limites', '.env.production', '.env.example.bak', '.env.backup', 'serveur.pem', 'prive.key', 'copie.sql', 'copie.sql.gz', 'sauvegarde.zip', 'auth.json',
            'bash.exe.stackdump', 'mise-en-service.html', 'storage/app/installed.lock', 'tests/Test.php', 'dist/x.txt', 'vendor/autoload.php', 'node_modules/a/b.js', 'templates/photos/choices.json', '.claude/launch.json', 'database/database.sqlite', 'bootstrap/cache/config.php'];
        foreach ([...$kept, ...$refused] as $file) {
            File::ensureDirectoryExists(dirname($root.'/'.$file));
            File::put($root.'/'.$file, 'x');
        }

        $files = array_map(fn ($f) => str_replace('\\', '/', $f->getRelativePathname()), iterator_to_array(PackageCommand::files($root), false));

        $this->assertEqualsCanonicalizing($kept, $files);
    }

    public function test_the_package_contains_the_shop(): void
    {
        $files = array_map(fn ($f) => str_replace('\\', '/', $f->getRelativePathname()), iterator_to_array(PackageCommand::files(base_path()), false));

        foreach (['.env.example', 'app/Commerce/Sales.php', 'routes/shop.php', 'app/Transfer/ShopImporter.php', 'lang/en.json', 'artisan'] as $file) {
            $this->assertContains($file, $files);
        }
        $this->assertSame([], array_values(array_filter($files, fn ($f) => preg_match('#(^|/)\.env(?!\.example$)#', $f))));
    }
}
