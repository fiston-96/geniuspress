<?php

namespace Tests\Feature\Platform;

use App\Models\Setting;
use App\Platform\Deploy\PublicAddress;
use App\Platform\Merchants\Contract;
use App\Platform\Merchants\MerchantLedger;
use App\Platform\Merchants\Merchants;
use App\Platform\Models\Customer;
use App\Platform\Models\Merchant;
use App\Platform\Models\MerchantContract;
use App\Platform\Models\MerchantDocument;
use App\Platform\Models\MerchantEntry;
use App\Platform\Models\MerchantPayment;
use App\Platform\Models\MerchantTransfer;
use App\Platform\Models\Operator;
use App\Platform\Notifications\MerchantReviewed;
use App\Platform\Notifications\MerchantToReview;
use App\Platform\Notifications\MerchantTransferProcessed;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Fakes\FakesCinetPay;

/** Marchands : demande (informations, pièces, contrat), examen, ventes sur le compte GeniusPress, solde, envois. */
class MerchantsTest extends PlatformTestCase
{
    use FakesCinetPay;

    private Operator $operator;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('local');
        PublicAddress::$fake = '203.0.114.10';
        $this->cinetpay();
        $this->operator = Operator::create(['name' => 'Exploitant', 'email' => 'ops@test.local', 'password' => 'secret-password-1']);
        Setting::write(['platform_merchant_open' => true, 'platform_merchant_rate' => 550, 'platform_merchant_hold_days' => 7, 'platform_merchant_company' => 'GeniusPress SARL', 'platform_merchant_law' => 'droit de test']);
    }

    protected function tearDown(): void
    {
        PublicAddress::$fake = null;
        parent::tearDown();
    }

    private function form(array $data = []): array
    {
        return $data + [
            'kind' => 'individual', 'legal_name' => 'Awa Koné', 'representative' => 'Awa Koné', 'address' => '12 rue des Jardins', 'city' => 'Abidjan', 'country' => 'CI', 'phone' => '+225 07 00 00 00 00',
            'activity' => 'fashion', 'activity_description' => 'Robes et accessoires en wax, vendus aux particuliers.', 'monthly_volume' => 'low', 'collect_country' => 'CI',
            'payout_method' => 'mobile_money', 'payout_operator' => 'OM_CI', 'payout_phone' => '+225 07 07 07 07 00', 'payout_holder' => 'Awa Koné',
        ];
    }

    private function pdf(string $name = 'Ma pièce.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");
    }

    /** @return array{0: Customer, 1: string, 2: Merchant} marchand accepté et clé de licence de sa boutique */
    private function merchant(): array
    {
        [$customer, $key] = $this->licensed();
        $merchant = app(Merchants::class)->start($customer);
        $merchant->forceFill([
            'status' => Merchant::APPROVED, 'legal_name' => 'Awa Koné', 'collect_country' => 'CI', 'rate_bps' => 550, 'hold_days' => 7, 'contract_hash' => Contract::hash(),
            'payout' => ['method' => 'mobile_money', 'operator' => 'OM_CI', 'phone' => '+2250707070700', 'holder' => 'Awa Koné'],
        ])->save();

        return [$customer->fresh(), $key, $merchant];
    }

    private function open(string $key, array $data = [])
    {
        return $this->withToken($key)->postJson('/api/platform/v1/shop-payments', $data + [
            'order_key' => hash('sha256', 'commande-1'), 'order_number' => 'C-0001', 'amount' => 10000, 'currency' => 'XOF', 'description' => 'Commande C-0001',
            'name' => 'Fatou Diallo', 'email' => 'fatou@example.com', 'locale' => 'fr', 'return_url' => 'https://boutique.example/commande/abc?paiement=retour', 'notify_url' => 'https://boutique.example/notification',
        ]);
    }

    /** Vente de 10 000 XOF payée : commission 550, net 9 450. */
    private function sale(string $key, string $order = 'commande-1'): MerchantPayment
    {
        $reference = $this->open($key, ['order_key' => hash('sha256', $order)])->assertOk()->json('reference');
        $this->cinetpayStates[$reference] = 'SUCCESS';
        $this->cinetpayNotifies($reference)->assertOk()->assertJson(['status' => 'succeeded']);

        return MerchantPayment::query()->where('reference', $reference)->sole();
    }

    private function total(Merchant $merchant): array
    {
        return app(MerchantLedger::class)->balance($merchant, 'XOF');
    }

    // ─── Demande et examen ───────────────────────────────────────────────

    public function test_a_shop_owner_sends_a_request_with_documents_and_the_contract(): void
    {
        $customer = $this->customer(['name' => 'Awa Koné']);
        $page = route('platform.customer.merchant');
        $this->actingAs($customer, 'customer')->get($page)->assertOk()->assertSee('Commencer ma demande')->assertSee('5,5 %');
        $this->post(route('platform.customer.merchant.start'))->assertRedirect($page);
        $merchant = $customer->fresh()->merchant;
        $this->actingAs($customer->fresh(), 'customer');

        // Rien ne part sans les informations, les pièces et le contrat.
        $submit = fn (array $data = []) => $this->post(route('platform.customer.merchant.submit'), $data);
        $submit()->assertSessionHasErrors();
        $this->put(route('platform.customer.merchant.update'), $this->form(['payout_operator' => 'OM_SN']))->assertSessionHasErrors('payout_operator');
        $this->put(route('platform.customer.merchant.update'), $this->form(['kind' => 'company']))->assertSessionHasErrors('registration_number');
        $this->put(route('platform.customer.merchant.update'), $this->form())->assertSessionHasNoErrors();
        $this->assertStringNotContainsString('0707070700', (string) $merchant->fresh()->getRawOriginal('payout'));

        $upload = fn (string $type, $file) => $this->post(route('platform.customer.merchant.documents.store'), ['type' => $type, 'file' => $file]);
        // Contenu réel lu, pas l'extension.
        file_put_contents($fake = $this->sandbox.'/faux.pdf', '<html><script>alert(1)</script></html>');
        $upload('identity', new UploadedFile($fake, 'piece.pdf', 'application/pdf', null, true))->assertSessionHasErrors('file');
        $upload('identity', $this->pdf())->assertSessionHasNoErrors();
        $submit()->assertSessionHasErrors();
        $upload('address', $this->pdf())->assertSessionHasNoErrors();
        $document = MerchantDocument::query()->first();
        $this->assertStringNotContainsString('%PDF', Storage::disk('local')->get($document->path)); // chiffré sur le disque
        $this->assertStringStartsWith('%PDF', $this->get(route('platform.customer.merchant.documents.show', $document))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')->getContent());

        $this->get($page)->assertSee('GeniusPress SARL')->assertSee('droit de test')->assertDontSee('{{');
        $submit(['contract_name' => 'Awa Koné', 'contract_hash' => Contract::hash()])->assertSessionHasErrors('accept');
        $submit(['contract_name' => 'Awa Koné', 'contract_hash' => str_repeat('0', 64), 'accept' => '1'])->assertSessionHasErrors();
        $this->assertSame(Merchant::DRAFT, $merchant->fresh()->status);
        $submit(['contract_name' => 'Awa Koné', 'contract_hash' => Contract::hash(), 'accept' => '1'])->assertSessionHasNoErrors();

        $this->assertSame(Merchant::SUBMITTED, $merchant->fresh()->status);
        $signed = MerchantContract::sole();
        $this->assertSame(['Awa Koné', 550, 7], [$signed->name, $signed->rate_bps, $signed->hold_days]);
        $this->assertStringContainsString('GeniusPress SARL', $signed->text);
        Notification::assertSentTo($this->operator, MerchantToReview::class);

        // En examen : plus rien ne se modifie.
        $this->get($page)->assertSee('en examen');
        $upload('other', $this->pdf())->assertSessionHasErrors();
        $this->delete(route('platform.customer.merchant.documents.destroy', $document))->assertSessionHasErrors();
        $this->assertSame(2, MerchantDocument::query()->count());
    }

    public function test_the_operator_examines_the_request_and_document_views_are_logged(): void
    {
        $customer = $this->customer();
        $merchants = app(Merchants::class);
        $merchant = $merchants->start($customer);
        $merchants->update($merchant, ['legal_name' => 'Boutique Awa', 'kind' => 'individual', 'collect_country' => 'CI']);
        $document = $merchants->addDocument($merchant, 'identity', $this->pdf());
        $merchant->forceFill(['status' => Merchant::SUBMITTED, 'submitted_at' => now()])->save();

        $other = $this->customer();
        app(Merchants::class)->start($other);
        $this->actingAs($other, 'customer')->get(route('platform.customer.merchant.documents.show', $document))->assertNotFound();
        $this->get(route('console.merchants.document', $document))->assertRedirect(); // un client n'entre pas dans la console

        $this->actingAs($this->operator, 'operator')->get(route('console.merchants.index'))->assertOk()->assertSee('Boutique Awa');
        $this->get(route('console.merchants.show', $merchant))->assertOk()->assertSee('Accepter');
        $this->get(route('console.merchants.document', $document))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertTrue($merchant->events()->where('kind', 'document_viewed')->where('operator_id', $this->operator->id)->exists());

        $decide = fn (string $decision, ?string $note = null) => $this->post(route('console.merchants.decide', $merchant), ['decision' => $decision, 'note' => $note]);
        $decide('changes')->assertSessionHasErrors('note');
        $decide('changes', 'La photo est floue.')->assertSessionHasNoErrors();
        $this->assertTrue($merchant->fresh()->isEditable());
        $decide('approve')->assertSessionHasErrors(); // pas en examen
        $merchant->refresh()->forceFill(['status' => Merchant::SUBMITTED])->save();
        $decide('approve')->assertSessionHasNoErrors();
        $this->assertTrue($merchant->fresh()->isApproved());
        $decide('suspend', 'Litiges nombreux.')->assertSessionHasNoErrors();
        $this->assertSame(Merchant::SUSPENDED, $merchant->fresh()->status);
        $decide('resume')->assertSessionHasNoErrors();
        Notification::assertSentToTimes($customer, MerchantReviewed::class, 4);
    }

    public function test_documents_of_old_refused_requests_are_deleted(): void
    {
        $merchants = app(Merchants::class);
        $merchant = $merchants->start($this->customer());
        $document = $merchants->addDocument($merchant, 'identity', $this->pdf());
        $merchant->forceFill(['status' => Merchant::REFUSED, 'reviewed_at' => now()->subDays(89)])->save();
        $this->artisan('geniuspress:merchants')->assertSuccessful();
        Storage::disk('local')->assertExists($document->path);
        $this->travel(2)->days();
        $this->artisan('geniuspress:merchants')->assertSuccessful();
        Storage::disk('local')->assertMissing($document->path);
        $this->assertSame(0, MerchantDocument::query()->count());
    }

    public function test_requests_open_only_with_conditions_and_a_confirmation(): void
    {
        Setting::write(['platform_merchant_open' => false, 'platform_merchant_rate' => null]);
        $this->actingAs($this->customer(), 'customer')->get(route('platform.customer.merchant'))->assertOk()->assertDontSee('Commencer ma demande');
        $this->post(route('platform.customer.merchant.start'))->assertNotFound();

        $this->actingAs($this->operator, 'operator');
        $save = fn (array $data) => $this->put(route('console.merchants.settings'), $data + ['open' => '1', 'rate' => '4,25', 'hold' => '5', 'company' => 'GP', 'law' => 'droit']);
        $save([])->assertSessionHasErrors('confirmed');
        $save(['confirmed' => '1', 'rate' => ''])->assertSessionHasErrors('rate');
        $save(['confirmed' => '1', 'rate' => '60'])->assertSessionHasErrors('rate');
        $this->assertFalse(Merchants::isOpen());
        $save(['confirmed' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue(Merchants::isOpen());
        $this->assertSame(425, Merchants::rate());
        $this->assertArrayNotHasKey('platform_merchant_rate', Setting::publicValues());
    }

    public function test_a_new_contract_version_keeps_the_accepted_terms_until_accepted(): void
    {
        [$customer, $key, $merchant] = $this->merchant();
        $this->actingAs($this->operator, 'operator')->put(route('console.merchants.contract'), ['fr' => "# Nouveau\n\n<script>alert(1)</script> Commission {{commission}}", 'en' => Contract::draft('en')])->assertSessionHasNoErrors();
        $this->assertSame(['fr'], array_keys(Setting::read('platform_merchant_contract')));
        Setting::write(['platform_merchant_rate' => 900]);
        $this->assertSame(550, $this->sale($key)->fee);

        $this->actingAs($customer, 'customer')->get(route('platform.customer.merchant'))->assertOk()->assertSee('nouvelle version du contrat')->assertDontSee('<script>alert(1)', false);
        $this->post(route('platform.customer.merchant.submit'), ['contract_name' => 'Awa Koné', 'contract_hash' => Contract::hash(), 'accept' => '1'])->assertSessionHasNoErrors();
        $this->assertSame([900, Merchant::APPROVED], [$merchant->fresh()->rate_bps, $merchant->fresh()->status]);
        $this->assertSame(900, $this->sale($key, 'commande-2')->fee);
        $this->get(route('console.merchants.signed', MerchantContract::sole()))->assertOk()->assertSee('Nouveau');
    }

    // ─── Ventes ──────────────────────────────────────────────────────────

    public function test_only_an_approved_merchant_opens_a_payment(): void
    {
        [, $stranger] = $this->licensed();
        $this->withToken($stranger)->getJson('/api/platform/v1/merchant')->assertOk()->assertJson(['status' => 'none', 'ready' => false, 'open' => true]);
        $this->open($stranger)->assertStatus(422);
        $this->open('gp_fausse_cle')->assertUnauthorized();

        [, $key, $merchant] = $this->merchant();
        $this->withToken($key)->getJson('/api/platform/v1/merchant')->assertJson(['status' => 'approved', 'ready' => true, 'currency' => 'XOF', 'testing' => true]);
        $this->open($key, ['currency' => 'USD'])->assertStatus(422);
        $this->open($key, ['amount' => 50])->assertStatus(422);
        $merchant->forceFill(['status' => Merchant::SUSPENDED])->save();
        $this->open($key)->assertStatus(422);
        $this->assertSame(0, MerchantPayment::query()->where('status', '!=', 'failed')->count());
    }

    public function test_a_confirmed_sale_is_booked_once_with_its_fee_and_the_shop_is_told(): void
    {
        [, $key, $merchant] = $this->merchant();
        $first = $this->open($key)->assertOk()->assertJson(['status' => 'pending', 'amount' => 10000, 'currency' => 'XOF']);
        $reference = $first->json('reference');
        $this->assertSame($reference, $this->open($key)->json('reference')); // guichet repris
        $this->assertCount(1, $this->cinetpayCalls('/v1/payment'));

        $this->cinetpayNotifies($reference)->assertJson(['status' => 'pending']);
        $this->assertSame(0, MerchantEntry::query()->count());
        $this->cinetpayStates[$reference] = 'SUCCESS';
        $this->cinetpayNotifies($reference);
        $this->cinetpayNotifies($reference);
        $this->assertSame(2, MerchantEntry::query()->count());
        $this->assertSame(['total' => 9450, 'available' => 0], $this->total($merchant));
        $this->assertCount(1, $this->cinetpayCalls('/notification'));

        // Déjà payée : aucun second guichet, et un autre marchand ne voit rien.
        $this->open($key)->assertJson(['reference' => $reference, 'status' => 'succeeded', 'url' => null]);
        [, $otherKey] = $this->merchant();
        $this->withToken($otherKey)->getJson('/api/platform/v1/shop-payments/'.$reference)->assertNotFound();

        $this->travel(8)->days();
        $this->assertSame(['total' => 9450, 'available' => 9450], $this->total($merchant));
    }

    public function test_lost_notifications_are_caught_up_and_private_addresses_are_never_called(): void
    {
        [, $key, $merchant] = $this->merchant();
        PublicAddress::$fake = '10.0.0.5';
        $reference = $this->open($key)->json('reference');
        $this->cinetpayStates[$reference] = 'SUCCESS';
        $this->travel(5)->minutes();
        $this->artisan('geniuspress:merchants')->assertSuccessful();
        $this->assertSame(9450, $this->total($merchant)['total']);
        $this->assertCount(0, $this->cinetpayCalls('/notification'));
    }

    // ─── Argent qui sort ─────────────────────────────────────────────────

    public function test_a_payout_is_limited_to_the_available_balance_and_sent_by_cinetpay(): void
    {
        [$customer, $key, $merchant] = $this->merchant();
        $this->sale($key);
        $ask = fn (string $amount) => $this->actingAs($customer, 'customer')->post(route('platform.customer.merchant.payout'), ['amount' => $amount]);
        $ask('9450')->assertSessionHasErrors(); // délai du contrat
        $this->travel(8)->days();
        $ask('9451')->assertSessionHasErrors();
        $ask('9000')->assertSessionHasNoErrors();
        $ask('450')->assertSessionHasErrors(); // un seul à la fois
        $this->assertSame(450, $this->total($merchant)['available']);

        $transfer = MerchantTransfer::sole();
        $do = fn (string $action, array $data = []) => $this->actingAs($this->operator, 'operator')->post(route('console.merchants.transfer', [$transfer, $action]), $data);
        $this->actingAs($this->operator, 'operator')->get(route('console.merchants.index'))->assertOk()->assertSee('Envoyer par CinetPay');

        // Refus clair : rien n'est parti, la demande reste à traiter.
        $this->cinetpayTransfer = [400, ['code' => 1200, 'status' => 'INSUFFICIENT_BALANCE']];
        $do('cinetpay');
        $this->assertSame('requested', $transfer->fresh()->status);

        // Réponse perdue : jamais envoyé deux fois, ni marqué à la main, ni refusé pendant ce temps.
        $this->cinetpayTransfer = 'lost';
        $do('cinetpay');
        $this->assertSame('sending', $transfer->fresh()->status);
        $calls = $this->cinetpayCalls('/v1/transfer')->count();
        $do('cinetpay')->assertSessionHasErrors();
        $do('refuser', ['note' => 'non'])->assertSessionHasErrors();
        $do('envoye', ['reference' => 'X'])->assertSessionHasErrors();
        $this->assertCount($calls, $this->cinetpayCalls('/v1/transfer'));

        $this->cinetpayStates[$transfer->fresh()->gateway_reference] = 'SUCCESS';
        $this->cinetpayNotifies($transfer->fresh()->gateway_reference)->assertJson(['status' => 'paid']);
        $this->assertSame(450, $this->total($merchant)['total']);
        Notification::assertSentToTimes($customer, MerchantTransferProcessed::class, 1);
    }

    public function test_a_rejected_payout_returns_to_the_balance(): void
    {
        [$customer, $key, $merchant] = $this->merchant();
        $this->sale($key);
        $this->travel(8)->days();
        $this->actingAs($customer, 'customer')->post(route('platform.customer.merchant.payout'), ['amount' => '9450']);
        $transfer = MerchantTransfer::sole();
        $reject = fn () => $this->actingAs($this->operator, 'operator')->post(route('console.merchants.transfer', [$transfer, 'refuser']), ['note' => 'Numéro faux']);
        $reject()->assertSessionHasNoErrors();
        $reject()->assertSessionHasErrors();
        $this->assertSame(['total' => 9450, 'available' => 9450], $this->total($merchant));
    }

    public function test_refunds_never_exceed_the_sale_and_a_dispute_can_make_the_balance_negative(): void
    {
        [$customer, $key, $merchant] = $this->merchant();
        $payment = $this->sale($key);
        $data = fn (string $amount) => ['amount' => $amount, 'refund_operator' => 'MTN_CI', 'refund_phone' => '+2250505050505', 'refund_holder' => 'Fatou Diallo', 'reason' => 'Article abîmé', 'current_password' => 'secret-password-1'];
        $refund = fn (string $amount) => $this->actingAs($customer, 'customer')->post(route('platform.customer.merchant.refund', $payment), $data($amount));
        // L'argent part vers un numéro saisi : sans le mot de passe, rien ne part.
        $this->actingAs($customer, 'customer')->post(route('platform.customer.merchant.refund', $payment), ['current_password' => 'faux'] + $data('10'))->assertSessionHasErrors('current_password');
        $refund('10001')->assertSessionHasErrors();
        $refund('10000')->assertSessionHasNoErrors(); // la commission reste due : solde − 550
        $refund('1')->assertSessionHasErrors();
        $this->assertSame(-550, $this->total($merchant)['total']);

        $this->actingAs($this->operator, 'operator')->post(route('console.merchants.transfer', [MerchantTransfer::sole(), 'refuser']), ['note' => 'Numéro faux']);
        $this->assertSame([9450, 0], [$this->total($merchant)['total'], $payment->fresh()->refunded]);

        // Solde déjà reversé : le marchand ne peut plus rembourser, l'exploitant si.
        $this->travel(8)->days();
        $this->actingAs($customer, 'customer')->post(route('platform.customer.merchant.payout'), ['amount' => '9450'])->assertSessionHasNoErrors();
        $refund('10000')->assertSessionHasErrors();
        $this->actingAs($this->operator, 'operator')->post(route('console.merchants.refund', $payment), $data('10000'))->assertSessionHasNoErrors();
        $this->assertSame(-10000, $this->total($merchant)['total']);

        // Un autre marchand ne rembourse pas cette vente.
        [$other] = $this->merchant();
        $this->actingAs($other, 'customer')->post(route('platform.customer.merchant.refund', $payment), $data('1'))->assertNotFound();
    }

    public function test_a_new_payout_account_waits_for_the_operator_and_blocks_payouts(): void
    {
        [$customer, $key, $merchant] = $this->merchant();
        $this->sale($key);
        $this->travel(8)->days();
        $new = ['payout_method' => 'bank', 'payout_bank' => 'Banque Test', 'payout_account' => 'CI00 1234', 'payout_holder' => 'Awa Koné'];
        $this->actingAs($customer, 'customer')->put(route('platform.customer.merchant.account'), $new + ['current_password' => 'faux'])->assertSessionHasErrors('current_password');
        $this->put(route('platform.customer.merchant.account'), $new + ['current_password' => 'secret-password-1'])->assertSessionHasNoErrors();
        $this->assertSame('mobile_money', $merchant->fresh()->payout['method']);
        $this->post(route('platform.customer.merchant.payout'), ['amount' => '1000'])->assertSessionHasErrors();

        $this->actingAs($this->operator, 'operator')->get(route('console.merchants.show', $merchant))->assertOk()->assertSee('Banque Test');
        $this->post(route('console.merchants.payout', $merchant), ['accept' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(['bank', null], [$merchant->fresh()->payout['method'], $merchant->fresh()->payout_pending]);
        $this->actingAs($customer, 'customer')->post(route('platform.customer.merchant.payout'), ['amount' => '1000'])->assertSessionHasNoErrors();

        // Banque : pas d'envoi par CinetPay, référence saisie à la main.
        $transfer = MerchantTransfer::sole();
        $this->actingAs($this->operator, 'operator')->post(route('console.merchants.transfer', [$transfer, 'cinetpay']))->assertSessionHasErrors();
        $this->post(route('console.merchants.transfer', [$transfer, 'envoye']), ['reference' => 'VIR-1'])->assertSessionHasNoErrors();
        $this->assertSame(['paid', 'VIR-1'], [$transfer->fresh()->status, $transfer->fresh()->transfer_reference]);
    }

    public function test_corrections_are_recorded_once_and_the_ledger_is_immutable(): void
    {
        [$customer, , $merchant] = $this->merchant();
        $data = ['amount' => '-1500', 'note' => 'Frais de litige', 'key' => '0b0e2c1e-3f43-4b57-9f1c-9a6b7a6f0001'];
        $this->actingAs($this->operator, 'operator')->post(route('console.merchants.adjust', $merchant), $data)->assertSessionHasNoErrors();
        $this->post(route('console.merchants.adjust', $merchant), $data);
        $this->assertSame(-1500, $this->total($merchant)['total']);
        $this->actingAs($customer, 'customer')->get(route('platform.customer.merchant'))->assertOk()->assertSee('Frais de litige');
        $this->expectException(\LogicException::class);
        MerchantEntry::sole()->update(['amount' => 0]);
    }

    protected function otherHost($request)
    {
        return Http::response(['received' => true, 'paid' => true]);
    }
}
