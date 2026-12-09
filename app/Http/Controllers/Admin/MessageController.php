<?php

namespace App\Http\Controllers\Admin;

use App\Commerce\Csv;
use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Messages reçus par les formulaires du site : recherche, filtre par formulaire, export CSV. */
class MessageController extends Controller
{
    /** Réponses exportées au plus en une fois. */
    public const EXPORT_MAX = 5000;

    public function index(Request $request)
    {
        return view('admin.messages', [
            'messages' => $this->filtered($request)->with(['page:id,title,slug,locale', 'layout:id,name'])->latest()->latest('id')->paginate(30)->withQueryString(),
            'forms' => FormSubmission::query()->whereNotNull('form_name')->distinct()->orderBy('form_name')->pluck('form_name'),
        ]);
    }

    /** Réponses filtrées, une colonne par champ (dans l'ordre des formulaires), ouvrables dans un tableur. */
    public function export(Request $request)
    {
        $messages = $this->filtered($request)->with(['page:id,title,slug,locale', 'layout:id,name'])->latest()->latest('id')->limit(self::EXPORT_MAX)->get();
        $columns = [];
        $rows = [];
        foreach ($messages as $m) {
            $row = [];
            foreach ($m->fields() as [$label, $value]) {
                $columns[$label] = true;
                $row[$label] = $value;
            }
            $rows[] = [$m, $row];
        }
        $labels = array_keys($columns);

        return Csv::download('messages-'.now()->format('Y-m-d'), [__('Reçu le'), __('Formulaire'), __('Page'), ...$labels],
            (function () use ($rows, $labels) {
                foreach ($rows as [$m, $row]) {
                    yield [$m->created_at->format('Y-m-d H:i'), (string) $m->form_name, $m->source(), ...array_map(fn ($l) => $row[$l] ?? '', $labels)];
                }
            })());
    }

    public function show(FormSubmission $message)
    {
        $message->read_at ??= now();
        $message->save();

        return view('admin.message', ['message' => $message->load(['page:id,title,slug,locale', 'layout:id,name'])]);
    }

    public function destroy(FormSubmission $message)
    {
        $message->delete();

        return redirect()->route('admin.messages.index')->with('status', __('Message supprimé.'));
    }

    /** Recherche (dans toutes les réponses), formulaire, non lus. */
    private function filtered(Request $request): Builder
    {
        return FormSubmission::query()
            ->when($request->string('form')->toString(), fn ($q, $form) => $q->where('form_name', $form))
            ->when($request->boolean('unread'), fn ($q) => $q->whereNull('read_at'))
            ->when(trim($request->string('q')->toString()), function ($q, $term) {
                foreach (array_slice(array_filter(preg_split('/\s+/u', $term)), 0, 5) as $word) {
                    // Le JSON enregistré peut garder les accents échappés (« é ») : on cherche les deux formes.
                    $escaped = trim(json_encode($word), '"');
                    // MySQL lit « \ » comme caractère d'échappement de LIKE (il faut le doubler) ; SQLite, non.
                    if (\Illuminate\Support\Facades\DB::connection()->getDriverName() !== 'sqlite') {
                        $escaped = str_replace('\\', '\\\\', $escaped);
                    }
                    $q->where(fn ($w) => $w->where('data', 'like', '%'.addcslashes($word, '%_').'%')
                        ->orWhere('data', 'like', '%'.addcslashes($escaped, '%_').'%')
                        ->orWhere('form_name', 'like', '%'.addcslashes($word, '%_').'%'));
                }
            });
    }
}
