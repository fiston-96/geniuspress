<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Support\ImageVariants;
use Illuminate\Console\Command;

/** Crée les versions réduites des photos déjà dans la médiathèque (les nouvelles en ont dès l'envoi). */
class ImagesCommand extends Command
{
    protected $signature = 'geniuspress:images {--limit=500 : Nombre de photos traitées au plus}';

    protected $description = 'Crée les versions réduites des photos de la médiathèque';

    public function handle(): int
    {
        $done = 0;
        Media::query()->whereNull('variants')->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/webp'])
            ->orderBy('id')->limit(max(1, (int) $this->option('limit')))
            ->each(function (Media $media) use (&$done) {
                if (ImageVariants::process($media)) {
                    $done++;
                }
            });
        $this->info(trans_choice(':count photo traitée.|:count photos traitées.', $done, ['count' => $done]));

        return self::SUCCESS;
    }
}
