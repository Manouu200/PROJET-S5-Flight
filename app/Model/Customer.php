<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/**
 * @property int $id_customer
 * @property string $full_name
 * @property string|null $phone
 * @property string|null $address
 * @property string $created_at
 */
class Customer extends ActiveRecord
{
    public function __construct(SimplePdo $databaseConnection)
    {
        parent::__construct($databaseConnection, 'CUSTOMER', ['primaryKey' => 'id_customer']);
    }
}
