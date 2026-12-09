<?php

namespace App\Site;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Traductions reliées à la main (réglages d'une page ou d'un article) : pour chaque autre langue,
 * la page qui en est la traduction. Une page ne fait partie que d'un groupe : celle qui rejoint un
 * groupe quitte le sien, celle qui est remplacée ou retirée repart seule.
 */
final class Translations
{
    /**
     * Choix proposés : [langue => ['current' => id|null, 'options' => [id => titre]]].
     *
     * @param  class-string<Model>  $class
     */
    public static function choices(Model $item, array $locales): array
    {
        $class = $item::class;
        $choices = [];
        foreach ($locales as $code) {
            if ($code === $item->locale) {
                continue;
            }
            $options = $class::query()->where('locale', $code)->orderBy('title')->limit(500)->pluck('title', 'id')->all();
            $current = $item->exists ? $class::query()->where('locale', $code)->where('translation_group', $item->translation_group)->value('id') : null;
            $choices[$code] = ['current' => $current, 'options' => $options];
        }

        return $choices;
    }

    /** @param  array<string, mixed>  $selected  [langue => id ou vide] */
    public static function link(Model $item, array $selected): void
    {
        $class = $item::class;
        foreach ($selected as $code => $id) {
            if (! is_string($code) || $code === $item->locale) {
                continue;
            }
            $current = $class::query()->where('locale', $code)->where('translation_group', $item->translation_group)->get();
            $target = filled($id) ? $class::query()->where('locale', $code)->find((int) $id) : null;
            if ($target && $current->contains('id', $target->id) && $current->count() === 1) {
                continue; // Déjà reliée.
            }
            foreach ($current as $old) {
                if ($old->id !== $target?->id) {
                    $old->forceFill(['translation_group' => (string) Str::uuid()])->saveQuietly();
                }
            }
            $target?->forceFill(['translation_group' => $item->translation_group])->saveQuietly();
        }
    }
}
