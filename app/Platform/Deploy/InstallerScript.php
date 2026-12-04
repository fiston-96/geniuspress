<?php

namespace App\Platform\Deploy;

/**
 * Installateur à usage unique déposé chez le client (resources/deploy/installer.stub) :
 * le modèle reçoit ses réglages sous forme de tableau PHP littéral (var_export).
 */
final class InstallerScript
{
    public const MARKER = '/*GP_CONFIG*/';

    public static function render(array $config): string
    {
        $template = (string) file_get_contents(resource_path('deploy/installer.stub'));

        return str_replace(self::MARKER, var_export($config, true), $template);
    }
}
