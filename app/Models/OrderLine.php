<?php
declare(strict_types=1);

namespace App\Models;

use flight\ActiveRecord;
use PDO;


class OrderLine extends ActiveRecord
{
    /** @var array<string, array{string, class-string, string}> */
    protected array $relations = [
        'order' => [self::BELONGS_TO, Order::class, 'order_id'],
        'product' => [self::BELONGS_TO, Product::class, 'product_id'],
    ];

    public function __construct(PDO $databaseConnection)
    {
        parent::__construct($databaseConnection, 'order_lines');
    }
}
