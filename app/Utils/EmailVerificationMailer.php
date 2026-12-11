<?php
declare(strict_types=1);

namespace App\Utils;

class EmailVerificationMailer
{
    /** @var Config */
    private $config;

    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    public function send(string $email, string $token): bool
    {
        return $this->deliver(
            $email,
            'Vérifiez votre adresse e-mail',
            'verify-email',
            $token,
            "Confirmez votre adresse e-mail avec ce lien (valable 24 heures) :"
        );
    }

    public function sendPasswordReset(string $email, string $token): bool
    {
        return $this->deliver(
            $email,
            'Réinitialisez votre mot de passe',
            'reset-password',
            $token,
            'Choisissez un nouveau mot de passe avec ce lien (valable une heure) :'
        );
    }

    private function deliver(string $email, string $subject, string $path, string $token, string $instruction): bool
    {
        $configuredUrl = (string) $this->config->get('app.base_url', '');
        if ($this->config->isDebug() && !filter_var($configuredUrl, FILTER_VALIDATE_URL)) {
            $configuredUrl = 'http://localhost:8000/';
        }
        $baseUrl = rtrim($configuredUrl, '/') . '/';
        if (!filter_var($baseUrl, FILTER_VALIDATE_URL)) {
            return false;
        }
        $link = $baseUrl . $path . '?token=' . rawurlencode($token);
        $message = "Bonjour,\n\n" . $instruction . "\n" . $link . "\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez ce message.";

        if ($this->config->isDebug()) {
            $directory = dirname(__DIR__) . '/log';
            if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
                return false;
            }
            return file_put_contents($directory . '/email-' . $path . '.log', date(DATE_ATOM) . ' ' . $email . ' ' . $link . PHP_EOL, FILE_APPEND | LOCK_EX) !== false;
        }

        $from = (string) $this->config->get('mail.from', 'no-reply@localhost');
        return mail($email, $subject, $message, "From: " . $from . "\r\nContent-Type: text/plain; charset=UTF-8");
    }
}
