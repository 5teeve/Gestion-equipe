<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\User;
use flight\Engine;
use flight\Session;

class TeamHomeController
{
    private $app;
    private $session;
    private $user;

    public function __construct(Engine $app, Session $session, User $user)
    {
        $this->app = $app;
        $this->session = $session;
        $this->user = $user;
    }

    public function index(): void
    {
        $user = $this->user->findById((int) $this->session->get('user_id'));
        if ($user === null) {
            $this->session->clear()->regenerate(true);
            $this->app->redirect('/login');
            return;
        }
        $token = $this->session->get('csrf_token');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }
        $flash = $this->session->get('flash');
        $this->session->delete('flash');
        $this->app->render('home.php', [
            'user' => $user,
            'csrf_token' => $token,
            'flash' => is_array($flash) ? $flash : [],
        ]);
    }
}
