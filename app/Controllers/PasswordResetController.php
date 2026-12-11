<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\PasswordResetToken;
use flight\Engine;
use flight\Session;

class PasswordResetController
{
    private const PASSWORD_MIN = 8;

    /** @var Engine */
    private $app;

    /** @var Session */
    private $session;

    /** @var PasswordResetToken */
    private $tokens;

    public function __construct(Engine $app, Session $session, PasswordResetToken $tokens)
    {
        $this->app = $app;
        $this->session = $session;
        $this->tokens = $tokens;
    }

    public function show(): void
    {
        $token = (string) ($this->app->request()->query->token ?? '');
        $this->renderState($token, $this->tokens->inspect($token));
    }

    public function update(): void
    {
        $data = $this->app->request()->data;
        $submittedCsrf = $data->csrf_token ?? null;
        $storedCsrf = $this->session->get('csrf_token');
        if (!is_string($submittedCsrf) || !is_string($storedCsrf) || !hash_equals($storedCsrf, $submittedCsrf)) {
            $this->app->response()->status(403);
            $this->app->render('auth/reset-password.php', [
                'error' => 'Votre session a expiré. Rechargez la page et réessayez.',
                'token' => '',
                'csrf_token' => $this->csrfToken(),
                'can_reset' => false,
            ]);
            return;
        }

        $token = (string) ($data->token ?? '');
        $status = $this->tokens->inspect($token);
        if ($status !== PasswordResetToken::VALID) {
            $this->renderState($token, $status);
            return;
        }

        $password = (string) ($data->password ?? '');
        $confirmation = (string) ($data->password_confirm ?? '');
        if (mb_strlen($password) < self::PASSWORD_MIN) {
            $this->renderState($token, PasswordResetToken::VALID, 'Le mot de passe doit contenir au moins 8 caractères.', 422);
            return;
        }
        if ($password !== $confirmation) {
            $this->renderState($token, PasswordResetToken::VALID, 'Les mots de passe ne correspondent pas.', 422);
            return;
        }

        $result = $this->tokens->resetPassword($token, $password);
        if ($result !== PasswordResetToken::VALID) {
            $this->renderState($token, $result);
            return;
        }

        $this->session->regenerate(true);
        $this->session->set('csrf_token', bin2hex(random_bytes(32)));
        $this->session->set('flash', [
            'type' => 'success',
            'message' => 'Votre mot de passe a été réinitialisé. Vous pouvez vous connecter.',
        ]);
        $this->app->redirect('/login');
    }

    private function renderState(string $token, string $state, string $message = '', int $httpStatus = 200): void
    {
        $canReset = $state === PasswordResetToken::VALID;
        if (!$canReset && $message === '') {
            if ($state === PasswordResetToken::EXPIRED) {
                $message = 'Ce lien de réinitialisation a expiré. Il ne permet plus de modifier votre mot de passe. Demandez un nouveau lien.';
                $httpStatus = 410;
            } elseif ($state === PasswordResetToken::USED) {
                $message = 'Ce lien de réinitialisation a déjà été utilisé. Demandez un nouveau lien.';
                $httpStatus = 410;
            } else {
                $message = 'Ce lien de réinitialisation est invalide. Vérifiez le lien ou demandez-en un nouveau.';
                $httpStatus = 400;
            }
        }

        $this->app->response()->status($httpStatus);
        $this->app->render('auth/reset-password.php', [
            'error' => $message,
            'token' => $canReset ? $token : '',
            'csrf_token' => $this->csrfToken(),
            'can_reset' => $canReset,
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
