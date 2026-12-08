<?php
declare(strict_types=1);

namespace App\Models;

use flight\ActiveRecord;
use PDO;

class Category extends ActiveRecord
{
    /** @var array<string, array{string, class-string, string}> */
    protected array $relations = [
        'products' => [self::HAS_MANY, Product::class, 'category_id'],
    ];

    public function __construct(PDO $databaseConnection)
    {
        parent::__construct($databaseConnection, 'categories');
    }
}
