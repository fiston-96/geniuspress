<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Notifications\CommentReceived;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * Envoi d'un commentaire (widget post-comments). Toujours en attente de relecture ;
 * robots écartés par un champ piège et un délai minimal, comme les formulaires de contact.
 */
class CommentController extends Controller
{
    private const MIN_SECONDS = 3;

    public function store(Request $request)
    {
        $post = Post::query()->published()->find((int) $request->input('post'));
        abort_unless($post, 404);
        $widget = preg_match('/^[A-Za-z0-9_-]{1,40}$/', (string) $request->input('widget')) ? $request->input('widget') : 'comments';
        $back = fn () => redirect()->to($post->url().'#gp-comments-'.$widget);

        try {
            $shownAt = (int) Crypt::decryptString((string) $request->input('_ts'));
        } catch (Throwable) {
            $shownAt = time();
        }
        if ($request->filled('website') || time() - $shownAt < self::MIN_SECONDS) {
            return $back()->with('gp_comment_sent', $post->id);
        }

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190'],
            'body' => ['required', 'string', 'min:2', 'max:3000'],
        ], [], ['name' => __('nom', [], $post->locale), 'email' => __('e-mail', [], $post->locale), 'body' => __('commentaire', [], $post->locale)]);
        if ($validator->fails()) {
            return $back()->withErrors($validator, 'gp_comment')->withInput($request->only(['name', 'email', 'body']));
        }

        $data = $validator->validated();
        $comment = Comment::create([
            'post_id' => $post->id,
            'name' => trim($data['name']),
            'email' => mb_strtolower(trim($data['email'])),
            'body' => trim($data['body']),
            'status' => Comment::PENDING,
            'ip_hash' => hash('sha256', $request->ip().'|'.config('app.key')),
        ]);
        try {
            Notification::send(User::query()->where('role', User::ROLE_ADMIN)->get(), new CommentReceived($comment));
        } catch (Throwable $e) {
            report($e);
        }

        return $back()->with('gp_comment_sent', $post->id);
    }
}
