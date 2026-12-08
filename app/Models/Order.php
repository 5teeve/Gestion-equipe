<?php
declare(strict_types=1);

namespace App\Models;

use flight\ActiveRecord;
use PDO;


class Order extends ActiveRecord
{
    /** @var array<string, array{string, class-string, string}> */
    protected array $relations = [
        'lines' => [self::HAS_MANY, OrderLine::class, 'order_id'],
        'customer' => [self::BELONGS_TO, Customer::class, 'customer_id'],
        'status' => [self::BELONGS_TO, OrderStatus::class, 'id_statut'],
    ];

    public function __construct(PDO $databaseConnection)
    {
        parent::__construct($databaseConnection, 'orders');
    }
}
