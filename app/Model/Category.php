<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/**
 * @property int $id_category
 * @property string $name
 * @property string|null $description
 */
class Category extends ActiveRecord
{
    public function __construct(SimplePdo $databaseConnection)
    {
        parent::__construct($databaseConnection, 'CATEGORY', ['primaryKey' => 'id_category']);
    }
}
