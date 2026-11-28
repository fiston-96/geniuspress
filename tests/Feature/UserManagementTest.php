<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\UserInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Utilisateurs : liste, invitation, rôles (dont « Auteur »), protections du dernier administrateur. */
class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Setting::write(['site_name' => 'Solidarité Nord']);
        $this->admin = User::create(['name' => 'Awa Diallo', 'email' => 'admin@ong.test', 'password' => 'secret-password-1', 'role' => 'admin']);
    }

    private function user(string $role, string $email): User
    {
        return User::create(['name' => ucfirst($role), 'email' => $email, 'password' => 'secret-password-1', 'role' => $role]);
    }

    public function test_admin_lists_users_with_role_tabs_and_search(): void
    {
        $this->user('editor', 'edith@ong.test');
        $this->user('author', 'auteur@ong.test');

        $html = $this->actingAs($this->admin)->get(route('admin.users.index'))->assertOk()->getContent();
        foreach (['edith@ong.test', 'auteur@ong.test', 'Administrateur', 'Éditeur', 'Auteur', 'Jamais'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->get(route('admin.users.index', ['role' => 'author']))->assertSee('auteur@ong.test')->assertDontSee('edith@ong.test');
        $this->get(route('admin.users.index', ['q' => 'edith']))->assertSee('edith@ong.test')->assertDontSee('auteur@ong.test');
    }

    public function test_only_admins_manage_users(): void
    {
        $editor = $this->user('editor', 'edith@ong.test');
        $this->actingAs($editor)->get(route('admin.users.index'))->assertForbidden();
        $this->post(route('admin.users.store'), ['name' => 'X', 'email' => 'x@ong.test', 'role' => 'admin', 'invite' => '1'])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'x@ong.test']);
    }

    public function test_invitation_sends_a_link_to_choose_the_password(): void
    {
        Notification::fake();
        $this->actingAs($this->admin)->post(route('admin.users.store'), ['name' => 'Jean Kabila', 'email' => 'Jean@Ong.test', 'role' => 'author', 'invite' => '1'])
            ->assertRedirect(route('admin.users.index'))->assertSessionHas('status');

        $user = User::where('email', 'jean@ong.test')->firstOrFail();
        $this->assertSame('author', $user->role);
        Notification::assertSentTo($user, UserInvitation::class, function (UserInvitation $n) use ($user) {
            $mail = $n->toMail($user);

            return str_starts_with($n->url, rtrim(route('password.reset', ['token' => 'x']), 'x'))
                && str_contains($mail->subject, 'Solidarité Nord') && $mail->actionUrl === $n->url;
        });
    }

    public function test_password_can_be_set_directly(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.store'), ['name' => 'Edith', 'email' => 'edith@ong.test', 'role' => 'editor', 'invite' => '0', 'password' => 'court'])
            ->assertSessionHasErrors('password');
        $this->post(route('admin.users.store'), ['name' => 'Edith', 'email' => 'edith@ong.test', 'role' => 'editor', 'invite' => '0', 'password' => 'mot-de-passe-2026', 'password_confirmation' => 'mot-de-passe-2026'])
            ->assertRedirect(route('admin.users.index'));
        $this->assertTrue(auth()->attempt(['email' => 'edith@ong.test', 'password' => 'mot-de-passe-2026']));
    }

    public function test_last_admin_keeps_the_role_and_cannot_be_deleted(): void
    {
        $this->actingAs($this->admin)->put(route('admin.users.update', $this->admin), ['name' => 'Awa', 'email' => 'admin@ong.test', 'role' => 'editor'])
            ->assertSessionHasErrors('role');
        $this->assertSame('admin', $this->admin->fresh()->role);
        $this->delete(route('admin.users.destroy', $this->admin))->assertStatus(422);

        // Avec un second administrateur, le rôle peut changer.
        $other = $this->user('admin', 'second@ong.test');
        $this->put(route('admin.users.update', $other), ['name' => 'Second', 'email' => 'second@ong.test', 'role' => 'editor'])->assertRedirect();
        $this->assertSame('editor', $other->fresh()->role);
    }

    public function test_deleting_a_user_keeps_their_content(): void
    {
        $author = $this->user('author', 'auteur@ong.test');
        $post = Post::create(['title' => 'Mon article', 'slug' => 'mon-article', 'locale' => 'fr', 'status' => 'draft', 'author_id' => $author->id]);

        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $author))->assertRedirect(route('admin.users.index'));
        $this->assertModelMissing($author);
        $this->assertSame($this->admin->id, $post->fresh()->author_id);
    }

    public function test_author_only_sees_and_edits_own_posts(): void
    {
        $author = $this->user('author', 'auteur@ong.test');
        $mine = Post::create(['title' => 'Article de l’auteur', 'slug' => 'mien', 'locale' => 'fr', 'status' => 'draft', 'author_id' => $author->id]);
        $other = Post::create(['title' => 'Article de l’équipe', 'slug' => 'autre', 'locale' => 'fr', 'status' => 'draft', 'author_id' => $this->admin->id]);
        Page::create(['title' => 'Page secrète', 'slug' => 'secrete', 'status' => 'draft', 'locale' => 'fr']);

        $this->actingAs($author)->get(route('admin.posts.index'))->assertOk()->assertSee('Article de l’auteur')->assertDontSee('Article de l’équipe');
        $this->get(route('admin.posts.edit', $mine))->assertOk();
        $this->get(route('admin.posts.edit', $other))->assertForbidden();
        $this->get(route('admin.posts.builder', $other))->assertForbidden();
        $this->delete(route('admin.posts.destroy', $other))->assertForbidden();
        $this->get(route('admin.pages.index'))->assertForbidden();
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Page secrète');
    }

    public function test_login_records_the_last_login(): void
    {
        $this->post(route('login'), ['email' => 'admin@ong.test', 'password' => 'secret-password-1']);
        $this->assertNotNull($this->admin->fresh()->last_login_at);
    }
}
