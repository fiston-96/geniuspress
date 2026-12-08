<?php

namespace App\Commerce;

use Illuminate\Support\Facades\DB;

/**
 * Numérotation continue des documents, par type et par année (« ACH-2026-00012 ») :
 * jamais réutilisée, même si un document est annulé.
 */
final class Sequence
{
    public const PREFIXES = ['purchase' => 'ACH', 'transfer' => 'TRF', 'count' => 'INV', 'ticket' => 'TK', 'invoice' => 'FAC', 'quote' => 'DEV', 'credit_note' => 'AV', 'supplier_return' => 'RF', 'order' => 'CMD', 'expense' => 'DEP'];

    public static function next(string $key): string
    {
        $year = (int) now()->format('Y');
        $value = DB::transaction(function () use ($key, $year) {
            $row = DB::table('shop_sequences')->where(['key' => $key, 'year' => $year])->lockForUpdate()->first();
            if (! $row) {
                DB::table('shop_sequences')->insert(['key' => $key, 'year' => $year, 'value' => 1]);

                return 1;
            }
            DB::table('shop_sequences')->where('id', $row->id)->update(['value' => $row->value + 1]);

            return $row->value + 1;
        });

        return (self::PREFIXES[$key] ?? strtoupper($key)).'-'.$year.'-'.str_pad((string) $value, 5, '0', STR_PAD_LEFT);
    }
}
