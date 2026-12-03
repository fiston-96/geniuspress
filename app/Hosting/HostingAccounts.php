<?php

namespace App\Hosting;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Ce que l'hébergement demande à la plateforme commerciale (comptes, offres).
 * Implémentation provisoire : LocalHostingAccounts. La plateforme la remplace par
 * la sienne : $this->app->bind(HostingAccounts::class, …).
 */
interface HostingAccounts
{
    /** Identifiant stable du compte plateforme de cette personne. */
    public function accountId(Authenticatable $user): string;

    /** Raison (affichable, en français) pour laquelle ce compte n'a pas droit à un essai, ou null. */
    public function trialRefusal(Authenticatable $user): ?string;

    /**
     * Sites permis par l'offre payée en cours de ce compte : null s'il n'en a pas (règles de l'essai),
     * 0 pour « sans limite », sinon le nombre de sites.
     */
    public function paidSites(Authenticatable $user): ?int;

    /** Offre des nouveaux sites de ce compte (essai, ou offre payée en cours) : durée et quotas. */
    public function trialPlan(Authenticatable $user): Plan;

    /** Propriétaire à recréer comme administrateur du site, ou null si le compte n'existe plus. */
    public function owner(string $accountId): ?SiteOwner;

    /**
     * Clé de licence de la plateforme pour l'assistant IA du site : l'IA passe alors par le relais
     * de la plateforme et consomme les crédits du compte client. null : clé Anthropic du serveur.
     */
    public function aiLicense(Site $site): ?string;

    /** Révoque la licence IA du site (site supprimé). */
    public function releaseAiLicense(Site $site): void;

    /** Page où choisir une offre payante pour ce site, ou null s'il n'y en a pas encore. */
    public function upgradeUrl(Site $site): ?string;
}
