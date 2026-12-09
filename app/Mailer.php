<?php
// app/Mailer.php -- envoi REEL des e-mails par SMTP (PHPMailer, dossier app/mailer/)
// Les identifiants viennent de config/mail.php (fichier local, ignore par git).
// Si la config est absente ou incomplete, on retourne false proprement (pas de mail() simule).

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

require_once __DIR__ . '/mailer/Exception.php';
require_once __DIR__ . '/mailer/PHPMailer.php';
require_once __DIR__ . '/mailer/SMTP.php';

class Mailer
{
    // Lit config/mail.php ; null si absent ou pas encore rempli (placeholders VOTRE_...)
    private static function configuration(): ?array
    {
        $fichier = __DIR__ . '/../config/mail.php';
        if (!file_exists($fichier)) {
            return null;
        }
        $cfg = require $fichier;
        if (!is_array($cfg) || empty($cfg['username']) || empty($cfg['password'])
            || strpos($cfg['password'], 'VOTRE_') === 0
            || strpos($cfg['username'], 'VOTRE_') === 0) {
            return null;
        }
        return $cfg;
    }

    public static function smtpConfigure(): bool
    {
        return self::configuration() !== null;
    }

    // E-mail de confirmation envoye au client quand l'admin valide sa commande.
    // Retourne true seulement si le serveur SMTP a accepte le message.
    public static function envoyerConfirmation(
        string $emailClient,
        string $nomClient,
        int $idCommande,
        string $total,
        string $dateLivraison
    ): bool {
        $cfg = self::configuration();
        if ($cfg === null) {
            return false;
        }

        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = $cfg['host'];
            $mail->SMTPAuth   = true;
            $mail->Username   = $cfg['username'];
            $mail->Password   = $cfg['password'];
            $mail->SMTPSecure = ($cfg['encryption'] === 'ssl')
                ? PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = (int) $cfg['port'];
            $mail->Timeout    = (int) ($cfg['timeout'] ?? 10);
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom($cfg['from_email'], $cfg['from_name']);
            $mail->addAddress($emailClient, $nomClient);
            $mail->Subject = 'MyHome - Votre commande #' . $idCommande . ' est validée';
            $mail->Body = "Bonjour " . $nomClient . ",\n\n"
                . "Votre commande #" . $idCommande . " (total : " . $total . " DT) est validée.\n"
                . "Livraison prévue le " . $dateLivraison . ".\n\n"
                . "Merci de votre confiance !\nMyHome Meubles & Décoration";

            return $mail->send();
        } catch (MailException $e) {
            return false; // identifiants refuses, serveur injoignable... : on signale, on ne casse pas la validation
        }
    }
}
