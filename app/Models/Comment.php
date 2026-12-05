<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Commentaire d'un article ; l'adresse e-mail reste privée (administration seulement). */
#[Fillable(['post_id', 'name', 'email', 'body', 'status', 'ip_hash'])]
class Comment extends Model
{
    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const SPAM = 'spam';
    public const STATUSES = [self::PENDING, self::APPROVED, self::SPAM];

    protected $hidden = ['email', 'ip_hash'];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}
