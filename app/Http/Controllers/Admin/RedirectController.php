<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Redirect;
use Illuminate\Http\Request;

/** Marketing → Redirections : anciennes adresses (automatiques) et redirections ajoutées à la main. */
class RedirectController extends Controller
{
    public function index(Request $request)
    {
        $redirects = Redirect::query()
            ->when(trim($request->string('q')->toString()), fn ($q, $term) => $q->where(fn ($w) => $w->where('from_path', 'like', "%{$term}%")->orWhere('to_path', 'like', "%{$term}%")))
            ->latest('updated_at')->paginate(50)->withQueryString();

        return view('admin.redirects.index', ['redirects' => $redirects]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'from_path' => ['required', 'string', 'max:190', 'regex:~^/?[^\s?#]+$~'],
            'to_path' => ['required', 'string', 'max:500', 'regex:~^(https?://\S+|/\S*)$~'],
        ]);
        $from = Redirect::normalize($data['from_path']);
        if ($from === '/' || str_starts_with($from, '/admin') || str_starts_with($from, '/compte') || str_starts_with($from, '/console')) {
            return back()->withInput()->withErrors(['from_path' => __('Cette adresse ne peut pas être redirigée.')]);
        }
        $to = str_starts_with($data['to_path'], 'http') ? $data['to_path'] : Redirect::normalize($data['to_path']);
        if ($to === $from) {
            return back()->withInput()->withErrors(['to_path' => __('L’adresse de destination doit être différente.')]);
        }
        if (str_starts_with($to, 'http')) {
            Redirect::query()->updateOrCreate(['from_path' => $from], ['to_path' => $to, 'automatic' => false]);
        } else {
            Redirect::record($from, $to, automatic: false);
        }

        return back()->with('status', __('Redirection enregistrée : :from mène à :to.', ['from' => $from, 'to' => $to]));
    }

    public function destroy(Redirect $redirect)
    {
        $redirect->delete();

        return back()->with('status', __('Redirection supprimée.'));
    }
}
