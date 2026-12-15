<?php
declare(strict_types=1);

namespace App\api;

use flight\Engine;

/**
 * Aides pour les réponses JSON de l'API (partie 3 du TP).
 * Injectée dans les contrôleurs d'API : un seul endroit décide du format.
 */
class Reponse
{
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /** @param mixed $data */
    public function ok($data, int $code = 200): void
    {
        $this->app->json($data, $code);
    }

    /** Format d'erreur de la v1 : un simple message. */
    public function erreur(string $message, int $code): void
    {
        $this->app->json(['erreur' => $message], $code);
    }

    /** @param mixed $data */
    public function cree($data, string $location): void
    {
        $this->app->response()->header('Location', $location);
        $this->app->json($data, 201);
    }

    public function sansContenu(): void
    {
        $this->app->response()->clearBody();
        $this->app->response()->status(204);
    }
}
