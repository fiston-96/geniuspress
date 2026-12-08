<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Post;
use App\Commerce\Commerce;
use App\Commerce\Models\Location;
use App\Models\User;
use App\Notifications\UserInvitation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Throwable;

/**
 * Utilisateurs de l'administration (administrateurs seulement) : liste, invitation, rôles,
 * réinitialisation du mot de passe, suppression. Jamais son propre compte ni le dernier
 * administrateur ; les contenus d'une personne supprimée sont rattachés à qui la supprime.
 */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $role = in_array($request->query('role'), User::ROLES, true) ? $request->query('role') : null;
        $users = User::query()
            ->when($request->string('q')->toString(), fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")))
            ->when($role, fn ($q, $r) => $q->where('role', $r))
            ->withCount(['pages', 'posts'])
            ->orderByRaw("case role when 'admin' then 0 when 'editor' then 1 else 2 end")->orderBy('name')
            ->paginate(30)->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'counts' => User::query()->selectRaw('role, count(*) as n')->groupBy('role')->pluck('n', 'role'),
            'roles' => User::roleLabels(),
        ]);
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['role' => User::ROLE_EDITOR]), 'roles' => User::roleLabels(), 'help' => User::roleHelp()] + $this->shopOptions());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(User::ROLES)],
            'invite' => ['nullable', 'boolean'],
            'password' => [$request->boolean('invite') ? 'nullable' : 'required', 'nullable', 'confirmed', PasswordRule::min(10)->letters()->numbers()],
        ] + $this->shopRules());
        $user = User::create([
            'name' => $data['name'],
            'email' => Str::lower($data['email']),
            'role' => $data['role'],
            // Invitation : mot de passe aléatoire jamais communiqué, la personne choisit le sien.
            'password' => $request->boolean('invite') ? Str::password(40) : $data['password'],
        ] + $this->shopValues($data));

        if ($request->boolean('invite')) {
            $sent = $this->invite($user, $request->user());

            return redirect()->route('admin.users.index')->with('status', $sent
                ? __('Invitation envoyée à :email.', ['email' => $user->email])
                : __('Compte créé, mais l’e-mail d’invitation n’est pas parti : vérifiez les réglages d’envoi des e-mails, puis renvoyez-la.'));
        }

        return redirect()->route('admin.users.index')->with('status', __('Utilisateur ajouté : :name.', ['name' => $user->name]));
    }

    public function edit(User $user)
    {
        return view('admin.users.form', ['user' => $user, 'roles' => User::roleLabels(), 'help' => User::roleHelp()] + $this->shopOptions());
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(User::ROLES)],
        ] + $this->shopRules());
        // On ne retire pas le rôle du dernier administrateur (personne ne pourrait plus gérer le site).
        if ($user->isAdmin() && $data['role'] !== User::ROLE_ADMIN && $this->lastAdmin($user)) {
            return back()->withErrors(['role' => __('C’est le dernier administrateur : donnez d’abord ce rôle à quelqu’un d’autre.')])->withInput();
        }
        $user->update(['name' => $data['name'], 'email' => Str::lower($data['email']), 'role' => $data['role']] + $this->shopValues($data));

        return redirect()->route('admin.users.index')->with('status', __('Utilisateur enregistré : :name.', ['name' => $user->name]));
    }

    /** Rôle boutique et magasin (seulement quand la boutique est activée). */
    private function shopOptions(): array
    {
        return Commerce::enabled() ? [
            'shopRoles' => Commerce::roleLabels(), 'shopHelp' => Commerce::roleHelp(),
            'shopLocations' => Location::query()->active()->orderBy('name')->pluck('name', 'id'),
        ] : [];
    }

    private function shopRules(): array
    {
        return Commerce::enabled() ? [
            'shop_role' => ['nullable', Rule::in(Commerce::ROLES)],
            'shop_location_id' => ['nullable', 'integer', Rule::exists('shop_locations', 'id')],
            'shop_commission' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ] : [];
    }

    private function shopValues(array $data): array
    {
        if (! Commerce::enabled()) {
            return [];
        }
        $role = $data['shop_role'] ?? null;

        return ['shop_role' => $role, 'shop_location_id' => $role ? ($data['shop_location_id'] ?? null) : null]
            + (Commerce::feature('commissions') ? ['shop_commission' => $data['shop_commission'] ?? null] : []);
    }

    /** Renvoie une invitation, ou un lien pour choisir un nouveau mot de passe. */
    public function sendLink(Request $request, User $user)
    {
        return back()->with('status', $this->invite($user, $request->user())
            ? __('Lien envoyé à :email.', ['email' => $user->email])
            : __('L’e-mail n’est pas parti : vérifiez les réglages d’envoi des e-mails.'));
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 422, __('Vous ne pouvez pas supprimer votre propre compte.'));
        abort_if($user->isAdmin() && $this->lastAdmin($user), 422, __('C’est le dernier administrateur : donnez d’abord ce rôle à quelqu’un d’autre.'));

        DB::transaction(function () use ($user, $request) {
            // Les contenus restent, rattachés à la personne qui supprime le compte.
            Page::query()->where('author_id', $user->id)->update(['author_id' => $request->user()->id]);
            Post::query()->where('author_id', $user->id)->update(['author_id' => $request->user()->id]);
            $user->delete();
        });

        return redirect()->route('admin.users.index')->with('status', __('Utilisateur supprimé ; ses contenus vous sont rattachés.'));
    }

    private function lastAdmin(User $user): bool
    {
        return User::query()->where('role', User::ROLE_ADMIN)->whereKeyNot($user->id)->doesntExist();
    }

    private function invite(User $user, User $inviter): bool
    {
        try {
            $token = Password::broker('users')->createToken($user);
            $user->notify(new UserInvitation(route('password.reset', ['token' => $token, 'email' => $user->email]), $inviter->name, User::roleLabels()[$user->role] ?? $user->role));

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
