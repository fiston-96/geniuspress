<?php

namespace App\Notifications;

use App\Models\Comment;
use Illuminate\Support\Str;

/** Nouveau commentaire à relire (cloche des administrateurs). */
class CommentReceived extends Notice
{
    public function __construct(private Comment $comment) {}

    public function title(): array
    {
        return ['Commentaire à relire de :name', ['name' => $this->comment->name]];
    }

    public function body(): ?array
    {
        return ['Article « :post » : :excerpt', ['post' => $this->comment->post?->title ?? '?', 'excerpt' => Str::limit($this->comment->body, 120)]];
    }

    public function url(): ?string
    {
        return route('admin.comments.index');
    }

    public function icon(): string
    {
        return 'mail';
    }
}
