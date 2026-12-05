<?php
declare(strict_types=1);

namespace App\Controllers;

use Flight;

class AuthController
{
    private const PASSWORD_MIN = 8;

    public function showRegister(): void
    {
        Flight::render('auth/register', ['errors' => [], 'old' => []]);
    }

    public function register(): void
    {
        $data     = Flight::request()->data;
        $nom      = trim((string) ($data->nom ?? ''));
        $email    = mb_strtolower(trim((string) ($data->email ?? '')));
        $password = (string) ($data->password ?? '');
        $confirm  = (string) ($data->password_confirm ?? '');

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
            Flight::render('auth/register', [
                'errors' => $errors,
                'old'    => ['nom' => $nom, 'email' => $email],
            ]);
            return;
        }

        Flight::user()->create($nom, $email, $password);

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Compte créé. Vous pouvez vous connecter.'];
        Flight::redirect('/login');
    }

    // ---------- Connexion ----------

    public function showLogin(): void
    {
        Flight::render('auth/login', ['error' => null, 'old' => []]);
    }

    public function login(): void
    {
        $data     = Flight::request()->data;
        $email    = mb_strtolower(trim((string) ($data->email ?? '')));
        $password = (string) ($data->password ?? '');

        $user = Flight::user()->authenticate($email, $password);

        if ($user === null) {
            // Message générique : on ne dit pas si l'e-mail existe.
            Flight::response()->status(401);
            Flight::render('auth/login', [
                'error' => 'Identifiants incorrects.',
                'old'   => ['email' => $email],
            ]);
            return;
        }

        // Contre la fixation de session.
        session_regenerate_id(true);

        $_SESSION['user_id']       = (int) $user['id'];
        $_SESSION['role']          = $user['role'];   // lu en base, jamais envoyé par le client
        $_SESSION['last_activity'] = time();           // sert à l'expiration (middleware)

        Flight::redirect('/');
    }

    // ---------- Déconnexion ----------

    public function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }

        session_destroy();
        Flight::redirect('/login');
    }
}