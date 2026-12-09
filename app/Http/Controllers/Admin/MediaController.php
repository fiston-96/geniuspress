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

    public function index(Request $request)
    {
        $media = Media::query()->latest()->paginate(48);

        if ($request->wantsJson()) {
            return $media;
        }

        return view('admin.media.index', compact('media'));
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
        Storage::disk($media->disk)->delete($media->path);
        $media->delete();

        return $request->wantsJson() ? response()->noContent() : back()->with('status', __('Fichier supprimé.'));
    }
}
