<?php
declare(strict_types=1);

namespace App\Controllers;

use Flight;

class AuthController
{
    private const PASSWORD_MIN = 8;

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
        $data     = Flight::request()->data;
        $nom      = trim((string) ($data->nom ?? ''));
        $email    = mb_strtolower(trim((string) ($data->email ?? '')));
        $password = (string) ($data->password ?? '');
        $confirm  = (string) ($data->password_confirm ?? '');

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
        } elseif (Flight::user()->emailExists($email)) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if (mb_strlen($password) < self::PASSWORD_MIN) {
            $errors['password'] = 'Le mot de passe doit contenir au moins ' . self::PASSWORD_MIN . ' caractères.';
        } elseif ($password !== $confirm) {
            $errors['password_confirm'] = 'Les mots de passe ne correspondent pas.';
        }

        if ($errors) {
            Flight::response()->status(422);
            // La saisie est conservée (sauf les mots de passe).
            Flight::render('auth/register.php', [
                'errors' => $errors,
                'old'    => ['nom' => $nom, 'email' => $email],
                'csrf_token' => $this->csrfToken(),
            ]);
            return;
        }

        Flight::user()->create($nom, $email, $password);

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Compte créé. Vous pouvez vous connecter.'];
        Flight::redirect('/login');
    }


    public function showLogin(): void
    {
        Flight::render('auth/login.php', [
            'error' => null,
            'old' => [],
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    public function login(): void
    {
        $data     = Flight::request()->data;
        $email    = mb_strtolower(trim((string) ($data->email ?? '')));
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

        $user = Flight::user()->authenticate($email, $password);

        if ($user === null) {
            // Message générique : on ne dit pas si l'e-mail existe.
            Flight::response()->status(401);
            Flight::render('auth/login.php', [
                'error' => 'Identifiants incorrects.',
                'old'   => ['email' => $email],
                'csrf_token' => $this->csrfToken(),
            ]);
            return;
        }

        // Contre la fixation de session.
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        $_SESSION['user_id']       = (int) $user['id'];
        $_SESSION['role']          = $user['role'];   // lu en base, jamais envoyé par le client
        $_SESSION['last_activity'] = time();           // sert à l'expiration (middleware)

        Flight::redirect('/');
    }

    // ---------- Déconnexion ----------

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

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }

        session_destroy();
        Flight::redirect('/login');
    }

    private function csrfToken(): string
    {
        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    private function hasValidCsrfToken($submittedToken): bool
    {
        return is_string($submittedToken)
            && isset($_SESSION['csrf_token'])
            && is_string($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $submittedToken);
    }
}