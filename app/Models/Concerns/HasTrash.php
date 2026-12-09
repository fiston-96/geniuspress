<?php

namespace App\Models\Concerns;

/**
 * Corbeille d'un contenu à adresse (page, article) : mis à la corbeille, il libère son adresse
 * (« -corbeille-ID » ajouté) ; restauré, il la reprend, ou une variante si elle a été réutilisée entre-temps.
 */
trait HasTrash
{
    public function moveToTrash(): void
    {
        if (! preg_match('/-corbeille-\d+$/', (string) $this->slug)) {
            $this->forceFill(['slug' => mb_substr((string) $this->slug, 0, 100).'-corbeille-'.$this->getKey()])->saveQuietly();
        }
        $this->delete();
    }

    /** Adresse d'avant la corbeille. */
    public function originalSlug(): string
    {
        return (string) preg_replace('/-corbeille-\d+$/', '', (string) $this->slug);
    }

    public function restoreFromTrash(): void
    {
        $base = $this->originalSlug() ?: 'page';
        $slug = $base;
        for ($n = 2; static::withTrashed()->where('locale', $this->locale)->where('slug', $slug)->whereKeyNot($this->getKey())->exists(); $n++) {
            $slug = $base.'-'.$n;
        }
        $this->restore();
        $this->forceFill(['slug' => $slug])->saveQuietly();
    }
}
