<?php
declare(strict_types=1);

namespace App\Models;

use flight\ActiveRecord;
use PDO;

class AuditLog extends ActiveRecord
{
    public function __construct(PDO $databaseConnection)
    {
        parent::__construct($databaseConnection, 'audit_log');
    }
}
