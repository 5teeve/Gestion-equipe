<?php
declare(strict_types=1);

namespace App\Utils;

use flight\Session;

/**
 * Token CSRF centralisé.
 * Remplace csrfToken() / hasValidCsrfToken() / validCsrf() dupliqués dans les contrôleurs.
 */
class Csrf
{
    public function __construct(private Session $session)
    {
    }

    public function token(): string
    {
        $token = $this->session->get('csrf_token');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }
        return $token;
    }

    /** @param mixed $submitted */
    public function isValid($submitted): bool
    {
        $stored = $this->session->get('csrf_token');
        return is_string($submitted)
            && is_string($stored)
            && hash_equals($stored, $submitted);
    }
}
