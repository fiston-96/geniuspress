<?php

/*
 * Conditions générales, remboursements et mentions légales de geniuspress.site.
 *
 * Ces pages n'existent que si l'identité du vendeur est complète (console → Exploitants et réglages →
 * Factures) : sans elle, rien n'est publié et l'espace client ne demande pas d'accepter les conditions.
 * Textes à faire relire par un juriste du pays du vendeur avant publication.
 *
 * Les règles écrites ici doivent rester celles du logiciel : rappels (RenewalRemindersCommand),
 * délai de grâce (PlanLimits::GRACE_DAYS), suppression des essais (hosting.trial.grace_days),
 * validité d'une commande (Checkout::ORDER_DAYS).
 *
 * Renvoie une fonction ($t, $u) → [clé => [titre, description, introduction, texte]].
 */

use App\Platform\Checkout;
use App\Platform\Invoices\Invoices;
use App\Platform\PlanLimits;

return function (callable $t, callable $u): array {
    if (! Invoices::ready()) {
        return [];
    }
    $issuer = array_map(fn ($v) => is_string($v) ? nl2br(e($v), false) : $v, Invoices::issuer());
    $grace = PlanLimits::GRACE_DAYS;
    $trial = (int) config('hosting.trial.grace_days', 30);
    $valid = Checkout::ORDER_DAYS;
    $seller = '<p><strong>'.$issuer['name'].'</strong><br>'.$issuer['address'].'<br>'.$issuer['registration'].($issuer['email'] ? '<br>'.$issuer['email'] : '').'</p>';

    return [
        'terms' => [
            $t('Conditions générales', 'Terms of service'),
            $t('Conditions générales de vente et d’utilisation des services de geniuspress.site.', 'Terms of sale and use of the services of geniuspress.site.'),
            $t('Ce que nous vendons, comment vous payez, et ce à quoi chacun s’engage.', 'What we sell, how you pay, and what each of us commits to.'),
            $t(
                '<h2>1. Le vendeur</h2>'.$seller
                .'<h2>2. Objet</h2><p>Ces conditions s’appliquent à tout compte ouvert sur geniuspress.site et à tout achat : sites hébergés, hébergement web, adresses e-mail, stockage en ligne, noms de domaine, modèles de sites et crédits IA. Le logiciel GeniusPress lui-même est libre (licence AGPL-3.0) : son utilisation sur votre propre serveur relève de cette licence, pas de ces conditions.</p>'
                .'<h2>3. Votre compte</h2><p>Vous donnez des informations exactes et gardez votre mot de passe secret. Vous êtes responsable de ce qui est fait depuis votre compte. Signalez-nous tout accès que vous n’avez pas autorisé.</p>'
                .'<h2>4. Commande, prix et paiement</h2><p>Le prix affiché au moment de la commande est celui que vous payez ; il est garanti '.$valid.' jours, puis la commande non payée est annulée. Si le paiement se fait dans une autre devise, le montant converti est affiché avant que vous payiez. Une facture est disponible dans votre espace client.</p>'
                .'<p>Aucun prélèvement n’est automatique : un service ne se renouvelle que si vous payez son renouvellement.</p>'
                .'<h2>5. Livraison</h2><p>La plupart des services sont prêts quelques minutes après le paiement. Ceux que notre équipe prépare elle-même le sont dès que possible ; votre espace client en montre l’état. Si nous ne pouvons pas livrer un achat, il est remboursé en entier.</p>'
                .'<h2>6. Durée et fin</h2><p>Un service dure la période payée. Nous vous écrivons avant l’échéance : 15 et 3 jours avant pour une offre annuelle, 7 jours et 1 jour avant pour une offre mensuelle. Sans renouvellement :</p><ul><li>un site hébergé par GeniusPress reste en ligne '.$grace.' jours de plus, puis il est fermé au public et passe en lecture seule ; vous pouvez encore l’exporter ;</li><li>un hébergement web est suspendu, avec ses e-mails ;</li><li>un nom de domaine expire selon les règles de son registre et peut être repris par quelqu’un d’autre.</li></ul><p>Un site d’essai qui n’est pas suivi d’une offre est supprimé '.$trial.' jours après la fin de l’essai.</p>'
                .'<h2>7. Remboursements</h2><p>Les règles sont sur la page <a href="'.$u('refunds').'">Remboursements</a>, qui fait partie de ces conditions.</p>'
                .'<h2>8. Noms de domaine</h2><p>Le domaine est enregistré à votre nom, avec les coordonnées que vous donnez ; elles doivent être exactes, le registre peut le suspendre sinon. Il vous appartient et vous pouvez le transférer ailleurs.</p>'
                .'<h2>9. Votre contenu et l’usage permis</h2><p>Votre contenu reste à vous. Vous vous engagez à ne pas utiliser nos services pour une activité illégale, l’envoi de messages non sollicités, l’hameçonnage, la diffusion de logiciels malveillants, ou pour publier ce qui porte atteinte aux droits d’autrui. Nous pouvons suspendre un service qui enfreint cette règle ou met les autres en danger ; nous vous en donnons la raison, sauf si la loi nous l’interdit.</p>'
                .'<h2>10. Assistant IA</h2><p>L’assistant propose des textes et des mises en page qui peuvent contenir des erreurs : relisez-les avant de publier. Les crédits sont débités selon l’usage réel, visible dans votre espace client.</p>'
                .'<h2>11. Disponibilité et responsabilité</h2><p>Nous mettons tout en œuvre pour garder les services en ligne et vos données intactes, sans pouvoir garantir une absence totale d’interruption. Gardez vos propres copies : chaque site peut être exporté depuis son administration. Dans les limites permises par la loi, notre responsabilité ne dépasse pas ce que vous avez payé pour le service concerné au cours des douze derniers mois.</p>'
                .'<h2>12. Données personnelles</h2><p>Elles sont décrites dans la <a href="'.$u('privacy').'">politique de confidentialité</a>.</p>'
                .'<h2>13. Modification des conditions</h2><p>Un changement ne s’applique pas aux périodes déjà payées. Les conditions en vigueur sont celles publiées ici au moment de votre commande.</p>'
                .'<h2>14. Droit applicable</h2><p>Ces conditions suivent le droit du pays où le vendeur est établi, sans vous priver des protections que la loi de votre pays donne aux consommateurs. En cas de désaccord, <a href="'.$u('contact').'">écrivez-nous</a> d’abord : nous cherchons une solution avec vous avant toute procédure.</p>',
                '<h2>1. The seller</h2>'.$seller
                .'<h2>2. Purpose</h2><p>These terms apply to every account opened on geniuspress.site and to every purchase: hosted websites, web hosting, email addresses, online storage, domain names, website templates and AI credits. The GeniusPress software itself is free software (AGPL-3.0 license): using it on your own server is governed by that license, not by these terms.</p>'
                .'<h2>3. Your account</h2><p>You provide accurate information and keep your password secret. You are responsible for what is done from your account. Tell us about any access you did not authorize.</p>'
                .'<h2>4. Orders, prices and payment</h2><p>The price shown when you order is the price you pay; it is guaranteed for '.$valid.' days, after which an unpaid order is canceled. If you pay in another currency, the converted amount is shown before you pay. An invoice is available in your account.</p>'
                .'<p>Nothing is charged automatically: a service is renewed only if you pay for its renewal.</p>'
                .'<h2>5. Delivery</h2><p>Most services are ready a few minutes after payment. Those our team prepares by hand are ready as soon as possible; your account shows their status. If we cannot deliver a purchase, it is refunded in full.</p>'
                .'<h2>6. Duration and end</h2><p>A service lasts for the period you paid for. We write to you before it ends: 15 and 3 days before for a yearly offer, 7 days and 1 day before for a monthly offer. Without renewal:</p><ul><li>a website hosted by GeniusPress stays online for '.$grace.' more days, then it is closed to the public and becomes read-only; you can still export it;</li><li>a web hosting account is suspended, along with its email;</li><li>a domain name expires under the rules of its registry and may be taken by someone else.</li></ul><p>A trial website that is not followed by an offer is deleted '.$trial.' days after the trial ends.</p>'
                .'<h2>7. Refunds</h2><p>The rules are on the <a href="'.$u('refunds').'">Refunds</a> page, which is part of these terms.</p>'
                .'<h2>8. Domain names</h2><p>The domain is registered in your name, with the details you provide; they must be accurate, otherwise the registry may suspend it. It belongs to you and you can transfer it elsewhere.</p>'
                .'<h2>9. Your content and acceptable use</h2><p>Your content remains yours. You agree not to use our services for illegal activity, unsolicited messages, phishing, distributing malware, or publishing anything that infringes the rights of others. We may suspend a service that breaks this rule or endangers others; we tell you why, unless the law forbids it.</p>'
                .'<h2>10. AI assistant</h2><p>The assistant suggests text and layouts that may contain mistakes: review them before publishing. Credits are charged according to actual usage, visible in your account.</p>'
                .'<h2>11. Availability and liability</h2><p>We do our best to keep services online and your data intact, but we cannot guarantee that there will never be an interruption. Keep your own copies: every website can be exported from its admin. To the extent permitted by law, our liability does not exceed what you paid for the service concerned over the last twelve months.</p>'
                .'<h2>12. Personal data</h2><p>It is described in the <a href="'.$u('privacy').'">privacy policy</a>.</p>'
                .'<h2>13. Changes to these terms</h2><p>A change does not apply to periods already paid for. The terms in force are those published here when you order.</p>'
                .'<h2>14. Governing law</h2><p>These terms are governed by the law of the country where the seller is established, without depriving you of the protections your country’s law gives consumers. If we disagree, <a href="'.$u('contact').'">write to us</a> first: we look for a solution with you before any proceedings.</p>'
            ),
        ],
        'refunds' => [
            $t('Remboursements', 'Refunds'),
            $t('Quand un achat sur geniuspress.site est remboursé, et comment le demander.', 'When a purchase on geniuspress.site is refunded, and how to ask.'),
            $t('Quand un achat est remboursé, et comment le demander.', 'When a purchase is refunded, and how to ask.'),
            $t(
                '<h2>Toujours remboursé en entier</h2><ul><li>Un achat que nous n’avons pas pu livrer.</li><li>Une commande payée deux fois : le second paiement.</li><li>Un paiement arrivé après l’annulation de la commande, si vous ne souhaitez plus l’achat.</li></ul>'
                .'<h2>Sur demande, dans les 14 jours</h2><p>Vous changez d’avis ? Écrivez-nous dans les 14 jours qui suivent le paiement de votre première période d’un site hébergé, d’un hébergement web, d’adresses e-mail ou de stockage : nous remboursons cette période, et le service s’arrête. Récupérez d’abord votre contenu.</p><p>Crédits IA : la part non utilisée est remboursée dans le même délai.</p>'
                .'<h2>Non remboursable</h2><ul><li>Un nom de domaine enregistré, renouvelé ou transféré : le registre ne rend pas l’argent. Il reste à vous jusqu’à son échéance.</li><li>Un modèle de site déjà installé.</li><li>Un renouvellement, ou une période commencée depuis plus de 14 jours.</li><li>Un service suspendu pour un usage interdit par les <a href="'.$u('terms').'">conditions générales</a>.</li></ul><p>Si la loi de votre pays vous donne un droit plus large, c’est lui qui s’applique.</p>'
                .'<h2>Comment demander</h2><p><a href="'.$u('contact').'">Écrivez-nous</a> depuis l’adresse e-mail de votre compte, avec le numéro de la commande. L’argent est renvoyé par le moyen de paiement utilisé quand c’est possible, sinon par un autre convenu avec vous, dans les 14 jours qui suivent notre accord. Vous êtes prévenu par e-mail, et l’avoir est joint si une facture avait été émise.</p>',
                '<h2>Always refunded in full</h2><ul><li>A purchase we could not deliver.</li><li>An order paid twice: the second payment.</li><li>A payment that arrived after the order was canceled, if you no longer want the purchase.</li></ul>'
                .'<h2>On request, within 14 days</h2><p>Changed your mind? Write to us within 14 days of paying for your first period of a hosted website, web hosting, email addresses or storage: we refund that period and the service stops. Retrieve your content first.</p><p>AI credits: the unused part is refunded within the same period.</p>'
                .'<h2>Not refundable</h2><ul><li>A domain name that has been registered, renewed or transferred: the registry does not return the money. It stays yours until it expires.</li><li>A website template already installed.</li><li>A renewal, or a period that started more than 14 days ago.</li><li>A service suspended for a use forbidden by the <a href="'.$u('terms').'">terms of service</a>.</li></ul><p>If the law of your country gives you a broader right, that right applies.</p>'
                .'<h2>How to ask</h2><p><a href="'.$u('contact').'">Write to us</a> from your account’s email address, with the order number. The money is returned through the payment method you used when possible, otherwise through another one agreed with you, within 14 days of our approval. You are notified by email, with a credit note attached if an invoice had been issued.</p>'
            ),
        ],
        'legal' => [
            $t('Mentions légales', 'Legal notice'),
            $t('Éditeur et responsable du site geniuspress.site.', 'Publisher of the website geniuspress.site.'),
            $t('Qui publie ce site et comment nous joindre.', 'Who publishes this website and how to reach us.'),
            $t(
                '<h2>Éditeur du site</h2>'.$seller
                .'<h2>Nous écrire</h2><p>Par la page <a href="'.$u('contact').'">Contact</a>, aussi pour signaler un contenu illégal sur un site que nous hébergeons : donnez son adresse exacte et la raison.</p>'
                .'<h2>Prestataires techniques</h2><p>Ils sont nommés dans la <a href="'.$u('privacy').'">politique de confidentialité</a>.</p>'
                .'<h2>Propriété intellectuelle</h2><p>Le logiciel GeniusPress est publié sous licence AGPL-3.0. Le nom et le logo suivent les règles de la page <a href="'.$u('doc-brand').'">Marque et logo</a>.</p>',
                '<h2>Website publisher</h2>'.$seller
                .'<h2>Contact</h2><p>Through the <a href="'.$u('contact').'">Contact</a> page, including to report illegal content on a website we host: give its exact address and the reason.</p>'
                .'<h2>Technical providers</h2><p>They are named in the <a href="'.$u('privacy').'">privacy policy</a>.</p>'
                .'<h2>Intellectual property</h2><p>The GeniusPress software is published under the AGPL-3.0 license. The name and logo follow the rules on the <a href="'.$u('doc-brand').'">Brand and logo</a> page.</p>'
            ),
        ],
    ];
};
