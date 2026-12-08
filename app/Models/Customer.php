<?php
declare(strict_types=1);

namespace App\Models;

use flight\ActiveRecord;
use PDO;

class Customer extends ActiveRecord
{
    /** @var array<string, array{string, class-string, string}> */
    protected array $relations = [
        'orders' => [self::HAS_MANY, Order::class, 'customer_id'],
    ];

    public function __construct(PDO $databaseConnection)
    {
        parent::__construct($databaseConnection, 'customers');
    }
}
