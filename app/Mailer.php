<?php
// app/Mailer.php -- envoi REEL des e-mails par SMTP (PHPMailer, dossier app/mailer/)
// Les identifiants viennent de .env (fichier local, ignore par git) ;
// config/mail.php reste accepte s'il contient de vraies valeurs.
// Si la config est absente ou incomplete, on retourne false proprement (pas de mail() simule).

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

require_once __DIR__ . '/Env.php';
require_once __DIR__ . '/mailer/Exception.php';
require_once __DIR__ . '/mailer/PHPMailer.php';
require_once __DIR__ . '/mailer/SMTP.php';

class Mailer
{
    // Lit .env en priorite (MAIL_*), sinon config/mail.php ; null si absent ou incomplet.
    private static function configuration(): ?array
    {
        $username = Env::get('MAIL_USERNAME');
        $password = Env::get('MAIL_PASSWORD');
        if ($username !== '' && $password !== '') {
            return [
                'host'       => Env::get('MAIL_HOST', 'smtp.gmail.com'),
                'port'       => (int) Env::get('MAIL_PORT', '587'),
                'encryption' => Env::get('MAIL_ENCRYPTION', 'tls'),
                'username'   => $username,
                'password'   => $password,
                'from_email' => Env::get('MAIL_FROM_EMAIL', $username),
                'from_name'  => Env::get('MAIL_FROM_NAME', 'MyHome Meubles & Décoration'),
                'timeout'    => (int) Env::get('MAIL_TIMEOUT', '15'),
            ];
        }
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
