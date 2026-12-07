<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;

class TaskController
{
    /** @var Engine<object> */
    private $app;

    /** @var SimplePdo */
    private $db;

    /** @param Engine<object> $app */
    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function index(): void
    {
        $query = $this->app->request()->query;

        $search = $this->queryValue($query, 'q');
        $status = $this->queryValue($query, 'statut');
        $priority = $this->queryValue($query, 'priorite');
        $owner = $this->queryValue($query, 'proprietaire');
        $sort = $this->queryValue($query, 'tri');
        $direction = strtolower($this->queryValue($query, 'direction')) === 'asc' ? 'ASC' : 'DESC';
        $page = max(1, (int) $this->queryValue($query, 'page', '1'));

        $allowedSort = [
            'titre' => 't.titre',
            'statut' => 's.val',
            'priorite' => 't.priority',
            'echeance' => 't.echeance',
            'proprietaire' => 'u.nom',
        ];
        $sortColumn = $allowedSort[$sort] ?? 't.echeance';

        $where = ['t.deleted_at IS NULL'];
        $params = [];

        if ($search !== '') {
            $where[] = '(t.titre LIKE ? OR t.description LIKE ? OR u.nom LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }
        if ($status !== '' && ctype_digit($status)) {
            $where[] = 't.id_statut = ?';
            $params[] = (int) $status;
        }
        if (in_array($priority, ['basse', 'moyenne', 'haute'], true)) {
            $where[] = 't.priority = ?';
            $params[] = $priority;
        }
        if ($owner !== '' && ctype_digit($owner)) {
            $where[] = 't.proprietaire_id = ?';
            $params[] = (int) $owner;
        }

        $whereSql = implode(' AND ', $where);
        $countRows = $this->db->fetchAll(
            'SELECT COUNT(*) AS total
             FROM tasks t
             JOIN statut s ON s.id = t.id_statut
             JOIN users u ON u.id = t.proprietaire_id
             WHERE ' . $whereSql,
            $params
        );
        $total = (int) ($countRows[0]['total'] ?? 0);
        $perPage = 10;
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        $offset = ($page - 1) * $perPage;

        $tasks = $this->db->fetchAll(
            'SELECT t.id, t.titre, t.echeance, t.priority,
                    s.val AS statut, u.nom AS proprietaire
             FROM tasks t
             JOIN statut s ON s.id = t.id_statut
             JOIN users u ON u.id = t.proprietaire_id
             WHERE ' . $whereSql . '
             ORDER BY ' . $sortColumn . ' ' . $direction . ', t.id ASC
             LIMIT ? OFFSET ?',
            array_merge($params, [$perPage, $offset])
        );

        $statuses = $this->db->fetchAll('SELECT id, val FROM statut ORDER BY id ASC');
        $owners = $this->db->fetchAll('SELECT id, nom FROM users ORDER BY nom ASC');

        $filters = [
            'q' => $search,
            'statut' => $status,
            'priorite' => $priority,
            'proprietaire' => $owner,
            'tri' => $sort,
            'direction' => strtolower($direction),
            'page' => (string) $page,
        ];

        $this->app->render('tasks/index', [
            'tasks' => $tasks,
            'statuses' => $statuses,
            'owners' => $owners,
            'filters' => $filters,
            'sort' => $sort,
            'direction' => strtolower($direction),
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'back_query' => http_build_query(array_filter($filters, static function ($value): bool {
                return $value !== '' && $value !== '1';
            })),
        ]);
    }

    /** @param string|int $id */
    public function show($id): void
    {
        $rows = $this->db->fetchAll(
            'SELECT t.id, t.titre, t.description, t.echeance, t.priority,
                    s.val AS statut, u.nom AS proprietaire
             FROM tasks t
             JOIN statut s ON s.id = t.id_statut
             JOIN users u ON u.id = t.proprietaire_id
             WHERE t.id = ? AND t.deleted_at IS NULL',
            [(int) $id]
        );

        if (count($rows) === 0) {
            $this->app->halt(404, 'Tâche introuvable');
            return;
        }

        $query = $this->app->request()->query;
        $backQuery = $this->queryValue($query, 'retour');

        $this->app->render('tasks/show', [
            'task' => $rows[0],
            'back_query' => $backQuery,
        ]);
    }

    /** @param mixed $query */
    private function queryValue($query, string $key, string $default = ''): string
    {
        if (is_array($query) && array_key_exists($key, $query)) {
            return trim((string) $query[$key]);
        }
        if (is_object($query) && method_exists($query, 'getData')) {
            $data = $query->getData();
            if (is_array($data) && array_key_exists($key, $data)) {
                return trim((string) $data[$key]);
            }
        }
        if (is_object($query) && method_exists($query, 'offsetExists') && $query->offsetExists($key)) {
            return trim((string) $query[$key]);
        }
        return $default;
    }
}
