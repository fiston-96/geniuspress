<?php

namespace App\Support;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Photos servies à la bonne taille : à l'envoi, un original trop grand est ramené à MAX pixels de
 * large, et des versions WebP plus petites (WIDTHS) sont créées à côté. Le rendu des pages ajoute
 * « srcset » aux images (Renderer) : un téléphone ne télécharge plus la photo de 6 000 pixels.
 * Sans GD, ou pour une image trop lourde pour la mémoire, rien ne change.
 */
final class ImageVariants
{
    public const WIDTHS = [480, 960, 1600];

    public const MAX = 2400;

    private const TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public static function process(Media $media): bool
    {
        if (! in_array($media->mime_type, self::TYPES, true) || ! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) {
            return false;
        }
        $disk = Storage::disk($media->disk);
        try {
            if (! $disk->exists($media->path)) {
                return false;
            }
            $bytes = $disk->get($media->path);
            $info = @getimagesizefromstring($bytes);
            if (! $info || ! self::fits($info[0], $info[1])) {
                return false;
            }
            $image = @imagecreatefromstring($bytes);
            if (! $image) {
                return false;
            }
            unset($bytes);
            [$width, $height] = [imagesx($image), imagesy($image)];
            $changes = [];

            // Original trop grand : réduit (même format), il reste le lien « fichier d'origine » du site.
            if ($width > self::MAX) {
                $resized = self::resize($image, self::MAX);
                imagedestroy($image);
                $image = $resized;
                [$width, $height] = [imagesx($image), imagesy($image)];
                $encoded = self::encode($image, $media->mime_type);
                $disk->put($media->path, $encoded);
                $changes += ['width' => $width, 'height' => $height, 'size' => strlen($encoded)];
            }

            $variants = [];
            $base = preg_replace('/\.[a-z0-9]+$/i', '', $media->path);
            foreach (self::WIDTHS as $w) {
                if ($w >= $width) {
                    break;
                }
                $small = self::resize($image, $w);
                $path = $base.'-'.$w.'.webp';
                $disk->put($path, self::encode($small, 'image/webp'));
                imagedestroy($small);
                $variants[(string) $w] = $path;
            }
            imagedestroy($image);

            $media->forceFill($changes + ['variants' => $variants ?: null, 'width' => $width, 'height' => $height])->saveQuietly();

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    /** Efface les versions réduites (le fichier d'origine est effacé par la médiathèque). */
    public static function delete(Media $media): void
    {
        foreach ((array) $media->variants as $path) {
            Storage::disk($media->disk)->delete($path);
        }
    }

    /** Assez de mémoire pour décoder l'image (environ 5 octets par pixel, plus les versions) ? */
    private static function fits(int $width, int $height): bool
    {
        $limit = self::bytes((string) ini_get('memory_limit'));

        return $limit <= 0 || ($width * $height * 6) < ($limit - memory_get_usage()) * 0.7;
    }

    private static function bytes(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return -1;
        }
        $n = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $n * 1024 ** 3,
            'm' => $n * 1024 ** 2,
            'k' => $n * 1024,
            default => $n,
        };
    }

    private static function resize(\GdImage $image, int $width): \GdImage
    {
        $height = max(1, (int) round(imagesy($image) * $width / imagesx($image)));
        $out = imagecreatetruecolor($width, $height);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
        imagecopyresampled($out, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        return $out;
    }

    private static function encode(\GdImage $image, string $mime): string
    {
        ob_start();
        match ($mime) {
            'image/png' => imagepng($image, null, 7),
            'image/webp' => imagewebp($image, null, 80),
            default => imagejpeg($image, null, 85),
        };

        return (string) ob_get_clean();
    }
}
