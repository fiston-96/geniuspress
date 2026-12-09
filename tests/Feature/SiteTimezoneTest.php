<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Support\SiteTimezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Audit, lot 3 (3.7) : le site vit à l'heure de son fuseau, pas en UTC. */
class SiteTimezoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_site_timezone_is_chosen_and_applied(): void
    {
        $this->withoutVite();
        $admin = User::create(['name' => 'Admin', 'email' => 'a@test.local', 'password' => 'secret-password-1', 'role' => 'admin']);
        $settings = ['site_name' => 'Site', 'primary_color' => '#2563eb', 'secondary_color' => '#0f172a', 'accent_color' => '#f59e0b', 'font_family' => 'Inter', 'locales' => ['fr'], 'default_locale' => 'fr'];

        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertOk()->assertSee('name="timezone"', false)->assertSee('Africa/Kinshasa');
        $this->assertSame('UTC', SiteTimezone::current(), 'UTC tant que rien n’est choisi.');

        $this->put(route('admin.settings.update'), $settings + ['timezone' => 'Mars/Olympus'])->assertSessionHasErrors('timezone');
        $this->put(route('admin.settings.update'), $settings + ['timezone' => 'Africa/Lubumbashi'])->assertSessionHasNoErrors();
        $this->assertSame('Africa/Lubumbashi', Setting::read('timezone'));

        $utc = now()->utc();
        SiteTimezone::apply();
        $this->assertSame('Africa/Lubumbashi', config('app.timezone'));
        $this->assertSame('Africa/Lubumbashi', now()->tzName);
        $this->assertSame($utc->copy()->addHours(2)->format('H'), now()->format('H'), 'Lubumbashi = UTC+2.');
        $this->assertSame('UTC+02:00', SiteTimezone::offset('Africa/Lubumbashi'));
    }

    public function test_a_timezone_is_suggested_from_the_country(): void
    {
        $this->assertSame('Africa/Kinshasa', SiteTimezone::forCountry('cd'));
        $this->assertSame('Africa/Abidjan', SiteTimezone::forCountry('CI'));
        $this->assertSame('Africa/Bujumbura', SiteTimezone::forCountry('BI'));
        $this->assertNull(SiteTimezone::forCountry('ZZ'));
        $this->assertNull(SiteTimezone::forCountry(null));
        $this->assertNull(SiteTimezone::forCountry('../'));
    }
}
