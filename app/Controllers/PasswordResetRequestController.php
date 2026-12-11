<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\PasswordResetToken;
use App\Models\PasswordResetAttempt;
use App\Models\User;
use App\Utils\Config;
use App\Utils\PasswordResetMailer;
use flight\Engine;
use flight\Session;

class PasswordResetRequestController
{
    private const GENERIC_MESSAGE = 'Si un compte correspond à cette adresse, un lien de réinitialisation sera envoyé.';

    /** @var Engine */
    private $app;

    /** @var Session */
    private $session;

    /** @var User */
    private $user;

    /** @var PasswordResetToken */
    private $tokens;

    /** @var PasswordResetAttempt */
    private $rateLimiter;

    /** @var PasswordResetMailer */
    private $mailer;

    /** @var Config */
    private $config;

    public function __construct(
        Engine $app,
        Session $session,
        User $user,
        PasswordResetToken $tokens,
        PasswordResetAttempt $rateLimiter,
        PasswordResetMailer $mailer,
        Config $config
    ) {
        $this->app = $app;
        $this->session = $session;
        $this->user = $user;
        $this->tokens = $tokens;
        $this->rateLimiter = $rateLimiter;
        $this->mailer = $mailer;
        $this->config = $config;
    }

    public function show(): void
    {
        $this->render(null, '');
    }

    public function request(): void
    {
        $request = $this->app->request();
        $data = $request->data;
        $email = mb_substr(mb_strtolower(trim((string) ($data->email ?? ''))), 0, 254);
        $submittedCsrf = $data->csrf_token ?? null;
        $storedCsrf = $this->session->get('csrf_token');
        if (!is_string($submittedCsrf) || !is_string($storedCsrf) || !hash_equals($storedCsrf, $submittedCsrf)) {
            $this->app->response()->status(403);
            $this->render('Votre session a expiré. Rechargez la page et réessayez.', $email);
            return;
        }

        if (!$this->rateLimiter->allowRequest($email, (string) $request->ip)) {
            $this->render(null, $email, self::GENERIC_MESSAGE);
            return;
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            $userId = $this->user->activeIdByEmail($email);
            if ($userId !== null) {
                $token = $this->tokens->issueForUser($userId);
                $resetUrl = $this->resetUrl($token);
                if ($resetUrl === null || !$this->mailer->send($email, $resetUrl)) {
                    $this->tokens->revoke($token);
                }
            }
        }

        $this->render(null, $email, self::GENERIC_MESSAGE);
    }

    private function resetUrl(string $token): ?string
    {
        $publicUrl = rtrim(trim((string) $this->config->get('app.public_url', '')), '/');
        $parts = parse_url($publicUrl);
        if (!is_array($parts)
            || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            || !isset($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])) {
            return null;
        }

        return $publicUrl . $this->config->baseUrl() . 'reset-password?token=' . rawurlencode($token);
    }

    private function render(?string $error, string $email, ?string $success = null): void
    {
        $this->app->render('auth/forgot-password.php', [
            'error' => $error,
            'success' => $success,
            'old' => ['email' => $email],
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('csrf_token');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }

        return $token;
    }
}
