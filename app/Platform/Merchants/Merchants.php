<?php

namespace App\Platform\Merchants;

use App\Models\Setting;
use App\Platform\Models\Customer;
use App\Platform\Models\Merchant;
use App\Platform\Models\MerchantContract;
use App\Platform\Models\MerchantDocument;
use App\Platform\Models\MerchantEvent;
use App\Platform\Models\Operator;
use App\Platform\Notifications\MerchantReviewed;
use App\Platform\Notifications\MerchantToReview;
use App\Platform\Payments\CinetPayClient;
use App\Platform\PlatformException;
use App\Platform\PlatformNotifier;
use App\Platform\Referrals\Referrals;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Marchands : un client qui veut encaisser les ventes de ses boutiques par CinetPay envoie une demande
 * (informations, pièces, contrat lu et accepté), examinée dans la console. L'argent arrive sur le
 * compte CinetPay de GeniusPress et lui est reversé (MerchantPayments, MerchantLedger, MerchantTransfers).
 */
final class Merchants
{
    private const DISK = 'local';

    /** Fichiers acceptés : 8 Mo chacun, 12 par dossier. */
    public const MAX_KB = 8192;

    public const MAX_DOCUMENTS = 12;

    public const MIMES = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];

    /** Les pièces d'une demande refusée sont supprimées après ce délai (jours). */
    public const PURGE_DAYS = 90;

    // ─── Conditions ──────────────────────────────────────────────────────

    /** Commission en centièmes de pour cent (550 = 5,5 %), ou null tant qu'elle n'est pas réglée. */
    public static function rate(): ?int
    {
        $rate = Setting::read('platform_merchant_rate');

        return is_numeric($rate) ? max(0, min(5000, (int) $rate)) : null;
    }

    public static function holdDays(): int
    {
        return max(0, min(90, (int) Setting::read('platform_merchant_hold_days', 7)));
    }

    /** Les clients peuvent envoyer une demande. Fermer n'arrête pas les marchands déjà acceptés. */
    public static function isOpen(): bool
    {
        return (bool) Setting::read('platform_merchant_open') && self::rate() !== null && CinetPayClient::countries() !== [];
    }

    // ─── Listes du formulaire ────────────────────────────────────────────

    public static function kinds(): array
    {
        return ['individual' => __('Particulier ou entrepreneur individuel'), 'company' => __('Entreprise ou association enregistrée')];
    }

    public static function activities(): array
    {
        return [
            'fashion' => __('Mode et accessoires'), 'beauty' => __('Beauté et bien-être'), 'food' => __('Alimentation et restauration'),
            'home' => __('Maison et décoration'), 'electronics' => __('Électronique et téléphonie'), 'books' => __('Livres et papeterie'),
            'crafts' => __('Artisanat et art'), 'services' => __('Services et prestations'), 'training' => __('Formation et événements'),
            'donation' => __('Association et dons'), 'other' => __('Autre activité'),
        ];
    }

    public static function volumes(): array
    {
        return ['low' => __('Moins de 500 $ par mois'), 'medium' => __('De 500 à 5 000 $ par mois'), 'high' => __('De 5 000 à 20 000 $ par mois'), 'very_high' => __('Plus de 20 000 $ par mois')];
    }

    /** @return array<string, string> type de pièce → libellé */
    public static function documentTypes(): array
    {
        return [
            'identity' => __('Pièce d’identité du responsable (recto et verso)'),
            'address' => __('Justificatif d’adresse de moins de 3 mois'),
            'registration' => __('Registre de commerce, statuts ou récépissé d’enregistrement'),
            'payout' => __('Preuve que le compte de reversement est à votre nom'),
            'other' => __('Autre pièce (numéro d’impôt, autorisation…)'),
        ];
    }

    /** @return list<string> */
    public static function requiredDocuments(?string $kind): array
    {
        return $kind === 'company' ? ['identity', 'address', 'registration'] : ['identity', 'address'];
    }

    /** Opérateurs de reversement : ceux que CinetPay sait payer dans le pays, sinon la liste générale. */
    public static function payoutOperators(?string $country): array
    {
        return CinetPayClient::METHODS[$country] ?? Referrals::PAYOUT_OPERATORS;
    }

    /** « M-Pesa · +243… · Nom » ou « Banque · compte · Nom » */
    public static function describePayout(?array $payout, ?string $country): string
    {
        if (! $payout) {
            return '—';
        }
        $parts = ($payout['method'] ?? '') === 'bank'
            ? [$payout['bank'] ?? null, $payout['account'] ?? null, $payout['holder'] ?? null]
            : [self::payoutOperators($country)[$payout['operator'] ?? ''] ?? ($payout['operator'] ?? null), $payout['phone'] ?? null, $payout['holder'] ?? null];

        return implode(' · ', array_filter($parts));
    }

    // ─── Demande du client ───────────────────────────────────────────────

    public function start(Customer $customer): Merchant
    {
        return Merchant::query()->where('customer_id', $customer->id)->first()
            ?? DB::transaction(function () use ($customer) {
                $merchant = new Merchant([
                    'legal_name' => $customer->company, 'representative' => $customer->name, 'address' => $customer->address, 'city' => $customer->city,
                    'country' => $customer->country, 'phone' => $customer->phone,
                ]);
                $merchant->customer_id = $customer->id;
                $merchant->save();

                return $merchant;
            });
    }

    public function update(Merchant $merchant, array $data): void
    {
        $this->editable($merchant);
        $merchant->fill($data)->save();
    }

    public function addDocument(Merchant $merchant, string $type, UploadedFile $file): MerchantDocument
    {
        $this->editable($merchant);
        if ($merchant->documents()->count() >= self::MAX_DOCUMENTS) {
            throw new PlatformException(__('Votre dossier a déjà :count pièces : retirez-en une avant d’en ajouter.', ['count' => self::MAX_DOCUMENTS]));
        }
        $content = (string) file_get_contents($file->getRealPath());
        $path = 'merchants/'.$merchant->id.'/'.Str::random(40).'.enc';
        if (! Storage::disk(self::DISK)->put($path, Crypt::encryptString($content))) {
            throw new PlatformException(__('La pièce n’a pas pu être enregistrée. Réessayez.'));
        }
        $extension = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$file->getMimeType()];

        return $merchant->documents()->create([
            'type' => $type,
            'name' => Str::limit(Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'piece', 120, '').'.'.$extension,
            'path' => $path, 'mime' => $file->getMimeType(), 'size' => strlen($content), 'sha256' => hash('sha256', $content),
        ]);
    }

    public function removeDocument(MerchantDocument $document): void
    {
        $this->editable($document->merchant);
        $this->erase($document);
    }

    /** Contenu déchiffré d'une pièce ; l'empreinte est vérifiée. */
    public function read(MerchantDocument $document): string
    {
        $content = Crypt::decryptString((string) Storage::disk(self::DISK)->get($document->path));
        if (! hash_equals($document->sha256, hash('sha256', $content))) {
            throw new PlatformException(__('Cette pièce est abîmée : demandez-la de nouveau.'));
        }

        return $content;
    }

    /** Affiche une pièce à son propriétaire ou à un exploitant : jamais gardée en cache. */
    public function response(MerchantDocument $document): Response
    {
        return response($this->read($document), 200, [
            'Content-Type' => $document->mime, 'Content-Disposition' => 'inline; filename="'.$document->name.'"',
            'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer',
        ]);
    }

    /** @return list<string> ce qui manque avant l'envoi */
    public function missing(Merchant $merchant): array
    {
        $fields = ['kind', 'legal_name', 'representative', 'address', 'city', 'country', 'phone', 'activity', 'activity_description', 'monthly_volume', 'collect_country', 'payout'];
        if ($merchant->kind === 'company') {
            $fields[] = 'registration_number';
        }
        $missing = [];
        foreach ($fields as $field) {
            if (blank($merchant->{$field})) {
                $missing[] = __('Complétez les informations de votre activité.');
                break;
            }
        }
        $types = $merchant->documents()->pluck('type')->unique()->all();
        foreach (array_diff(self::requiredDocuments($merchant->kind), $types) as $type) {
            $missing[] = __('Ajoutez la pièce : :name.', ['name' => self::documentTypes()[$type]]);
        }

        return $missing;
    }

    /** Contrat lu et accepté : texte exact, conditions, nom, date et adresse IP conservés. */
    public function acceptContract(Merchant $merchant, string $name, string $hash, string $locale, ?string $ip): void
    {
        if (! $merchant->isEditable() && ! $merchant->hasAccount()) {
            throw new PlatformException(__('Votre demande ne peut plus être modifiée.'));
        }
        if (self::rate() === null || ! hash_equals(Contract::hash(), $hash)) {
            throw new PlatformException(__('Le contrat a changé pendant votre lecture : relisez-le avant de l’accepter.'));
        }
        DB::transaction(function () use ($merchant, $name, $hash, $locale, $ip) {
            MerchantContract::create([
                'merchant_id' => $merchant->id, 'hash' => $hash, 'locale' => $locale, 'text' => Contract::text($locale),
                'rate_bps' => self::rate(), 'hold_days' => self::holdDays(), 'name' => mb_substr(trim($name), 0, 120), 'ip' => $ip,
            ]);
            $merchant->forceFill(['contract_hash' => $hash, 'rate_bps' => self::rate(), 'hold_days' => self::holdDays()])->save();
            $this->log($merchant, 'contract', null, null, $ip);
        });
    }

    public function submit(Merchant $merchant, ?string $ip): void
    {
        $this->editable($merchant);
        if ($merchant->status === Merchant::DRAFT && ! self::isOpen()) {
            throw new PlatformException(__('Les demandes d’encaissement ne sont pas ouvertes pour le moment.'));
        }
        if ($missing = $this->missing($merchant)) {
            throw new PlatformException(implode(' ', $missing));
        }
        if (! Contract::isCurrent($merchant)) {
            throw new PlatformException(__('Lisez et acceptez le contrat avant d’envoyer votre demande.'));
        }
        $merchant->forceFill(['status' => Merchant::SUBMITTED, 'submitted_at' => now()])->save();
        $this->log($merchant, 'submitted', null, null, $ip);
        PlatformNotifier::admins(new MerchantToReview($merchant));
    }

    /** Après un refus, le client peut préparer une nouvelle demande. */
    public function restart(Merchant $merchant): void
    {
        if ($merchant->status === Merchant::REFUSED && self::isOpen()) {
            $merchant->forceFill(['status' => Merchant::DRAFT, 'contract_hash' => null])->save();
        }
    }

    // ─── Décisions de l'exploitant ───────────────────────────────────────

    public function approve(Merchant $merchant, Operator $operator): void
    {
        if (! CinetPayClient::usable((string) $merchant->collect_country)) {
            throw new PlatformException(__('Le compte CinetPay de ce pays n’est pas prêt : réglez-le dans Paiements.'));
        }
        $this->decide($merchant, [Merchant::SUBMITTED], Merchant::APPROVED, 'approved', null, $operator);
    }

    public function askChanges(Merchant $merchant, string $note, Operator $operator): void
    {
        $this->decide($merchant, [Merchant::SUBMITTED], Merchant::CHANGES, 'changes', $note, $operator);
    }

    public function refuse(Merchant $merchant, string $note, Operator $operator): void
    {
        $this->decide($merchant, [Merchant::SUBMITTED, Merchant::CHANGES], Merchant::REFUSED, 'refused', $note, $operator);
    }

    public function suspend(Merchant $merchant, string $note, Operator $operator): void
    {
        $this->decide($merchant, [Merchant::APPROVED], Merchant::SUSPENDED, 'suspended', $note, $operator);
    }

    public function resume(Merchant $merchant, Operator $operator): void
    {
        $this->decide($merchant, [Merchant::SUSPENDED], Merchant::APPROVED, 'resumed', null, $operator);
    }

    private function decide(Merchant $merchant, array $from, string $to, string $event, ?string $note, Operator $operator): void
    {
        DB::transaction(function () use ($merchant, $from, $to, $event, $note, $operator) {
            $done = Merchant::query()->whereKey($merchant->id)->whereIn('status', $from)
                ->update(['status' => $to, 'review_note' => $note, 'reviewed_at' => now(), 'reviewed_by' => $operator->id]);
            if (! $done) {
                throw new PlatformException(__('Cette demande a déjà changé d’état : rechargez la page.'));
            }
            $this->log($merchant, $event, $note, $operator);
        });
        $merchant->refresh();
        PlatformNotifier::send($merchant->customer, new MerchantReviewed($merchant, $event));
    }

    // ─── Compte de reversement ───────────────────────────────────────────

    /** Changement demandé par un marchand accepté : utilisé seulement après vérification (compte volé…). */
    public function askPayout(Merchant $merchant, array $payout, ?string $ip): void
    {
        if (! $merchant->hasAccount()) {
            throw new PlatformException(__('Votre demande d’encaissement n’est pas encore acceptée.'));
        }
        $merchant->forceFill(['payout_pending' => $payout])->save();
        $this->log($merchant, 'payout_asked', null, null, $ip);
        PlatformNotifier::admins(new MerchantToReview($merchant, true));
        // Le client est prévenu aussi : s'il n'est pas à l'origine du changement, il peut réagir.
        PlatformNotifier::send($merchant->customer, new MerchantReviewed($merchant, 'payout_asked'));
    }

    public function decidePayout(Merchant $merchant, bool $accept, Operator $operator): void
    {
        if (! $merchant->payout_pending) {
            return;
        }
        $merchant->forceFill(($accept ? ['payout' => $merchant->payout_pending] : []) + ['payout_pending' => null])->save();
        $this->log($merchant, $accept ? 'payout_accepted' : 'payout_refused', null, $operator);
        PlatformNotifier::send($merchant->customer, new MerchantReviewed($merchant, $accept ? 'payout_accepted' : 'payout_refused'));
    }

    // ─── Outils ──────────────────────────────────────────────────────────

    public function log(Merchant $merchant, string $kind, ?string $note = null, ?Operator $operator = null, ?string $ip = null): void
    {
        MerchantEvent::create(['merchant_id' => $merchant->id, 'kind' => $kind, 'note' => $note, 'operator_id' => $operator?->id, 'ip' => $ip]);
    }

    /** Supprime les pièces des demandes refusées depuis 90 jours. */
    public function purge(): int
    {
        $count = 0;
        Merchant::query()->where('status', Merchant::REFUSED)->where('reviewed_at', '<', now()->subDays(self::PURGE_DAYS))->whereHas('documents')->with('documents')
            ->each(function (Merchant $merchant) use (&$count) {
                $merchant->documents->each($this->erase(...));
                $this->log($merchant, 'documents_purged');
                $count++;
            });

        return $count;
    }

    private function erase(MerchantDocument $document): void
    {
        Storage::disk(self::DISK)->delete($document->path);
        $document->delete();
    }

    private function editable(Merchant $merchant): void
    {
        if (! $merchant->isEditable()) {
            throw new PlatformException(__('Votre demande ne peut plus être modifiée.'));
        }
    }
}
