<?php
declare(strict_types=1);

/**
 * Tache 3 — Contrat commun aux fournisseurs de notification.
 * Permet de remplacer SMTP ou l'API SMS sans toucher au service métier.
 */
interface NotificationChannelInterface
{
    /** Nom logique du canal : « email » ou « sms ». */
    public function name(): string;

    /**
     * Envoie un message. Retourne true en cas d'acceptation par le fournisseur.
     *
     * @throws Throwable lorsque le fournisseur est indisponible ou refuse le message.
     */
    public function send(string $recipient, string $subject, string $message): bool;
}
