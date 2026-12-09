<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/**
 * @property int $id_status
 * @property string $label
 * @property int $sort_order
 */
class OrderStatus extends ActiveRecord
{
    public function __construct(SimplePdo $databaseConnection)
    {
        parent::__construct($databaseConnection, 'ORDER_STATUS', ['primaryKey' => 'id_status']);
    }
}
