<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Support\SvgSanitizer;
use Symfony\Component\Mime\MimeTypes;

class MediaController extends Controller
{
    /**
     * Images, documents (PDF, bureautique), vidéos, sons (lecteur audio) et animations
     * Lottie (JSON). Même liste à l'import d'un site (SiteImporter::MEDIA_TYPES).
     */
    public const MIMES = 'jpg,jpeg,png,gif,webp,svg,pdf,doc,docx,xls,xlsx,ppt,pptx,odt,ods,odp,mp4,webm,mp3,m4a,ogg,wav,json';

    /** Vidéos et sons : jusqu'à 30 Mo ; images et documents : 10 Mo. */
    private const LARGE = ['mp4', 'webm', 'mp3', 'm4a', 'ogg', 'wav'];

    /** Sortes de fichiers (filtre de la médiathèque et du sélecteur du builder). */
    public const KINDS = ['image', 'video', 'audio', 'document', 'lottie'];

    public function index(Request $request)
    {
        $kind = in_array($request->string('kind')->toString(), self::KINDS, true) ? $request->string('kind')->toString() : null;
        // Toute la médiathèque, page par page, avec recherche par nom ou texte alternatif.
        $media = Media::query()
            ->when($kind, fn ($q) => self::ofKind($q, $kind))
            ->when(trim($request->string('q')->toString()), fn ($q, $term) => $q->where(fn ($w) => $w->where('original_name', 'like', '%'.addcslashes($term, '%_\\').'%')->orWhere('alt', 'like', '%'.addcslashes($term, '%_\\').'%')))
            ->latest()->latest('id')->paginate(48)->withQueryString();

        if ($request->wantsJson()) {
            return $media;
        }

        return view('admin.media.index', ['media' => $media, 'kind' => $kind]);
    }

    private static function ofKind($query, string $kind)
    {
        $lottie = fn ($q) => $q->where('mime_type', 'application/json')->orWhere('path', 'like', '%.json');

        return match ($kind) {
            'image', 'video', 'audio' => $query->where('mime_type', 'like', $kind.'/%'),
            'lottie' => $query->where($lottie),
            default => $query->where('mime_type', 'not like', 'image/%')->where('mime_type', 'not like', 'video/%')->where('mime_type', 'not like', 'audio/%')
                ->whereNot($lottie),
        };
    }

    /**
     * Où le fichier est utilisé : réglages du site (logo, icône, image de partage…), pages, articles,
     * gabarits. Un fichier utilisé n'est pas supprimé (sinon : image cassée, logo disparu).
     *
     * @return list<string>
     */
    public static function usages(Media $media): array
    {
        // Nom du fichier (unique par son suffixe au hasard) : le contenu JSON peut échapper les « / » du chemin.
        $needle = basename($media->path);
        $uses = [];
        if (str_contains(json_encode(\App\Models\Setting::publicValues(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), $needle)) {
            $uses[] = __('les réglages du site (logo, icône, image de partage…)');
        }
        $like = '%'.$needle.'%';
        foreach ([[\App\Models\Page::class, __('la page « :title »')], [\App\Models\Post::class, __('l’article « :title »')], [\App\Models\Layout::class, __('le gabarit « :title »')]] as [$model, $label]) {
            $column = $model === \App\Models\Layout::class ? 'name' : 'title';
            // Par son nom de fichier, ou par son identifiant (« media_id », « cover_media_id »… ; MySQL ajoute une espace après « : »).
            $byId = [];
            foreach (['":'.$media->id.',', '":'.$media->id.'}', '": '.$media->id.',', '": '.$media->id.'}'] as $end) {
                $byId[] = '%media_id'.$end.'%';
            }
            $found = $model::query()->where(fn ($q) => $q->where('content', 'like', $like)->orWhere('draft_content', 'like', $like)
                ->orWhere(fn ($w) => array_map(fn ($p) => $w->orWhere('content', 'like', $p)->orWhere('draft_content', 'like', $p), $byId))
                ->when($model === \App\Models\Post::class, fn ($w) => $w->orWhere('featured_media_id', $media->id)))->limit(3)->pluck($column);
            foreach ($found as $title) {
                $uses[] = str_replace(':title', (string) $title, $label);
            }
        }

        return $uses;
    }

    public function store(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:30720', 'extensions:'.self::MIMES],
            'alt' => ['nullable', 'string', 'max:300'],
        ]);

        $file = $request->file('file');
        $ext = self::extension($file);
        abort_unless(in_array($ext, explode(',', self::MIMES), true), 422, __('Type de fichier non autorisé.'));
        abort_if(! in_array($ext, self::LARGE, true) && $file->getSize() > 10 * 1024 * 1024, 422, __('Les images et documents sont limités à 10 Mo.'));
        // Animation Lottie : un JSON valide qui décrit une animation (« layers »), rien d'autre.
        if ($ext === 'json' && ! is_array(json_decode((string) file_get_contents($file->getRealPath()), true)['layers'] ?? null)) {
            abort(422, __('Ce fichier JSON n’est pas une animation Lottie.'));
        }

        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'fichier';
        $target = 'uploads/'.now()->format('Y/m').'/'.$name.'-'.Str::lower(Str::random(6)).'.'.$ext;
        $size = $file->getSize();
        if ($ext === 'svg') {
            // Un SVG peut contenir du code : il est réécrit sans rien d'exécutable (App\Support\SvgSanitizer).
            $clean = SvgSanitizer::clean((string) file_get_contents($file->getRealPath()));
            abort_if($clean === null, 422, __('Ce fichier SVG est illisible ou contient des éléments interdits : il a été refusé.'));
            Storage::disk('public')->put($target, $clean);
            [$path, $size] = [$target, strlen($clean)];
        } else {
            $path = $file->storeAs(dirname($target), basename($target), 'public');
        }

        [$w, $h] = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) ? (@getimagesize($file->getRealPath()) ?: [null, null]) : [null, null];

        $media = Media::create([
            'user_id' => $request->user()->id,
            'disk' => 'public',
            'path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => $size,
            'width' => $w,
            'height' => $h,
            'alt' => $request->input('alt'),
        ]);

        return $request->wantsJson()
            ? response()->json($media, 201)
            : back()->with('status', __('Fichier ajouté.'));
    }

    /**
     * Extension enregistrée : celle du fichier envoyé quand son contenu la confirme
     * (« .mp3 » plutôt que « .mpga », « .json » d'un texte), sinon celle devinée du contenu.
     */
    private static function extension(UploadedFile $file): string
    {
        $client = strtolower($file->getClientOriginalExtension());
        $guess = strtolower((string) $file->guessExtension());
        $mime = (string) $file->getMimeType();
        $matches = $client === $guess
            || in_array($mime, MimeTypes::getDefault()->getMimeTypes($client), true)
            || ($client === 'json' && in_array($mime, ['text/plain', 'application/json'], true));

        return $client !== '' && $matches ? $client : ($guess ?: $client);
    }

    public function update(Request $request, Media $media)
    {
        $media->update($request->validate(['alt' => ['nullable', 'string', 'max:300']]));

        return $request->wantsJson() ? $media : back()->with('status', __('Texte alternatif enregistré.'));
    }

    public function destroy(Request $request, Media $media)
    {
        // Un auteur ne supprime que ses propres fichiers.
        abort_if($request->user()->isAuthor() && $media->user_id !== $request->user()->id, 403, __('Vous ne pouvez supprimer que les fichiers que vous avez envoyés.'));
        if ($uses = self::usages($media)) {
            $message = __('Ce fichier est utilisé dans :places : remplacez-le d’abord, puis supprimez-le.', ['places' => implode(', ', $uses)]);
            abort_if($request->wantsJson(), 422, $message);

            return back()->withErrors(['file' => $message]);
        }
        Storage::disk($media->disk)->delete($media->path);
        $media->delete();

        return $request->wantsJson() ? response()->noContent() : back()->with('status', __('Fichier supprimé.'));
    }
}
