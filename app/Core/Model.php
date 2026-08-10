<?php
namespace App\Core;

use PDO;

/**
 * Base Model - gives every Model access to the shared PDO connection.
 */
abstract class Model
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }
}
