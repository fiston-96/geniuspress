<?php

namespace App\Platform\Invoices;

use App\Platform\Labels;
use App\Platform\Models\Invoice;
use App\Platform\Models\Order;
use App\Platform\Models\Refund;
use App\Platform\Money;
use App\Support\Pdf;
use Illuminate\Support\Carbon;

/** Mise en page A4 d'une facture, d'un reçu ($invoice null) ou d'un avoir ($refund). */
final class InvoicePdf
{
    private const LEFT = 50;

    private const RIGHT = Pdf::WIDTH - 50;

    private const BOTTOM = Pdf::HEIGHT - 110;

    private const NIGHT = '#1e1b4b';

    private const SOFT = '#6b7280';

    public static function make(Order $order, ?Invoice $invoice, array $data, ?Refund $refund = null): string
    {
        $total = $refund ? $refund->amount : $order->total;
        $title = $refund ? __('Avoir :number', ['number' => $refund->number]) : ($invoice ? __('Facture :number', ['number' => $invoice->number]) : __('Reçu de paiement'));
        $money = fn (int $amount) => Money::format($amount, $order->currency);
        $date = fn (Carbon $d) => $d->copy()->locale(app()->getLocale())->isoFormat('LL');
        $issuer = $data['issuer'];
        $pdf = new Pdf($title.' · '.$issuer['name']);
        $pdf->rect(0, 0, Pdf::WIDTH, 6, '#b45309');

        // Vendeur à gauche, document à droite.
        $y = $pdf->paragraph(self::LEFT, 60, 250, $issuer['name'], 15, true, self::NIGHT);
        foreach (['address', 'registration', 'email'] as $key) {
            if ($issuer[$key] !== '') {
                $y = $pdf->paragraph(self::LEFT, $y, 250, $issuer[$key], 9, false, self::SOFT);
            }
        }
        $right = 60;
        $pdf->text(self::RIGHT, $right, $title, 15, true, self::NIGHT, 'right');
        $right += 20;
        foreach (array_filter([
            $invoice ? __('Émise le :date', ['date' => $date($invoice->issued_at)]) : null,
            $refund ? __('Émis le :date', ['date' => $date($refund->created_at)]) : null,
            $refund ? __('Sur la facture :number', ['number' => $data['invoice']]) : null,
            __('Commande :number', ['number' => $order->number]),
            $data['paid_at'] ? __('Payée le :date', ['date' => $date(Carbon::parse($data['paid_at']))]) : null,
        ]) as $line) {
            $pdf->text(self::RIGHT, $right, $line, 9, false, self::SOFT, 'right');
            $right += 13;
        }

        $y = max($y, $right) + 26;
        $pdf->text(self::LEFT, $y, $invoice || $refund ? __('Facturé à') : __('Reçu de'), 8, true, self::SOFT);
        $y += 15;
        foreach (Invoices::addressLines($data['customer']) as $i => $line) {
            $y = $pdf->paragraph(self::LEFT, $y, 300, $line, 10, $i === 0);
        }

        $y = self::head($pdf, $y + 22);
        foreach ($data['lines'] as $line) {
            if ($y + count(Pdf::wrap($line['description'], 360, 10)) * 14 > self::BOTTOM) {
                $pdf->addPage();
                $y = self::head($pdf, 60);
            }
            $pdf->text(self::RIGHT, $y, $money($line['amount']), 10, false, '#111827', 'right');
            $y = $pdf->paragraph(self::LEFT, $y, 360, $line['description'], 10);
            $pdf->line(self::LEFT, $y - 5, self::RIGHT, $y - 5, '#e5e7eb');
            $y += 11;
        }
        if ($y + 110 > self::BOTTOM) {
            $pdf->addPage();
            $y = 60;
        }

        $y += 8;
        if ($data['tax'] > 0) {
            $rate = str_replace('.', app()->getLocale() === 'en' ? '.' : ',', (string) round($issuer['tax_rate'], 2));
            foreach ([[__('Total hors taxe'), $total - $data['tax']], [$issuer['tax_name'].' '.$rate.' %', $data['tax']]] as [$label, $amount]) {
                $pdf->text(340, $y, $label, 10, false, self::SOFT);
                $pdf->text(self::RIGHT, $y, $money($amount), 10, false, '#111827', 'right');
                $y += 17;
            }
        }
        $pdf->line(340, $y - 8, self::RIGHT, $y - 8, self::NIGHT, 1.2);
        $y += 9;
        $pdf->text(340, $y, $data['tax'] > 0 ? __('Total, taxe comprise') : __('Total'), 12, true, self::NIGHT);
        $pdf->text(self::RIGHT, $y, $money($total), 12, true, self::NIGHT, 'right');

        if ($refund) {
            $y += 34;
            $pdf->text(self::LEFT, $y, __('Remboursement'), 8, true, self::SOFT);
            $y = $pdf->paragraph(self::LEFT, $y + 14, self::RIGHT - self::LEFT, $refund->reason.' · '.__('référence :reference', ['reference' => $refund->reference]), 9);
        } elseif ($payment = $data['payment']) {
            $y += 34;
            $pdf->text(self::LEFT, $y, __('Règlement'), 8, true, self::SOFT);
            $text = Labels::method($payment['method']).' · '.__('référence :reference', ['reference' => $payment['reference']]);
            if ($payment['currency'] !== $order->currency) {
                $text .= ' · '.__(':amount débités', ['amount' => Money::format($payment['amount'], $payment['currency'])]);
            }
            $y = $pdf->paragraph(self::LEFT, $y + 14, self::RIGHT - self::LEFT, $text, 9);
        }
        $note = trim(($invoice || $refund ? '' : __('Ce reçu confirme votre paiement ; il ne remplace pas une facture.'))."\n".$issuer['note']);
        if ($note !== '') {
            $pdf->paragraph(self::LEFT, max($y + 24, Pdf::HEIGHT - 80), self::RIGHT - self::LEFT, $note, 8, false, self::SOFT);
        }

        return $pdf->output();
    }

    private static function head(Pdf $pdf, float $y): float
    {
        $pdf->rect(self::LEFT - 8, $y - 13, self::RIGHT - self::LEFT + 16, 20, '#f5f3ee');
        $pdf->text(self::LEFT, $y, __('Désignation'), 8, true, self::SOFT);
        $pdf->text(self::RIGHT, $y, __('Montant'), 8, true, self::SOFT, 'right');

        return $y + 26;
    }
}
