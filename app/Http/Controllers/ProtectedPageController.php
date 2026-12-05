<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** Déverrouille une page protégée par mot de passe, pour la session du visiteur. */
class ProtectedPageController extends Controller
{
    public function unlock(Request $request, Page $page)
    {
        abort_unless($page->isProtected() && $page->isPublished(), 404);
        $data = $request->validate(['password' => ['required', 'string', 'max:100']]);

        if (! Hash::check($data['password'], (string) $page->password)) {
            return redirect()->to($page->url())->withErrors(['password' => __('Mot de passe incorrect.', [], $page->locale)]);
        }
        $request->session()->put($page->unlockKey(), true);

        return redirect()->to($page->url());
    }
}
