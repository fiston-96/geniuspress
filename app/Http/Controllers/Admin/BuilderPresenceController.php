<?php

namespace App\Http\Controllers\Admin;

use App\Builder\EditGuard;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Builder ouvert : signale la présence de l'utilisateur et renvoie qui d'autre modifie le même document. */
class BuilderPresenceController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate(['type' => ['required', 'in:'.implode(',', array_keys(EditGuard::TYPES))], 'id' => ['required', 'integer'], 'leave' => ['sometimes', 'boolean']]);
        $doc = EditGuard::TYPES[$data['type']]::query()->withoutContent()->findOrFail($data['id']);
        match ($data['type']) {
            'post' => Gate::authorize('edit-post', $doc),
            'layout' => Gate::authorize('admin'),
            default => Gate::authorize('pages'),
        };
        if ($request->boolean('leave')) {
            EditGuard::leave($data['type'], $doc->id, $request->user());

            return response()->json(['others' => []]);
        }

        return response()->json(['others' => EditGuard::ping($data['type'], $doc->id, $request->user()), 'savedAt' => EditGuard::stamp($doc)]);
    }
}
