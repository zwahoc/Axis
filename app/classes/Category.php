<?php

namespace App\Classes;

use PDO;
use PDOException;

class Category
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Get all categories
     * @return array
     */
    public function getAll(): array
    {
        try {
            $stmt = $this->db->prepare("SELECT CategoryID, Name FROM Category ORDER BY Name");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Category::getAll error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get category by id
     * @param int $id
     * @return array|null
     */
    public function getById(int $id): ?array
    {
        try {
            $stmt = $this->db->prepare("SELECT CategoryID, Name FROM Category WHERE CategoryID = :id LIMIT 1");
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('Category::getById error: ' . $e->getMessage());
            return null;
        }
    }
}
