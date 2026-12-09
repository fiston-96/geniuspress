<?php

namespace App\Models;

use App\Support\ImageVariants;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable(['user_id', 'disk', 'path', 'original_name', 'mime_type', 'size', 'width', 'height', 'alt'])]
class Media extends Model
{
    protected $table = 'media';

    protected $appends = ['url'];

    protected $hidden = ['variants'];

    protected static function booted(): void
    {
        // Photo envoyée (médiathèque, modèle, import) : versions réduites pour les pages (App\Support\ImageVariants).
        static::created(fn (Media $media) => ImageVariants::process($media));
        static::deleted(fn (Media $media) => ImageVariants::delete($media));
    }

    protected function casts(): array
    {
        return ['variants' => 'array'];
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }

    /** « url 480w, url 960w, … » : versions réduites puis l'original, ou null s'il n'y en a pas. */
    public function srcset(): ?string
    {
        if (! $this->variants || ! $this->width) {
            return null;
        }
        $disk = Storage::disk($this->disk);
        $set = [];
        foreach ($this->variants as $width => $path) {
            $set[] = $disk->url($path).' '.$width.'w';
        }
        $set[] = $this->url.' '.$this->width.'w';

        return implode(', ', $set);
    }
}
