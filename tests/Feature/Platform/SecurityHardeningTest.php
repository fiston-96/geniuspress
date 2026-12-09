<?php

namespace Tests\Feature\Platform;

use App\Models\Media;
use App\Models\User;
use App\Platform\Models\Customer;
use App\Support\SvgSanitizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/** Lot 2 de l'audit : images SVG, sessions, limites de connexion, demandes IA simultanées. */
class SecurityHardeningTest extends PlatformTestCase
{
    public function test_svg_images_are_rewritten_without_anything_executable(): void
    {
        $evil = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" onload="alert(1)">'
            .'<script>alert(2)</script><foreignObject><iframe src="https://exemple.test"></iframe></foreignObject>'
            .'<a xlink:href="java&#x09;script:alert(3)"><rect width="1" height="1"/></a>'
            .'<set attributeName="href" to="javascript:alert(4)"/>'
            .'<use href="data:image/svg+xml;base64,PHN2Zz48L3N2Zz4="/><use href="#forme"/>'
            .'<circle id="forme" cx="5" cy="5" r="4" fill="red" style="fill:url(javascript:alert(5))"/>'
            .'<style>@import url(https://exemple.test/x.css);</style><path d="M0 0L10 10"/></svg>';
        $clean = (string) SvgSanitizer::clean($evil);

        foreach (['onload', 'script', 'foreignObject', 'iframe', 'javascript', '<set', 'data:image/svg', '@import'] as $bad) {
            $this->assertStringNotContainsStringIgnoringCase($bad, $clean, $bad);
        }
        $this->assertStringContainsString('<circle id="forme"', $clean);
        $this->assertStringContainsString('<path d="M0 0L10 10"/>', $clean);
        $this->assertStringContainsString('href="#forme"', $clean);
        $this->assertNull(SvgSanitizer::clean('<?xml version="1.0"?><!DOCTYPE svg [<!ENTITY x SYSTEM "file:///etc/passwd">]><svg>&x;</svg>'));
        $this->assertNull(SvgSanitizer::clean('<html><body>pas une image</body></html>'));

        // Médiathèque : même un auteur peut envoyer un SVG, enregistré nettoyé.
        Storage::fake('public');
        $author = User::create(['name' => 'Auteur', 'email' => 'auteur@test.local', 'password' => 'secret-password-1', 'role' => 'author']);
        $this->actingAs($author)->postJson(route('admin.media.store'), ['file' => UploadedFile::fake()->createWithContent('logo.svg', $evil)])->assertCreated();
        $stored = Storage::disk('public')->get(Media::sole()->path);
        $this->assertStringNotContainsString('script', $stored);
        $this->assertSame(strlen($stored), (int) Media::sole()->size);
    }

    public function test_a_new_password_or_a_suspension_closes_the_other_sessions(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.local', 'password' => 'secret-password-1', 'role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        // Mot de passe changé ailleurs (autre navigateur) : cette session-ci se ferme.
        $admin->forceFill(['password' => 'autre-mot-de-passe-2'])->save();
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $customer = $this->customer();
        $this->actingAs($customer, 'customer')->get(route('platform.customer.dashboard'))->assertOk();
        $customer->forceFill(['status' => Customer::SUSPENDED])->save();
        $this->get(route('platform.customer.dashboard'))->assertRedirect(route('platform.login'));
        $this->assertGuest('customer');
    }

    public function test_sign_in_attempts_are_limited_per_address_and_per_machine(): void
    {
        // Une même adresse, essayée depuis des machines différentes.
        foreach (range(1, 20) as $i) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.$i])->post(route('login'), ['email' => 'cible@test.local', 'password' => 'essai'.$i])->assertStatus(302);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])->post(route('login'), ['email' => 'cible@test.local', 'password' => 'encore'])->assertStatus(429);

        // Une même machine, une adresse différente à chaque inscription.
        foreach (range(1, 10) as $i) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.2.1'])->post(route('platform.register'), ['email' => 'robot'.$i.'@test.local']);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.2.1'])->post(route('platform.register'), ['email' => 'robot99@test.local'])->assertStatus(429);
    }

    public function test_simultaneous_ai_calls_cannot_spend_more_than_the_balance(): void
    {
        [$customer, $key] = $this->licensed(balance: 1_000_000);
        $this->rate();
        // Des demandes en cours ont déjà réservé tout le solde : une demande de plus attend.
        Cache::put('relay-reserved-'.$customer->id, ['autre' => [1_000_000, time() + 600]], 900);
        $this->fakeLlm([['text' => 'Bonjour']]);
        $payload = ['model' => 'fake-model', 'system' => 'Tu es utile.', 'content' => [['type' => 'text', 'text' => 'Bonjour']], 'schema' => ['type' => 'object']];
        $this->withToken($key)->postJson('/api/platform/v1/ai/messages', $payload)->assertStatus(402)->assertJson(['error' => 'credits_exhausted']);

        // Réservation terminée (ou oubliée depuis 10 minutes) : la demande passe, et sa propre réservation est rendue.
        Cache::put('relay-reserved-'.$customer->id, ['autre' => [1_000_000, time() - 1]], 900);
        $this->withToken($key)->postJson('/api/platform/v1/ai/messages', $payload)->assertOk();
        $this->assertNull(Cache::get('relay-reserved-'.$customer->id));
    }
}
