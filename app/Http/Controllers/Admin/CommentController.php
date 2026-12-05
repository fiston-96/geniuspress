<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Modération des commentaires : à relire, publiés, indésirables. */
class CommentController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('statut'), Comment::STATUSES, true) ? $request->query('statut') : Comment::PENDING;

        return view('admin.comments.index', [
            'status' => $status,
            'counts' => Comment::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'comments' => Comment::query()->with('post:id,title,slug,locale')->where('status', $status)
                ->latest()->paginate(30)->withQueryString(),
        ]);
    }

    public function update(Request $request, Comment $comment)
    {
        $data = $request->validate(['status' => ['required', Rule::in(Comment::STATUSES)]]);
        $comment->update(['status' => $data['status']]);

        return back()->with('status', match ($data['status']) {
            Comment::APPROVED => __('Commentaire publié.'),
            Comment::SPAM => __('Commentaire classé comme indésirable.'),
            default => __('Commentaire remis en attente.'),
        });
    }

    public function destroy(Comment $comment)
    {
        $comment->delete();

        return back()->with('status', __('Commentaire supprimé.'));
    }
}
