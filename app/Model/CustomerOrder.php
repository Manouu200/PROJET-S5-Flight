<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/**
 * @property int $id_order
 * @property string $ordered_at
 * @property string|null $delivery_address
 * @property string|null $phone
 * @property float $total_amount
 * @property string $payment_status
 * @property int|null $id_customer
 * @property int $id_status
 */
class CustomerOrder extends ActiveRecord
{
    public function __construct(SimplePdo $databaseConnection)
    {
        parent::__construct($databaseConnection, 'ORDERS', ['primaryKey' => 'id_order']);
    }
}
