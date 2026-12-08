<?php

namespace App\Platform\Domains;

/** Lecture des enregistrements DNS publics (remplacée dans les tests). */
class DnsLookup
{
    /** @return list<string> adresses IPv4 du nom */
    public function a(string $name): array
    {
        return array_values(array_filter(array_column(@dns_get_record($name, DNS_A) ?: [], 'ip')));
    }

    /** @return list<string> textes TXT du nom */
    public function txt(string $name): array
    {
        return array_values(array_filter(array_column(@dns_get_record($name, DNS_TXT) ?: [], 'txt')));
    }
}
