<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property int         $id
 * @property string      $titre
 * @property string|null $description
 * @property int         $id_statut
 * @property string|null $echeance
 * @property int         $proprietaire_id
 * @property string      $priority
 * @property string|null $deleted_at
 */
class Task extends ActiveRecord
{
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'tasks');
    }
}
