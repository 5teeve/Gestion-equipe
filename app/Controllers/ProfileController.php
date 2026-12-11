<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\User;
use App\Utils\EmailVerificationMailer;
use flight\Engine;
use flight\Session;

class ProfileController
{
    private $app;
    private $session;
    private $user;

    private $mailer;

    public function __construct(Engine $app, Session $session, User $user, EmailVerificationMailer $mailer)
    {
        $this->app = $app;
        $this->session = $session;
        $this->user = $user;
        $this->mailer = $mailer;
    }

    public function show(): void
    {
        $this->render([], []);
    }

    public function update(): void
    {
        $data = $this->app->request()->data;
        $userId = (int) $this->session->get('user_id');
        $current = $this->user->findById($userId);
        $nom = trim((string) ($data->nom ?? ''));
        $email = mb_strtolower(trim((string) ($data->email ?? '')));
        $ancien = (string) ($data->ancien_mot_de_passe ?? '');
        $nouveau = (string) ($data->nouveau_mot_de_passe ?? '');
        $errors = [];
        $status = 422;

        if (!$this->validCsrf($data->csrf_token ?? null)) {
            $errors['form'] = 'Votre session a expiré. Veuillez réessayer.';
            $status = 403;
        } elseif ($current === null) {
            $this->session->clear()->regenerate(true);
            $this->app->redirect('/login');
            return;
        } else {
            if ($nom === '' || mb_strlen($nom) > 255) {
                $errors['nom'] = 'Le nom est obligatoire (255 caractères maximum).';
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Adresse e-mail invalide.';
            } elseif ($email !== (string) $current['email'] && $this->user->emailExists($email, $userId)) {
                $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
            }
            if ($nouveau !== '' && mb_strlen($nouveau) < 8) {
                $errors['nouveau_mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères.';
            } elseif ($nouveau !== '' && $ancien === '') {
                $errors['ancien_mot_de_passe'] = 'Saisissez votre mot de passe actuel pour le modifier.';
            }

            if (!$errors && $nouveau !== '' && !$this->user->changePasswordForUser($userId, $ancien, $nouveau)) {
                $errors['ancien_mot_de_passe'] = 'Le mot de passe actuel est incorrect.';
            }

            if (!$errors && !$this->user->updateName($userId, $nom)) {
                $errors['form'] = 'Les modifications n’ont pas pu être enregistrées.';
            }
            if (!$errors && $email !== (string) $current['email']) {
                $verification = $this->user->issueEmailVerification($userId, $email);
                if ($verification !== null) {
                    $this->mailer->send($verification['email'], $verification['token']);
                }
            }
        }

        if ($errors) {
            $this->app->response()->status($status);
            $this->render($errors, ['nom' => $nom, 'email' => $email]);
            return;
        }

        $this->session->set('flash', $email !== (string) $current['email'] ? 'Profil mis à jour. Confirmez la nouvelle adresse e-mail avant son activation.' : 'Profil mis à jour.');
        $this->app->redirect('/profile');
    }

    private function render(array $errors, array $old): void
    {
        $user = $this->user->findById((int) $this->session->get('user_id'));
        if ($user === null) {
            $this->session->clear()->regenerate(true);
            $this->app->redirect('/login');
            return;
        }
        $flash = $this->session->get('flash');
        $this->session->delete('flash');
        $this->app->render('auth/profile.php', [
            'user' => $user,
            'errors' => $errors,
            'old' => $old,
            'flash' => is_string($flash) ? $flash : '',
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

    private function validCsrf($submitted): bool
    {
        $stored = $this->session->get('csrf_token');
        return is_string($submitted) && is_string($stored) && hash_equals($stored, $submitted);
    }
}
