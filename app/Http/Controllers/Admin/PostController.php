<?php

namespace App\Http\Controllers\Admin;

use App\Builder\BuilderBoot;
use App\Builder\ContentSanitizer;
use App\Builder\DocumentSaver;
use App\Http\Controllers\Controller;
use App\Models\ContentRevision;
use App\Models\Media;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Term;
use App\Plugins\Hooks;
use App\Site\SiteContext;
use App\Site\SiteResponder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Articles : liste, réglages (catégories, étiquettes, image à la une, publication), builder. */
class PostController extends Controller
{
    public function index(Request $request)
    {
        $trash = $request->string('status')->toString() === 'trash';
        $posts = Post::query()->withoutContent()->when($trash, fn ($q) => $q->onlyTrashed())
            // Un auteur ne voit que ses propres articles.
            ->when($request->user()->isAuthor(), fn ($q) => $q->where('author_id', $request->user()->id))
            ->when($request->string('q')->toString(), fn ($q, $term) => $q->where('title', 'like', "%{$term}%"))
            ->when(! $trash && $request->string('status')->toString(), fn ($q) => match ($request->string('status')->toString()) {
                'scheduled' => $q->where('status', Post::STATUS_PUBLISHED)->where('published_at', '>', now()),
                'published' => $q->published(),
                default => $q->where('status', $request->string('status')->toString()),
            })
            ->when($request->integer('category'), fn ($q, $id) => $q->whereHas('terms', fn ($t) => $t->whereKey($id)))
            ->with(['author:id,name', 'categories', 'featuredMedia'])
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('admin.posts.index', [
            'posts' => $posts, 'trash' => $trash,
            'categories' => Term::query()->where('taxonomy', Term::CATEGORY)->orderBy('locale')->orderBy('name')->get(),
            'blog' => (array) Setting::read('blog'),
            'locales' => $this->locales(),
            // Page des articles conçue dans le builder (gabarit « Archive » actif), pour les administrateurs.
            'archiveLayout' => $request->user()->isAdmin() ? \App\Models\Layout::query()->withoutContent()->where('type', 'archive')->where('status', \App\Models\Layout::STATUS_PUBLISHED)->orderByDesc('priority')->first() : null,
        ]);
    }

    /** Réglages du blog : titre et adresse par langue, nombre d'articles par page. */
    public function settings(Request $request)
    {
        $data = $request->validate([
            'blog' => ['array'],
            'blog.*.title' => ['nullable', 'string', 'max:60'],
            'blog.*.base' => ['nullable', 'string', 'max:40'],
            'per_page' => ['required', 'integer', 'min:1', 'max:48'],
        ]);
        $blog = ['locales' => [], 'per_page' => (int) $data['per_page']];
        foreach ($this->locales() as $code) {
            $base = Post::normalizeSlug($data['blog'][$code]['base'] ?? '');
            if ($base !== '' && \App\Models\Page::isReservedSlug($base)) {
                return back()->withErrors(['blog' => __('Cette adresse est réservée.')]);
            }
            $blog['locales'][$code] = array_filter([
                'title' => trim(strip_tags((string) ($data['blog'][$code]['title'] ?? ''))),
                'base' => $base,
            ]);
        }
        Setting::write(['blog' => $blog]);

        return back()->with('status', __('Réglages du blog enregistrés.'));
    }

    public function create()
    {
        return $this->form(new Post(['locale' => $this->locales()[0]]));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $post = Post::create($data['post'] + ['author_id' => $request->user()->id, 'status' => Post::STATUS_DRAFT]);
        $this->syncTerms($post, $data);

        return redirect()->route('admin.posts.builder', $post);
    }

    public function edit(Post $post)
    {
        \Illuminate\Support\Facades\Gate::authorize('edit-post', $post);
        return $this->form($post->load('terms'));
    }

    public function update(Request $request, Post $post)
    {
        \Illuminate\Support\Facades\Gate::authorize('edit-post', $post);
        $data = $this->validated($request, $post);
        $post->fill($data['post']);
        if ($post->status === Post::STATUS_PUBLISHED && ! $post->published_at) {
            $post->published_at = now();
        }
        $post->save();
        $this->syncTerms($post, $data);
        if (is_array($request->input('translations'))) {
            \App\Site\Translations::link($post, $request->input('translations'));
        }
        Hooks::dispatch('post.saved', $post);

        return back()->with('status', $post->isScheduled() ? __('Article programmé.') : __('Article enregistré.'));
    }

    public function destroy(Post $post)
    {
        \Illuminate\Support\Facades\Gate::authorize('edit-post', $post);
        $post->moveToTrash();

        return redirect()->route('admin.posts.index')->with('status', __('Article mis à la corbeille : son adresse est libérée. Vous pouvez le restaurer depuis la corbeille.'));
    }

    public function restore(Post $post)
    {
        \Illuminate\Support\Facades\Gate::authorize('edit-post', $post);
        abort_unless($post->trashed(), 404);
        $post->restoreFromTrash();

        return redirect()->route('admin.posts.index', ['status' => 'trash'])->with('status', __('Article « :title » restauré.', ['title' => $post->title]));
    }

    /** Suppression définitive : seulement depuis la corbeille. */
    public function forceDestroy(Post $post)
    {
        \Illuminate\Support\Facades\Gate::authorize('edit-post', $post);
        abort_unless($post->trashed(), 404);
        $post->forceDelete();

        return redirect()->route('admin.posts.index', ['status' => 'trash'])->with('status', __('Article supprimé définitivement.'));
    }

    public function builder(Post $post)
    {
        \Illuminate\Support\Facades\Gate::authorize('edit-post', $post);
        return view('admin.builder', ['boot' => BuilderBoot::make('post',
            $post->only(['id', 'title', 'slug', 'locale', 'status']) + [
                'content' => app(ContentSanitizer::class)->sanitize($post->editableContent()),
                'has_draft' => $post->hasUnpublishedChanges(),
            ],
            DocumentSaver::revisions($post),
            [
                'back' => route('admin.posts.index'),
                'settings' => route('admin.posts.edit', $post),
                'content' => route('admin.posts.content', $post),
                'preview' => route('admin.posts.preview', $post),
                'restore' => route('admin.posts.revisions.restore', [$post, '__ID__']),
            ],
            Setting::publicValues(),
            ['translations' => $post->translations()->get(['id', 'locale', 'title', 'status'])
                ->map(fn ($t) => $t->only(['id', 'locale', 'title', 'status']) + ['builder_url' => route('admin.posts.builder', $t)])],
        )]);
    }

    public function saveContent(Request $request, Post $post, DocumentSaver $saver)
    {
        \Illuminate\Support\Facades\Gate::authorize('edit-post', $post);
        $request->validate(['content' => ['required', 'array'], 'publish' => ['sometimes', 'boolean'], 'auto' => ['sometimes', 'boolean']]);
        if ($conflict = \App\Builder\EditGuard::conflict($post, $request)) {
            return $conflict;
        }
        $result = $saver->save($post, $request->input('content'), $request->boolean('publish'), $request->user(), $request->boolean('auto'));
        Hooks::dispatch('post.saved', $post);
        if ($request->boolean('publish')) {
            Hooks::dispatch('post.published', $post);
        }

        return response()->json($result);
    }

    /** Aperçu exact de l'article en cours d'édition, avec les gabarits du thème. */
    public function preview(Request $request, Post $post, SiteResponder $responder)
    {
        \Illuminate\Support\Facades\Gate::authorize('edit-post', $post);
        $content = $request->input('content');
        $content = is_string($content) ? json_decode($content, true) : $content;
        abort_unless(is_array($content), 422, __('Contenu invalide.'));
        $post->content = $content;
        $post->load(['categories', 'tags', 'author', 'featuredMedia']);

        return $responder->respond(new SiteContext(SiteContext::POST, $post->locale, post: $post, preview: true));
    }

    public function restoreRevision(Post $post, ContentRevision $revision, DocumentSaver $saver)
    {
        \Illuminate\Support\Facades\Gate::authorize('edit-post', $post);
        return response()->json($saver->restore($post, $revision));
    }

    private function form(Post $post)
    {
        return view('admin.posts.form', [
            'post' => $post,
            'locales' => $this->locales(),
            'categories' => Term::query()->where('taxonomy', Term::CATEGORY)->orderBy('name')->get()->groupBy('locale'),
            'images' => Media::query()->where('mime_type', 'like', 'image/%')->latest('id')->limit(60)->get(),
            'translationChoices' => $post->exists ? \App\Site\Translations::choices($post, $this->locales()) : [],
        ]);
    }

    private function validated(Request $request, ?Post $post = null): array
    {
        $request->merge(['slug' => Post::normalizeSlug((string) ($request->input('slug') ?: $request->input('title')))]);
        $locale = $request->input('locale', $this->locales()[0]);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['required', 'string', 'max:120', Rule::notIn(Post::RESERVED_SLUGS), Rule::unique('posts')->where('locale', $locale)->ignore($post?->id)],
            'locale' => ['required', Rule::in($this->locales())],
            'status' => [$post ? 'required' : 'sometimes', Rule::in([Post::STATUS_DRAFT, Post::STATUS_PUBLISHED])],
            'published_at' => ['nullable', 'date'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'featured_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'meta_title' => ['nullable', 'string', 'max:190'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'categories' => ['nullable', 'array', 'max:20'],
            'categories.*' => ['integer', Rule::exists('terms', 'id')->where('taxonomy', Term::CATEGORY)->where('locale', $locale)],
            'tags' => ['nullable', 'string', 'max:500'],
        ], [
            'slug.unique' => __('Un autre article utilise déjà cette adresse.'),
            'slug.not_in' => __('Cette adresse est réservée.'),
            'categories.*.exists' => __('Choisissez des catégories de la langue de l’article.'),
        ]);

        $fields = array_intersect_key($data, array_flip(['title', 'slug', 'locale', 'status', 'excerpt', 'featured_media_id', 'meta_title', 'meta_description']));
        if ($request->has('published_at')) {
            $fields['published_at'] = filled($data['published_at'] ?? null) ? Carbon::parse($data['published_at']) : null;
        }

        return ['post' => $fields, 'categories' => $data['categories'] ?? [], 'tags' => (string) ($data['tags'] ?? ''), 'locale' => $locale];
    }

    /** Catégories cochées et étiquettes saisies (« santé, rentrée ») : les étiquettes manquantes sont créées. */
    private function syncTerms(Post $post, array $data): void
    {
        $tagIds = [];
        foreach (array_slice(array_unique(array_filter(array_map(fn ($t) => trim(strip_tags($t)), explode(',', $data['tags'])))), 0, 20) as $name) {
            $name = mb_substr($name, 0, 60);
            $slug = Post::normalizeSlug($name);
            if ($slug === '') {
                continue;
            }
            $tagIds[] = Term::query()->firstOrCreate(['taxonomy' => Term::TAG, 'locale' => $data['locale'], 'slug' => $slug], ['name' => $name])->id;
        }
        $post->terms()->sync([...$data['categories'], ...$tagIds]);
    }

    private function locales(): array
    {
        return (array) Setting::read('locales', ['fr']);
    }
}
