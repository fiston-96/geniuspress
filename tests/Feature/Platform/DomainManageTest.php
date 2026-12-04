<?php

namespace Tests\Feature\Platform;

use App\Platform\Domains\SandboxRegistrar;
use App\Platform\Models\Domain;

/** Gestion d'un domaine par son propriétaire dans l'espace client (registraire bac à sable). */
class DomainManageTest extends PlatformTestCase
{
    private function domain(array $attrs = []): Domain
    {
        $customer = $this->customer();

        return Domain::create($attrs + ['customer_id' => $customer->id, 'name' => 'monasso.org', 'status' => 'active', 'registrar' => 'sandbox', 'expires_at' => now()->addYear()]);
    }

    private function records(Domain $domain): array
    {
        return app(SandboxRegistrar::class)->records($domain->name);
    }

    public function test_owner_manages_the_dns_zone(): void
    {
        $domain = $this->domain();
        $this->actingAs($domain->customer, 'customer');

        $this->get(route('platform.customer.domains'))->assertOk()->assertSee(route('platform.customer.domains.manage', $domain));
        $this->get(route('platform.customer.domains.manage', $domain))->assertOk()
            ->assertSee('Zone DNS')->assertSee('192.0.2.10')->assertSee('ns1.geniuspress.test');

        $this->post(route('platform.customer.domains.records.store', $domain), ['type' => 'MX', 'name' => '@', 'value' => '10 mail.exemple.com', 'ttl' => 3600])
            ->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->post(route('platform.customer.domains.records.store', $domain), ['type' => 'TXT', 'name' => '@', 'value' => 'v=spf1 include:exemple.com ~all', 'ttl' => 3600])
            ->assertSessionHasNoErrors();
        $mx = collect($this->records($domain))->firstWhere('type', 'MX');
        $this->assertSame(['@', '10 mail.exemple.com', 3600], [$mx['name'], $mx['value'], $mx['ttl']]);

        $this->put(route('platform.customer.domains.records.update', [$domain, $mx['id']]), ['type' => 'MX', 'name' => '@', 'value' => '20 mx2.exemple.com', 'ttl' => 7200])
            ->assertSessionHasNoErrors();
        $this->assertSame('20 mx2.exemple.com', collect($this->records($domain))->firstWhere('id', $mx['id'])['value']);

        $this->delete(route('platform.customer.domains.records.destroy', [$domain, $mx['id']]))->assertSessionHasNoErrors();
        $this->assertNull(collect($this->records($domain))->firstWhere('type', 'MX'));
        $this->delete(route('platform.customer.domains.records.destroy', [$domain, '999']))->assertNotFound();
    }

    public function test_records_are_validated_by_type(): void
    {
        $domain = $this->domain();
        $this->actingAs($domain->customer, 'customer');
        $store = fn (array $data) => $this->post(route('platform.customer.domains.records.store', $domain), $data + ['name' => '@', 'ttl' => 3600]);

        $store(['type' => 'A', 'value' => '999.1.1.1'])->assertSessionHasErrors('value');
        $store(['type' => 'AAAA', 'value' => '192.0.2.1'])->assertSessionHasErrors('value');
        $store(['type' => 'CNAME', 'value' => 'site.exemple.com'])->assertSessionHasErrors('name');
        $store(['type' => 'MX', 'value' => 'pas un serveur'])->assertSessionHasErrors('value');
        $store(['type' => 'SRV', 'value' => '10 5 sip.exemple.com'])->assertSessionHasErrors('value');
        $store(['type' => 'CAA', 'value' => '0 issue letsencrypt.org'])->assertSessionHasNoErrors();
        $store(['type' => 'NS', 'value' => 'ns1.exemple.com'])->assertSessionHasErrors('type');
        $store(['type' => 'A', 'value' => '192.0.2.5', 'ttl' => 60])->assertSessionHasErrors('ttl');
        $this->post(route('platform.customer.domains.records.store', $domain), ['type' => 'A', 'name' => 'mauvais nom', 'value' => '192.0.2.5', 'ttl' => 3600])
            ->assertSessionHasErrors('name');
        $this->post(route('platform.customer.domains.records.store', $domain), ['type' => 'CNAME', 'name' => 'Blog', 'value' => 'site.exemple.com', 'ttl' => 3600])
            ->assertSessionHasNoErrors();
        $this->assertSame('blog', collect($this->records($domain))->firstWhere('type', 'CNAME')['name']);
    }

    public function test_nameservers_redirect_and_transfer_lock(): void
    {
        $domain = $this->domain();
        $this->actingAs($domain->customer, 'customer');
        $route = route('platform.customer.domains.nameservers', $domain);

        $this->put($route, ['ns' => ['ns1.ailleurs.net', '', '']])->assertSessionHasErrors('ns');
        $this->put($route, ['ns' => ['ns1.ailleurs.net', 'NS1.ailleurs.net.']])->assertSessionHasErrors('ns');
        $this->put($route, ['ns' => ['ns1.ailleurs.net', 'pas valide']])->assertSessionHasErrors('ns.1');
        $this->put($route, ['ns' => ['ns1.ailleurs.net', 'NS2.Ailleurs.net.', '']])->assertSessionHasNoErrors();
        $this->assertSame(['ns1.ailleurs.net', 'ns2.ailleurs.net'], app(SandboxRegistrar::class)->details($domain->name)['nameservers']);
        $this->put($route, ['defaults' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(['ns1.geniuspress.test', 'ns2.geniuspress.test'], app(SandboxRegistrar::class)->details($domain->name)['nameservers']);

        $redirect = route('platform.customer.domains.redirect', $domain);
        $this->put($redirect, ['type' => 301, 'url' => 'https://www.monasso.org/accueil'])->assertSessionHasErrors('url');
        $this->put($redirect, ['type' => 307, 'url' => 'https://autre.org'])->assertSessionHasErrors('type');
        $this->put($redirect, ['type' => 301, 'url' => 'javascript:alert(1)'])->assertSessionHasErrors('url');
        $this->put($redirect, ['type' => 301, 'url' => 'https://autre.org/page'])->assertSessionHasNoErrors();
        $this->assertSame([301, 'https://autre.org/page'], [$domain->fresh()->redirect_type, $domain->fresh()->redirect_url]);
        $this->get(route('platform.customer.domains.manage', $domain))->assertSee('https://autre.org/page');
        $this->delete($redirect)->assertSessionHasNoErrors();
        $this->assertNull($domain->fresh()->redirect_url);

        $this->assertTrue(app(SandboxRegistrar::class)->details($domain->name)['transfer_lock']);
        $this->put(route('platform.customer.domains.lock', $domain), ['locked' => '0'])->assertSessionHasNoErrors();
        $this->assertFalse(app(SandboxRegistrar::class)->details($domain->name)['transfer_lock']);
    }

    public function test_only_the_owner_of_an_active_domain_can_manage_it(): void
    {
        $domain = $this->domain();
        $this->actingAs($this->customer(), 'customer');
        $this->get(route('platform.customer.domains.manage', $domain))->assertNotFound();
        $this->post(route('platform.customer.domains.records.store', $domain), ['type' => 'A', 'name' => '@', 'value' => '192.0.2.5', 'ttl' => 3600])->assertNotFound();

        $expired = $this->domain(['name' => 'ancien.org', 'status' => 'expired']);
        $this->actingAs($expired->customer, 'customer');
        $this->get(route('platform.customer.domains.manage', $expired))->assertOk()->assertSee('La gestion de ce domaine n’est pas disponible pour le moment.');
        $this->post(route('platform.customer.domains.records.store', $expired), ['type' => 'A', 'name' => '@', 'value' => '192.0.2.5', 'ttl' => 3600])
            ->assertSessionHasErrors('domain');
    }
}
