<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\LoginAttempt;
use App\Models\User;
use App\Utils\EmailVerificationMailer;
use Flight;
use flight\Session;

class AuthController
{
    private const PASSWORD_MIN = 8;

    /** @var Session */
    private $session;

    /** @var User */
    private $user;

    /** @var LoginAttempt */
    private $loginAttempt;

    /** @var EmailVerificationMailer */
    private $mailer;

    public function __construct(Session $session, User $user, LoginAttempt $loginAttempt, EmailVerificationMailer $mailer)
    {
        $this->session = $session;
        $this->user = $user;
        $this->loginAttempt = $loginAttempt;
        $this->mailer = $mailer;
    }

    public function forgotPassword(): void
    {
        $data = Flight::request()->data;
        $email = mb_strtolower(trim((string) ($data->email ?? '')));

        if (!$this->hasValidCsrfToken($data->csrf_token ?? null)) {
            Flight::response()->status(403);
            Flight::render('auth/forgot-password.php', [
                'error' => 'Votre session a expiré. Veuillez réessayer.',
                'old' => ['email' => $email],
                'csrf_token' => $this->csrfToken(),
            ]);
            return;
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $user = $this->user->findForPasswordReset($email);
            if ($user !== null) {
                $reset = $this->user->issuePasswordReset((int) $user['id']);
                if ($reset !== null) {
                    $this->mailer->sendPasswordReset($reset['email'], $reset['token']);
                }
            }
        }

        Flight::render('auth/forgot-password.php', [
            'errors' => [],
            'old' => [],
            'success' => 'Si cette adresse correspond à un compte, un lien de réinitialisation sera envoyé.',
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    public function showForgotPassword(): void
    {
        Flight::render('auth/forgot-password.php', [
            'errors' => [],
            'old' => [],
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    public function showResetPassword(): void
    {
        $token = (string) (Flight::request()->query->token ?? '');
        Flight::render('auth/reset-password.php', [
            'token' => $token,
            'valid' => $token !== '' && $this->user->isPasswordResetTokenValid($token),
            'error' => null,
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    public function resetPassword(): void
    {
        $data = Flight::request()->data;
        $token = (string) ($data->token ?? '');
        $password = (string) ($data->password ?? '');
        $confirmation = (string) ($data->password_confirm ?? '');
        $error = null;

        if (!$this->hasValidCsrfToken($data->csrf_token ?? null)) {
            Flight::response()->status(403);
            $error = 'Votre session a expiré. Veuillez réessayer.';
        } elseif (mb_strlen($password) < self::PASSWORD_MIN) {
            Flight::response()->status(422);
            $error = 'Le mot de passe doit contenir au moins ' . self::PASSWORD_MIN . ' caractères.';
        } elseif ($password !== $confirmation) {
            Flight::response()->status(422);
            $error = 'Les mots de passe ne correspondent pas.';
        } elseif (!$this->user->resetPassword($token, $password)) {
            Flight::response()->status(422);
            $error = 'Ce lien est invalide ou expiré. Demandez une nouvelle réinitialisation.';
        }

        if ($error !== null) {
            Flight::render('auth/reset-password.php', [
                'token' => $token,
                'valid' => $this->user->isPasswordResetTokenValid($token),
                'error' => $error,
                'csrf_token' => $this->csrfToken(),
            ]);
            return;
        }

        $this->session->set('flash', [
            'type' => 'success',
            'message' => 'Votre mot de passe a été réinitialisé. Vous pouvez vous connecter.',
        ]);
        Flight::redirect('/login');
    }

    public function showRegister(): void
    {
        Flight::render('auth/register.php', [
            'errors' => [],
            'old' => [],
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    public function register(): void
    {
        $data = Flight::request()->data;
        $nom = trim((string) ($data->nom ?? ''));
        $email = mb_strtolower(trim((string) ($data->email ?? '')));
        $password = (string) ($data->password ?? '');
        $confirm = (string) ($data->password_confirm ?? '');

        if (!$this->hasValidCsrfToken($data->csrf_token ?? null)) {
            Flight::response()->status(403);
            Flight::render('auth/register.php', [
                'errors' => ['form' => 'Votre session a expiré. Veuillez réessayer.'],
                'old' => ['nom' => $nom, 'email' => $email],
                'csrf_token' => $this->csrfToken(),
            ]);
            return;
        }

        $errors = [];

        if ($nom === '' || mb_strlen($nom) > 255) {
            $errors['nom'] = 'Le nom est obligatoire (255 caractères maximum).';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Adresse e-mail invalide.';
        } elseif ($this->user->emailExists($email)) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if (mb_strlen($password) < self::PASSWORD_MIN) {
            $errors['password'] = 'Le mot de passe doit contenir au moins ' . self::PASSWORD_MIN . ' caractères.';
        } elseif ($password !== $confirm) {
            $errors['password_confirm'] = 'Les mots de passe ne correspondent pas.';
        }

        if ($errors) {
            Flight::response()->status(422);
            Flight::render('auth/register.php', [
                'errors' => $errors,
                'old' => ['nom' => $nom, 'email' => $email],
                'csrf_token' => $this->csrfToken(),
            ]);
            return;
        }

        $userId = $this->user->create($nom, $email, $password);
        $verification = $this->user->issueEmailVerification($userId);
        if ($verification !== null) {
            $this->mailer->send($verification['email'], $verification['token']);
        }

        $this->session->set('flash', [
            'type' => 'success',
            'message' => 'Compte créé. Consultez votre boîte e-mail pour vérifier votre adresse avant de vous connecter.',
        ]);
        Flight::redirect('/login');
    }


    public function showLogin(): void
    {
        $flash = $this->session->get('flash');
        $this->session->delete('flash');

        Flight::render('auth/login.php', [
            'error' => null,
            'old' => [],
            'flash' => is_array($flash) ? $flash : [],
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    public function verifyEmail(): void
    {
        $token = (string) (Flight::request()->query->token ?? '');
        $verified = $token !== '' && $this->user->verifyEmail($token);
        Flight::render('auth/email-verification.php', [
            'message' => $verified ? 'Adresse e-mail vérifiée. Vous pouvez vous connecter.' : 'Ce lien est invalide ou expiré. Demandez un nouveau lien.',
            'verified' => $verified,
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    public function resendVerification(): void
    {
        $data = Flight::request()->data;
        $email = mb_strtolower(trim((string) ($data->email ?? '')));
        if (!$this->hasValidCsrfToken($data->csrf_token ?? null)) {
            Flight::response()->status(403);
            Flight::render('auth/email-verification.php', ['message' => 'Votre session a expiré. Veuillez réessayer.', 'verified' => false, 'csrf_token' => $this->csrfToken()]);
            return;
        }
        $user = filter_var($email, FILTER_VALIDATE_EMAIL) ? $this->user->findForVerification($email) : null;
        if ($user !== null && empty($user['email_verified_at'])) {
            $verification = $this->user->issueEmailVerification((int) $user['id']);
            if ($verification !== null) {
                $this->mailer->send($verification['email'], $verification['token']);
            }
        }
        Flight::render('auth/email-verification.php', [
            'message' => 'Si cette adresse correspond à un compte non vérifié, un nouveau lien sera envoyé. Vérifiez aussi vos courriers indésirables.',
            'verified' => false,
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    public function login(): void
    {
        $data = Flight::request()->data;
        $email = mb_strtolower(trim((string) ($data->email ?? '')));
        $password = (string) ($data->password ?? '');

        if (!$this->hasValidCsrfToken($data->csrf_token ?? null)) {
            Flight::response()->status(403);
            Flight::render('auth/login.php', [
                'error' => 'Votre session a expiré. Veuillez réessayer.',
                'old' => ['email' => $email],
                'csrf_token' => $this->csrfToken(),
            ]);
            return;
        }

        $ip = (string) Flight::request()->ip;
        if ($this->loginAttempt->isBlocked($email, $ip)) {
            $this->loginAttempt->recordFailure($email, $ip);
            Flight::response()->status(429);
            Flight::render('auth/login.php', [
                'error' => 'Trop de tentatives de connexion. Réessayez dans 15 minutes.',
                'old' => ['email' => $email],
                'csrf_token' => $this->csrfToken(),
            ]);
            return;
        }

        $user = $this->user->authenticate($email, $password);

        if ($user === null) {
            $this->loginAttempt->recordFailure($email, $ip);
            Flight::response()->status(401);
            Flight::render('auth/login.php', [
                'error' => 'Identifiants incorrects.',
                'old' => ['email' => $email],
                'csrf_token' => $this->csrfToken(),
            ]);
            return;
        }

        $this->loginAttempt->clear($email, $ip);
        $this->session->regenerate(true);
        $this->session->set('csrf_token', bin2hex(random_bytes(32)));
        $this->session->set('user_id', (int) $user['id']);
        $this->session->set('role', $user['role']);
        $this->session->set('last_activity', time());
        $this->session->set('flash', ['type' => 'success', 'message' => 'Connexion réussie.']);

        Flight::redirect('/');
    }


    public function logout(): void
    {
        if (!$this->hasValidCsrfToken(Flight::request()->data->csrf_token ?? null)) {
            Flight::response()->status(403);
            Flight::render('auth/login.php', [
                'error' => 'Votre session a expiré. Veuillez réessayer.',
                'old' => [],
                'csrf_token' => $this->csrfToken(),
            ]);
            return;
        }

        $this->session->clear()->regenerate(true);
        $this->session->set('flash', ['type' => 'success', 'message' => 'Vous êtes déconnecté.']);
        Flight::redirect('/login');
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

    /** @param mixed $submittedToken */
    private function hasValidCsrfToken($submittedToken): bool
    {
        $storedToken = $this->session->get('csrf_token');

        return is_string($submittedToken)
            && is_string($storedToken)
            && hash_equals($storedToken, $submittedToken);
    }
}
