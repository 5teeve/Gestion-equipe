<?php
declare(strict_types=1);

namespace App\Utils;

class PasswordResetMailer
{
    /** @var Config */
    private $config;

    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    public function send(string $recipient, string $resetUrl): bool
    {
        $from = trim((string) $this->config->get('mail.from', ''));
        if (filter_var($recipient, FILTER_VALIDATE_EMAIL) === false
            || filter_var($from, FILTER_VALIDATE_EMAIL) === false
            || filter_var($resetUrl, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $subject = 'Réinitialisation du mot de passe';
        $body = "Bonjour,\n\n"
            . "Pour choisir un nouveau mot de passe, ouvrez ce lien :\n"
            . $resetUrl . "\n\n"
            . "Ce lien expire dans une heure. Si vous n’avez pas demandé cette réinitialisation, ignorez ce message.\n";
        $headers = 'From: ' . $from . "\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . 'Content-Transfer-Encoding: 8bit';

        try {
            return @mail($recipient, $subject, $body, $headers);
        } catch (\Throwable $error) {
            return false;
        }
    }
}
