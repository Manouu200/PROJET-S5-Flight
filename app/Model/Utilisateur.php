<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/**
 * @property int $id_user
 * @property string $full_name
 * @property string $email
 * @property string $password_hash
 * @property int $is_active
 * @property string $registration_status
 * @property string $created_at
 * @property int $id_role
 */
class Utilisateur extends ActiveRecord
{
    public function __construct(SimplePdo $databaseConnection)
    {
        parent::__construct($databaseConnection, 'USERS', ['primaryKey' => 'id_user']);
    }
}
