<?php

namespace Tests\Feature\Platform;

use App\Notifications\TwoFactorRecoveryLink;
use App\Notifications\TwoFactorReset;
use App\Platform\Models\Operator;
use App\Support\Totp;
use Illuminate\Support\Facades\Notification;

/** Double authentification obligatoire de la console (audit, lot 2.8). */
class OperatorTwoFactorTest extends PlatformTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['geniuspress.platform.operator_two_factor' => true]);
    }

    private function operator(string $email = 'ops@test.local'): Operator
    {
        return Operator::create(['name' => 'Exploitante', 'email' => $email, 'password' => 'secret-password-1']);
    }

    public function test_codes_follow_rfc_6238(): void
    {
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'; // « 12345678901234567890 »
        $this->assertSame('287082', Totp::code($secret, intdiv(59, 30)));
        $this->assertSame('081804', Totp::code($secret, intdiv(1111111109, 30)));
        $step = Totp::verify($secret, '287 082', time: 59);
        $this->assertSame(1, $step);
        $this->assertNull(Totp::verify($secret, '287082', after: $step, time: 59), 'Un code ne sert qu’une fois.');
        $this->assertNull(Totp::verify($secret, '287082', time: 59 + 120));
    }

    public function test_an_operator_must_set_it_up_before_using_the_console(): void
    {
        $operator = $this->operator();
        $this->actingAs($operator, 'operator')->get(route('console.dashboard'))->assertRedirect(route('console.two-factor.show'));
        $this->get(route('console.customers.index'))->assertRedirect(route('console.two-factor.show'));

        $this->get(route('console.two-factor.show'))->assertOk()->assertSee('<svg', false);
        $secret = session('console_two_factor_setup');
        $this->post(route('console.two-factor.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post(route('console.two-factor.confirm'), ['code' => Totp::code($secret, intdiv(time(), 30))])->assertRedirect(route('console.two-factor.show'));

        $codes = session('two_factor_codes');
        $this->assertCount(8, $codes);
        $operator->refresh();
        $this->assertTrue($operator->hasTwoFactor());
        $this->assertStringNotContainsString($secret, (string) $operator->getRawOriginal('two_factor_secret'), 'Secret chiffré en base.');
        $this->assertStringNotContainsString($codes[0], (string) $operator->getRawOriginal('two_factor_recovery_codes'));
        $this->get(route('console.dashboard'))->assertOk();
    }

    public function test_sign_in_asks_for_the_code_and_recovery_codes_work_once(): void
    {
        $operator = $this->operator();
        $secret = Totp::secret();
        $codes = $operator->enableTwoFactor($secret, intdiv(time(), 30) - 5);

        $this->post(route('console.login'), ['email' => 'ops@test.local', 'password' => 'secret-password-1'])->assertRedirect(route('console.two-factor.challenge'));
        $this->assertGuest('operator');
        $this->get(route('console.dashboard'))->assertRedirect(route('console.login'));
        $this->post(route('console.two-factor.challenge'), ['code' => '123456'])->assertSessionHasErrors('code');
        $this->assertGuest('operator');
        $this->post(route('console.two-factor.challenge'), ['code' => Totp::code($secret, intdiv(time(), 30))])->assertRedirect(route('console.dashboard'));
        $this->assertAuthenticatedAs($operator, 'operator');

        // Même code une seconde fois : refusé (déjà utilisé).
        $this->post(route('console.logout'));
        $this->post(route('console.login'), ['email' => 'ops@test.local', 'password' => 'secret-password-1']);
        $this->post(route('console.two-factor.challenge'), ['code' => Totp::code($secret, intdiv(time(), 30))])->assertSessionHasErrors('code');

        // Code de secours : accepté une fois.
        $this->post(route('console.two-factor.challenge'), ['code' => strtoupper($codes[0])])->assertRedirect(route('console.dashboard'));
        $this->assertSame(7, $operator->fresh()->recoveryCodesLeft());
        $this->post(route('console.logout'));
        $this->post(route('console.login'), ['email' => 'ops@test.local', 'password' => 'secret-password-1']);
        $this->post(route('console.two-factor.challenge'), ['code' => $codes[0]])->assertSessionHasErrors('code');

        // Plus de cinq minutes après le mot de passe : il faut recommencer.
        $this->travel(6)->minutes();
        $this->post(route('console.two-factor.challenge'), ['code' => $codes[1]])->assertRedirect(route('console.login'));
        $this->assertGuest('operator');
    }

    public function test_another_operator_resets_a_lost_phone(): void
    {
        $lost = $this->operator('perdu@test.local');
        $lost->enableTwoFactor(Totp::secret(), 1);
        $me = $this->operator();
        $me->enableTwoFactor(Totp::secret(), 1);

        $this->actingAs($me, 'operator')->put(route('console.operators.two-factor', $me))->assertSessionHasErrors('operator');
        $this->put(route('console.operators.two-factor', $lost))->assertSessionHasNoErrors();
        $this->assertFalse($lost->fresh()->hasTwoFactor());
        $this->assertTrue($me->fresh()->hasTwoFactor());

        $this->artisan('geniuspress:operator', ['action' => 'reset-2fa', 'email' => 'ops@test.local'])->assertSuccessful();
        $this->assertFalse($me->fresh()->hasTwoFactor());
    }

    public function test_a_lost_phone_is_recovered_by_email_after_the_password(): void
    {
        Notification::fake();
        $operator = $this->operator();
        $operator->enableTwoFactor(Totp::secret(), 1);
        $other = $this->operator('autre@test.local');

        // Sans le bon mot de passe d'abord, aucun lien.
        $this->post(route('console.two-factor.lost'))->assertRedirect(route('console.login'));
        Notification::assertNothingSent();

        $this->post(route('console.login'), ['email' => 'ops@test.local', 'password' => 'secret-password-1']);
        $this->post(route('console.two-factor.lost'))->assertSessionHas('status');
        $url = null;
        Notification::assertSentTo($operator, TwoFactorRecoveryLink::class, function ($notification) use (&$url) {
            $url = $notification->url;

            return true;
        });

        // Le lien ouvre une page de confirmation (un aperçu ne change rien) ; modifié, il est refusé.
        $this->get($url)->assertOk();
        $this->assertTrue($operator->fresh()->hasTwoFactor());
        $this->get(str_replace('h=', 'h=0', $url))->assertForbidden();
        $this->post($url)->assertRedirect(route('console.login'));
        $this->assertFalse($operator->fresh()->hasTwoFactor());
        Notification::assertSentTo($other, TwoFactorReset::class);

        // Une seule fois : après une nouvelle configuration, l'ancien lien ne marche plus.
        $operator->fresh()->enableTwoFactor(Totp::secret(), 2);
        $this->post($url)->assertStatus(410);
        $this->assertTrue($operator->fresh()->hasTwoFactor());

        // Après 30 minutes, le lien a expiré.
        $this->travel(31)->minutes();
        $this->get($url)->assertForbidden();
    }
}
