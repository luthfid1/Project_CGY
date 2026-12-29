<?php
/**
 * Base Model dengan koneksi PDO & helper umum
 */
abstract class BaseModel
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getPdo(): PDO
    {
        return $this->db;
    }
}
