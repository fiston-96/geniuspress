@extends('layouts.admin')
@section('title', __('Commentaires'))
@section('content')
    <h1 class="text-2xl font-semibold tracking-tight">{{ __('Commentaires') }}</h1>
    <p class="mt-1 max-w-2xl text-sm text-slate-500">{{ __('Commentaires laissés sous les articles par le widget « Commentaires ». Aucun n’apparaît sur le site avant d’être publié ici ; les adresses e-mail ne sont jamais affichées aux visiteurs.') }}</p>

    @php
        $tabs = [
            \App\Models\Comment::PENDING => __('À relire'),
            \App\Models\Comment::APPROVED => __('Publiés'),
            \App\Models\Comment::SPAM => __('Indésirables'),
        ];
    @endphp
    <nav class="mt-6 flex flex-wrap gap-2" aria-label="{{ __('Statut des commentaires') }}">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('admin.comments.index', ['statut' => $key]) }}" @if ($status === $key) aria-current="page" @endif
               class="inline-flex items-center gap-2 rounded-lg px-3 py-1.5 text-sm font-medium {{ $status === $key ? 'bg-night text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">
                {{ $label }} <span class="text-xs opacity-70">{{ $counts[$key] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    @if ($comments->isEmpty())
        <p class="mt-6 rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">{{ __('Aucun commentaire ici.') }}</p>
    @else
        <ul class="mt-6 space-y-3">
            @foreach ($comments as $c)
                <li class="rounded-xl border border-slate-200 bg-white p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm"><strong>{{ $c->name }}</strong> <span class="text-slate-500">· {{ $c->email }}</span></p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ $c->created_at->translatedFormat('j M Y, H:i') }}
                                @if ($c->post) · <a class="text-brand-700 hover:underline" href="{{ $c->post->url() }}#commentaire-{{ $c->id }}" target="_blank" rel="noopener">{{ $c->post->title }}</a>@endif
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            @foreach ([\App\Models\Comment::APPROVED => ['check', __('Publier')], \App\Models\Comment::PENDING => ['undo-2', __('Remettre en attente')], \App\Models\Comment::SPAM => ['triangle-alert', __('Indésirable')]] as $target => [$icon, $label])
                                @continue($c->status === $target)
                                <form method="POST" action="{{ route('admin.comments.update', $c) }}">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="status" value="{{ $target }}">
                                    <button type="submit" class="grid h-9 w-9 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900 {{ $target === \App\Models\Comment::APPROVED ? 'text-emerald-700' : '' }}" title="{{ $label }}" aria-label="{{ $label }}"><x-icon :name="$icon" /></button>
                                </form>
                            @endforeach
                            <form method="POST" action="{{ route('admin.comments.destroy', $c) }}" onsubmit="return confirm(@js(__('Supprimer définitivement ce commentaire ?')))">
                                @csrf @method('DELETE')
                                <button type="submit" class="grid h-9 w-9 place-items-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-700" title="{{ __('Supprimer') }}" aria-label="{{ __('Supprimer') }}"><x-icon name="trash-2" /></button>
                            </form>
                        </div>
                    </div>
                    <p class="mt-3 whitespace-pre-line text-sm text-slate-700">{{ $c->body }}</p>
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $comments->links() }}</div>
    @endif
@endsection
