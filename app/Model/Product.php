<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/**
 * @property int $id_product
 * @property string $name
 * @property string|null $description
 * @property float $price
 * @property string|null $image
 * @property int $is_available
 * @property int|null $id_category
 */
class Product extends ActiveRecord
{
    public function __construct(SimplePdo $databaseConnection)
    {
        parent::__construct($databaseConnection, 'PRODUCT', ['primaryKey' => 'id_product']);
    }
}
