<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\AuditLog;
use DateTimeImmutable;
use flight\Engine;

class AdminAuditLogController
{
    /** @var Engine */
    private $app;

    /** @var AuditLog */
    private $auditLog;

    public function __construct(Engine $app, AuditLog $auditLog)
    {
        $this->app = $app;
        $this->auditLog = $auditLog;
    }

    public function index(): void
    {
        $query = $this->app->request()->query;
        $action = trim((string) ($query->action ?? ''));
        $rawUserId = filter_var($query->user_id ?? null, FILTER_VALIDATE_INT);
        $userId = is_int($rawUserId) && $rawUserId > 0 ? $rawUserId : null;
        $dateFromInput = trim((string) ($query->date_from ?? ''));
        $dateToInput = trim((string) ($query->date_to ?? ''));
        $dateFrom = $this->validDate($dateFromInput);
        $dateTo = $this->validDate($dateToInput);
        $dateError = '';

        if (($dateFromInput !== '' && $dateFrom === '') || ($dateToInput !== '' && $dateTo === '')) {
            $dateError = 'Une date saisie est invalide. Utilisez le format AAAA-MM-JJ.';
            $dateFrom = '';
            $dateTo = '';
        } elseif ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            $dateError = 'La date de début doit précéder ou égaler la date de fin.';
            $dateFrom = '';
            $dateTo = '';
        }

        $page = max(1, (int) ($query->page ?? 1));
        $perPage = 20;
        $dateToExclusive = $dateTo === ''
            ? ''
            : (new DateTimeImmutable($dateTo))->modify('+1 day')->format('Y-m-d');
        $result = $this->auditLog->paginate($page, $perPage, $action, $userId, $dateFrom, $dateToExclusive);
        $pages = max(1, (int) ceil($result['total'] / $perPage));
        if ($page > $pages) {
            $page = $pages;
            $result = $this->auditLog->paginate($page, $perPage, $action, $userId, $dateFrom, $dateToExclusive);
        }

        $this->app->render('admin/journal.php', [
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'pages' => $pages,
            'action' => $action,
            'user_id' => $userId,
            'date_from' => $dateFromInput,
            'date_to' => $dateToInput,
            'date_error' => $dateError,
            'actions' => $this->auditLog->actions(),
            'users' => $this->auditLog->users(),
        ]);
    }

    private function validDate(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if ($date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value) {
            return '';
        }

        return $date->format('Y-m-d');
    }
}
