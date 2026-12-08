<?php

namespace App\Platform\Invoices;

use App\Models\Setting;
use App\Platform\Countries;
use App\Platform\Models\Invoice;
use App\Platform\Models\Order;
use App\Platform\Models\Refund;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Factures des commandes payées. Émises dès que l'exploitant a renseigné son identité (console →
 * Exploitants et réglages) : numéro continu par année, contenu figé. D'ici là, le client dispose
 * d'un reçu de paiement, sans numéro de facture.
 */
final class Invoices
{
    /** Identité du vendeur et taxe comprise dans les prix. */
    public static function issuer(): array
    {
        $saved = (array) Setting::read('platform_invoice', []);

        return [
            'name' => trim((string) ($saved['name'] ?? '')),
            'address' => trim((string) ($saved['address'] ?? '')),
            'registration' => trim((string) ($saved['registration'] ?? '')),
            'email' => trim((string) ($saved['email'] ?? '')),
            'tax_name' => trim((string) ($saved['tax_name'] ?? '')) ?: 'TVA',
            'tax_rate' => max(0, min(100, (float) ($saved['tax_rate'] ?? 0))),
            'note' => trim((string) ($saved['note'] ?? '')),
        ];
    }

    /** Facturation ouverte : nom, adresse et immatriculation du vendeur connus. */
    public static function ready(): bool
    {
        $issuer = self::issuer();

        return $issuer['name'] !== '' && $issuer['address'] !== '' && $issuer['registration'] !== '';
    }

    /** Facture de la commande, émise au besoin ; null si elle n'est pas payée ou si l'identité du vendeur manque. */
    public static function issue(Order $order): ?Invoice
    {
        if ($existing = Invoice::query()->where('order_id', $order->id)->first()) {
            return $existing;
        }
        if (! $order->wasPaid() || ! self::ready()) {
            return null;
        }
        for ($try = 1; ; $try++) {
            try {
                return DB::transaction(function () use ($order) {
                    $year = (int) now()->format('Y');
                    $last = Invoice::query()->where('year', $year)->orderByDesc('sequence')->lockForUpdate()->first();
                    $sequence = 1 + (int) $last?->sequence;

                    return Invoice::create([
                        'number' => sprintf('F-%d-%05d', $year, $sequence), 'year' => $year, 'sequence' => $sequence,
                        'order_id' => $order->id, 'customer_id' => $order->customer_id, 'total' => $order->total, 'currency' => $order->currency,
                        'data' => self::content($order), 'issued_at' => now(),
                    ]);
                });
            } catch (UniqueConstraintViolationException $e) {
                // Autre commande au même instant (nouveau numéro), ou même commande déjà facturée.
                if ($existing = Invoice::query()->where('order_id', $order->id)->first()) {
                    return $existing;
                }
                if ($try >= 5) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Document à remettre au client : sa facture, sinon un reçu.
     *
     * @return array{name: string, pdf: string}
     */
    public static function document(Order $order): array
    {
        $invoice = self::issue($order);
        $data = $invoice ? $invoice->data : self::content($order);
        $previous = app()->getLocale();
        app()->setLocale($data['locale']); // montants, dates et libellés dans la langue du client
        try {
            return [
                'name' => ($invoice ? $invoice->number : __('recu-:number', ['number' => $order->number])).'.pdf',
                'pdf' => InvoicePdf::make($order, $invoice, $data),
            ];
        } finally {
            app()->setLocale($previous);
        }
    }

    /**
     * Avoir d'un remboursement : colonnes à ranger avec lui (numéro continu par année, contenu figé).
     * Vide si la commande n'a pas de facture. À appeler dans la transaction du remboursement.
     */
    public static function creditNote(Order $order, int $amount): array
    {
        $invoice = Invoice::query()->where('order_id', $order->id)->first();
        if (! $invoice) {
            return [];
        }
        $year = (int) now()->format('Y');
        $sequence = 1 + (int) Refund::query()->where('year', $year)->orderByDesc('sequence')->lockForUpdate()->value('sequence');
        $data = $invoice->data;
        $rate = (float) ($data['issuer']['tax_rate'] ?? 0);

        return [
            'number' => sprintf('A-%d-%05d', $year, $sequence), 'year' => $year, 'sequence' => $sequence,
            'data' => [
                'invoice' => $invoice->number,
                'lines' => [['description' => collect($data['lines'])->pluck('description')->implode(' ; '), 'amount' => $amount]],
                'tax' => $rate > 0 ? (int) round($amount * $rate / (100 + $rate)) : 0,
            ] + $data,
        ];
    }

    /** @return array{name: string, pdf: string} */
    public static function creditNoteDocument(Refund $refund): array
    {
        $previous = app()->getLocale();
        app()->setLocale($refund->data['locale']);
        try {
            return ['name' => $refund->number.'.pdf', 'pdf' => InvoicePdf::make($refund->order, null, $refund->data, $refund)];
        } finally {
            app()->setLocale($previous);
        }
    }

    /** Tout ce que montre le document, tel que connu maintenant. */
    private static function content(Order $order): array
    {
        $order->loadMissing(['items', 'customer']);
        $customer = $order->customer;
        $payment = $order->settledBy();
        $issuer = self::issuer();

        return [
            'locale' => $customer->locale === 'en' ? 'en' : 'fr',
            'issuer' => ['name' => $issuer['name'] ?: (string) Setting::read('site_name', 'GeniusPress')] + $issuer,
            'customer' => $customer->only(['name', 'company', 'address', 'postal_code', 'city', 'country', 'email']),
            'lines' => $order->items->map(fn ($i) => ['description' => $i->description, 'amount' => $i->amount])->values()->all(),
            // Taxe comprise dans le total.
            'tax' => $issuer['tax_rate'] > 0 ? (int) round($order->total * $issuer['tax_rate'] / (100 + $issuer['tax_rate'])) : 0,
            'paid_at' => $order->paid_at?->toIso8601String(),
            'payment' => $payment?->only(['method', 'reference', 'amount', 'currency']),
        ];
    }

    /** @return list<string> client et son adresse, ligne par ligne */
    public static function addressLines(array $customer): array
    {
        return array_values(array_filter([
            (string) ($customer['company'] ?? ''),
            (string) ($customer['name'] ?? ''),
            (string) ($customer['address'] ?? ''),
            trim(($customer['postal_code'] ?? '').' '.($customer['city'] ?? '')),
            ! empty($customer['country']) ? (string) Countries::name($customer['country']) : '',
            (string) ($customer['email'] ?? ''),
        ], fn ($line) => $line !== ''));
    }
}
