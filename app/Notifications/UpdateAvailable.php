<?php

namespace App\Notifications;

/** Une nouvelle version de GeniusPress est disponible (cloche des administrateurs). */
class UpdateAvailable extends Notice
{
    public function __construct(private string $version) {}

    public function title(): array
    {
        return ['GeniusPress :version est disponible', ['version' => $this->version]];
    }

    public function body(): ?array
    {
        return ['La mise à jour se fait en un clic, après une sauvegarde automatique.', []];
    }

    public function url(): ?string
    {
        return route('admin.updates.index');
    }

    public function icon(): string
    {
        return 'sparkles';
    }
}
