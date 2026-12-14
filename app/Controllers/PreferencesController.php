<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\UserPreference;
use flight\Engine;
use flight\Session;

class PreferencesController
{
    private Engine $app;
    private Session $session;
    private UserPreference $preferences;

    public function __construct(Engine $app, Session $session, UserPreference $preferences)
    {
        $this->app = $app;
        $this->session = $session;
        $this->preferences = $preferences;
    }

    public function show(): void
    {
        $this->render([], []);
    }

    public function update(): void
    {
        $data = $this->app->request()->data;
        $language = (string) ($data->language ?? '');
        $old = ['language' => $language];
        $errors = [];
        $csrfIsValid = $this->validCsrf($data->csrf_token ?? null);

        if (!$csrfIsValid) {
            $this->app->response()->status(403);
            $errors['form'] = 'Votre session a expiré. Veuillez réessayer.';
        } elseif (!in_array($language, ['fr', 'en'], true)) {
            $errors['language'] = 'Choisissez le français ou l’anglais.';
        } else {
            $userId = (int) $this->session->get('user_id');
            if ($userId < 1 || !$this->preferences->saveForUser($userId, $language)) {
                $errors['form'] = 'Le choix de langue n’a pas pu être enregistré.';
            }
        }

        if ($errors) {
            if ($csrfIsValid) {
                $this->app->response()->status(422);
            }
            $this->render($errors, $old);
            return;
        }

        $this->session->set('flash', 'Choix de langue enregistré. Les libellés restent en français.');
        $this->app->redirect('/preferences');
    }

    /** @param array<string, string> $errors
     *  @param array<string, mixed> $old
     */
    private function render(array $errors, array $old): void
    {
        $userId = (int) $this->session->get('user_id');
        if ($userId < 1) {
            $this->app->redirect('/login');
            return;
        }

        $flash = $this->session->get('flash');
        $this->session->delete('flash');
        $csrfToken = $this->csrfToken();
        $this->app->render('preferences.php', [
            'language' => $this->preferences->findForUser($userId),
            'old' => $old,
            'errors' => $errors,
            'flash' => is_string($flash) ? $flash : '',
            'csrf_token' => $csrfToken,
            'nav_user_id' => $userId,
            'nav_role' => (string) $this->session->get('role', ''),
            'nav_current' => 'preferences',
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

    /** @param mixed $submitted */
    private function validCsrf($submitted): bool
    {
        $stored = $this->session->get('csrf_token');
        return is_string($submitted) && is_string($stored) && hash_equals($stored, $submitted);
    }
}
