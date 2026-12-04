<?php

namespace App\Platform\Deploy;

use App\Platform\Suppliers\Whm\WhmClient;
use App\Platform\Suppliers\Whm\WhmException;

/**
 * UAPI d'un compte cPanel créé par GeniusPress, par le revendeur WHM
 * (json-api/uapi_cpanel?cpanel.user=…&cpanel.module=…&cpanel.function=…).
 * Le client n'a rien à fournir : le compte est le sien, le jeton revendeur est dans la console.
 */
class WhmCpanelApi implements CpanelApi
{
    public function __construct(private WhmClient $whm, private string $account) {}

    public function uapi(string $module, string $function, array $params = []): mixed
    {
        try {
            $data = $this->whm->call('uapi_cpanel', ['cpanel.user' => $this->account, 'cpanel.module' => $module, 'cpanel.function' => $function] + $params, post: true);
        } catch (WhmException $e) {
            throw new DeployException($e->getMessage(), 0, $e);
        }
        $uapi = (array) ($data['uapi'] ?? []);
        if ((int) ($uapi['status'] ?? 0) !== 1) {
            throw new DeployException(__('Votre hébergement a refusé l’opération : :reason', ['reason' => self::reason($uapi, $module.'::'.$function)]));
        }

        return $uapi['data'] ?? null;
    }

    /** Premier message d'erreur d'une réponse UAPI, sans balises. */
    public static function reason(array $response, string $fallback): string
    {
        $errors = array_filter(array_map(fn ($e) => trim(strip_tags((string) $e)), (array) ($response['errors'] ?? [])));

        return mb_substr($errors ? reset($errors) : $fallback, 0, 200);
    }
}
