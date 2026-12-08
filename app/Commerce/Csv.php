<?php

namespace App\Commerce;

use Symfony\Component\HttpFoundation\StreamedResponse;

/** Export CSV (séparateur « ; », UTF-8 avec BOM, virgule décimale) : s'ouvre tel quel dans un tableur. */
final class Csv
{
    /**
     * @param  iterable<array>  $rows
     */
    public static function download(string $name, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_map(self::cell(...), $headers), ';', '"', '');
            foreach ($rows as $row) {
                fputcsv($out, array_map(self::cell(...), $row), ';', '"', '');
            }
            fclose($out);
        }, $name.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Nombre : virgule décimale. Texte : un début « = », « + », « - » ou « @ » ne devient pas une formule. */
    private static function cell(mixed $value): string
    {
        if (is_int($value) || is_float($value)) {
            return str_replace('.', ',', (string) round($value, 3));
        }
        $value = (string) $value;

        return $value !== '' && str_contains("=+-@\t\r", $value[0]) ? "'".$value : $value;
    }
}
