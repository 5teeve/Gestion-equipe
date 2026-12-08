<?php
declare(strict_types=1);

namespace App\Models;

use flight\ActiveRecord;
use PDO;

class OrderStatus extends ActiveRecord
{
    /** @var array<string, array{string, class-string, string}> */
    protected array $relations = [
        'orders' => [self::HAS_MANY, Order::class, 'id_statut'],
    ];

    public function __construct(PDO $databaseConnection)
    {
        parent::__construct($databaseConnection, 'statut');
    }
}
