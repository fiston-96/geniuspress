<?php

namespace Tests\Feature\Platform;

use App\Models\Setting;
use App\Platform\EmailVerification;
use App\Platform\Invoices\Invoices;
use App\Platform\Models\Customer;
use App\Platform\Models\Invoice;
use App\Platform\Models\Operator;
use App\Platform\Models\Order;
use App\Platform\Models\Payment;
use App\Platform\Notifications\ConfirmEmail;
use App\Platform\Notifications\CustomerWelcome;
use App\Platform\Notifications\OrderPaid;
use App\Platform\OrderFulfiller;
use App\Platform\PlatformAccounts;
use App\Platform\PlatformHostingAccounts;
use App\Support\Pdf;
use Illuminate\Support\Facades\Notification;

/** Factures et reçus des commandes payées, confirmation de l'adresse e-mail des clients. */
class InvoicesTest extends PlatformTestCase
{
    private const ISSUER = [
        'invoice_name' => 'GeniusPress SARL', 'invoice_address' => "12 rue des Essais\n75000 Ville", 'invoice_registration' => 'RC 123 · NIF 456',
        'invoice_tax_name' => 'TVA', 'invoice_tax_rate' => '20',
    ];

    private function operator(): Operator
    {
        return Operator::create(['name' => 'Exploitant', 'email' => 'ops@test.local', 'password' => 'secret-password-1']);
    }

    private function paid(Customer $customer, int $total = 1200): Order
    {
        $order = Order::create(['number' => 'GP-TEST-'.uniqid(), 'customer_id' => $customer->id, 'status' => 'pending', 'total' => $total, 'currency' => 'USD']);
        $order->items()->create(['kind' => 'template', 'reference' => 'modele-'.$order->id, 'description' => 'Modèle « Café »', 'quantity' => 1, 'amount' => $total]);
        $payment = Payment::create(['order_id' => $order->id, 'gateway' => 'sandbox', 'method' => 'card', 'reference' => 'REF-'.$order->id, 'status' => 'succeeded', 'amount' => $total, 'currency' => 'USD']);
        app(OrderFulfiller::class)->paid($payment);

        return $order->refresh();
    }

    /** Texte d'un PDF produit par App\Support\Pdf. */
    private function textOf(string $pdf): string
    {
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        preg_match_all('/stream\n(.*?)\nendstream/s', $pdf, $streams);
        $text = '';
        foreach ($streams[1] as $stream) {
            preg_match_all('/\((.*?)(?<!\\\\)\) Tj/s', gzuncompress($stream), $m);
            $text .= implode("\n", $m[1])."\n";
        }

        return str_replace("\u{00A0}", ' ', mb_convert_encoding(stripslashes($text), 'UTF-8', 'Windows-1252'));
    }

    public function test_receipt_until_the_seller_is_identified_then_numbered_invoices(): void
    {
        Notification::fake();
        $customer = $this->customer(['company' => 'Atelier Amani', 'city' => 'Lyon', 'country' => 'FR']);
        $first = $this->paid($customer);
        $this->assertSame(0, Invoice::query()->count());
        $text = $this->textOf($this->actingAs($customer, 'customer')->get(route('platform.customer.orders.invoice', $first))->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent());
        $this->assertStringContainsString('Reçu de paiement', $text);
        $this->assertStringContainsString('Modèle « Café »', $text);

        $this->actingAs($this->operator(), 'operator')->put(route('console.invoices.settings'), ['invoice_name' => 'X'] + self::ISSUER)->assertSessionHasNoErrors();
        $this->put(route('console.invoices.settings'), ['invoice_registration' => ''] + self::ISSUER)->assertSessionHasErrorsIn('invoice', 'invoice_registration');
        $this->put(route('console.invoices.settings'), self::ISSUER)->assertSessionHasNoErrors();

        // Émise au paiement, puis l'ancienne commande à sa première consultation : numéros continus.
        $second = $this->paid($customer);
        $year = now()->year;
        $this->assertSame("F-{$year}-00001", Invoice::query()->sole()->number);
        $text = $this->textOf($this->get(route('console.orders.invoice', $first))->assertOk()->getContent());
        $this->assertStringContainsString("Facture F-{$year}-00002", $text);
        foreach (['GeniusPress SARL', 'RC 123 · NIF 456', 'Atelier Amani', 'Lyon', 'France', 'Total hors taxe', '10,00 USD', 'TVA 20 %', '2,00 USD', '12,00 USD', 'REF-'.$first->id] as $expected) {
            $this->assertStringContainsString($expected, $text);
        }
        $this->assertSame($year.'-2', Invoices::issue($first)->year.'-'.Invoices::issue($first)->sequence);

        // Figée : ni le client ni le vendeur ne la changent après coup.
        $customer->update(['company' => 'Autre nom']);
        Setting::write(['platform_invoice' => ['name' => 'Autre société'] + (array) Setting::read('platform_invoice')]);
        $again = $this->textOf(Invoices::document($second->refresh())['pdf']);
        $this->assertStringContainsString('Atelier Amani', $again);
        $this->assertStringNotContainsString('Autre', $again);
        $this->expectException(\LogicException::class);
        Invoice::query()->first()->update(['total' => 1]);
    }

    public function test_invoice_is_private_and_attached_to_the_payment_email(): void
    {
        Notification::fake();
        $customer = $this->customer(['locale' => 'en']);
        $order = $this->paid($customer);
        $mail = (new OrderPaid($order))->toMail($customer);
        $this->assertCount(1, $mail->rawAttachments);
        $this->assertStringContainsString('Payment receipt', $this->textOf($mail->rawAttachments[0]['data']));

        $this->actingAs($this->customer(), 'customer')->get(route('platform.customer.orders.invoice', $order))->assertStatus(404);
        $pending = Order::create(['number' => 'GP-ATTENTE', 'customer_id' => $customer->id, 'status' => 'pending', 'total' => 100, 'currency' => 'USD']);
        $this->actingAs($customer, 'customer')->get(route('platform.customer.orders.invoice', $pending))->assertNotFound();
        $this->get(route('platform.customer.orders'))->assertOk()->assertSee(route('platform.customer.orders.invoice', $order));
        $this->put(route('platform.customer.billing'), ['name' => 'Amani K.', 'company' => 'Atelier', 'address' => '1 rue A', 'city' => 'Lyon'])->assertSessionHasNoErrors();
        $this->assertSame('Atelier', $customer->refresh()->company);
    }

    public function test_pdf_wraps_long_lines_and_spells_other_alphabets(): void
    {
        $lines = Pdf::wrap(str_repeat('Hébergement ', 30).str_repeat('x', 200), 200, 10);
        $this->assertGreaterThan(8, count($lines));
        $pdf = new Pdf('Essai');
        $pdf->text(50, 50, 'Жанна (Zoé) \\ 100 €');
        $this->assertStringContainsString('(Zoé)', $text = $this->textOf($pdf->output()));
        $this->assertStringContainsString('100 €', $text);
        $this->assertMatchesRegularExpression('/^[ZŽ?]/u', $text);
    }

    public function test_customer_confirms_the_address_from_the_welcome_email(): void
    {
        Notification::fake();
        $customer = app(PlatformAccounts::class)->register('Amani', 'amani@test.local', 'mot-de-passe-2026');
        $this->assertNull($customer->email_verified_at);
        $url = (new CustomerWelcome)->toMail($customer)->actionUrl;
        $this->assertStringContainsString('/compte/confirmer/', $url);
        $this->actingAs($customer, 'customer')->get(route('platform.customer.dashboard'))->assertSee('Renvoyer le lien');
        $this->post(route('platform.email.send'))->assertSessionHas('status');
        Notification::assertSentTo($customer, ConfirmEmail::class);

        // Lien modifié, périmé ou d'une ancienne adresse : refusé.
        $this->get($url.'0')->assertSessionHasErrors('email');
        $this->travel(EmailVerification::DAYS + 1)->days();
        $this->get($url)->assertSessionHasErrors('email');
        $this->travelBack();
        $this->assertNull($customer->refresh()->email_verified_at);
        $this->get($url)->assertSessionHas('status');
        $this->assertNotNull($customer->refresh()->email_verified_at);
        $this->get(route('platform.customer.dashboard'))->assertDontSee('Renvoyer le lien');
        $this->assertStringNotContainsString('/compte/confirmer/', (new CustomerWelcome)->toMail($customer)->actionUrl);
    }

    /** Deux clients l'un après l'autre dans le même navigateur, puis mot de passe changé ailleurs. */
    public function test_changed_password_closes_the_other_sessions(): void
    {
        $first = $this->customer(['email' => 'premier@test.local']);
        $this->customer(['email' => 'second@test.local', 'password' => 'secret-password-2']);
        $this->post('/compte/connexion', ['email' => 'premier@test.local', 'password' => 'secret-password-1'])->assertRedirect(route('platform.customer.dashboard'));
        $this->get('/compte')->assertOk();
        $this->post('/compte/deconnexion');
        $this->post('/compte/connexion', ['email' => 'second@test.local', 'password' => 'secret-password-2'])->assertRedirect(route('platform.customer.dashboard'));
        $this->get('/compte')->assertOk();
        $this->post('/compte/deconnexion');
        $this->post('/compte/connexion', ['email' => 'premier@test.local', 'password' => 'secret-password-1']);
        $this->get('/compte')->assertOk();
        $first->update(['password' => 'secret-password-3']);
        $this->app['auth']->forgetGuards();
        $this->get('/compte')->assertRedirect();
        $this->assertGuest('customer');
    }

    public function test_free_site_can_require_a_confirmed_address(): void
    {
        config(['hosting.unlimited' => true]);
        $customer = $this->customer();
        $accounts = app(PlatformHostingAccounts::class);
        $this->assertNull($accounts->trialRefusal($customer));
        $this->actingAs($this->operator(), 'operator')->put(route('console.operators.settings'), [
            'hosting_max_sites' => 10, 'hosting_sites_per_account' => 1, 'hosting_trial_grace_days' => 7, 'low_credit' => '1', 'require_verified' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertNotNull($accounts->trialRefusal($customer));
        EmailVerification::confirm($customer);
        $this->assertNull($accounts->trialRefusal($customer));
        $this->get(route('console.operators.index'))->assertOk()->assertSee('Reçus seulement');
    }
}
