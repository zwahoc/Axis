<?php
namespace App\Classes;

use App\Classes\Database;
use PDO;
use PDOException;

class Banner
{
    private $db;

    public function __construct()
    {
        // Get PDO instance directly
        $this->db = Database::getInstance();
    }

    /**
     * Get all banners ordered by display_order
     */
    public function getAll()
    {
        $sql = "SELECT * FROM Banners ORDER BY display_order ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get banner by ID
     */
    public function getById($id)
    {
        $sql = "SELECT * FROM Banners WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Create new banner
     */
    public function create($data)
    {
        $sql = "INSERT INTO Banners (title, description, image, button_text, button_link, display_order) 
                VALUES (:title, :description, :image, :button_text, :button_link, :display_order)";

        $stmt = $this->db->prepare($sql);

        $stmt->bindValue(':title', $data['title']);
        $stmt->bindValue(':description', $data['description']);
        $stmt->bindValue(':image', $data['image'], PDO::PARAM_LOB); // Important for BLOB
        $stmt->bindValue(':button_text', $data['button_text']);
        $stmt->bindValue(':button_link', $data['button_link']);
        $stmt->bindValue(':display_order', $data['display_order'], PDO::PARAM_INT);

        if ($stmt->execute()) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Update banner
     */
    public function update($id, $data)
    {
        // Build query dynamically based on provided data
        $fields = [];
        $params = [];

        if (isset($data['title'])) {
            $fields[] = "title = :title";
            $params[':title'] = $data['title'];
        }
        if (isset($data['description'])) {
            $fields[] = "description = :description";
            $params[':description'] = $data['description'];
        }
        if (isset($data['image'])) {
            $fields[] = "image = :image";
            $params[':image'] = $data['image'];
        }
        if (isset($data['button_text'])) {
            $fields[] = "button_text = :button_text";
            $params[':button_text'] = $data['button_text'];
        }
        if (isset($data['button_link'])) {
            $fields[] = "button_link = :button_link";
            $params[':button_link'] = $data['button_link'];
        }
        if (isset($data['display_order'])) {
            $fields[] = "display_order = :display_order";
            $params[':display_order'] = $data['display_order'];
        }

        if (empty($fields)) {
            return true; // Nothing to update
        }

        $sql = "UPDATE Banners SET " . implode(', ', $fields) . " WHERE id = :id";
        $params[':id'] = $id;

        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            if ($key === ':image') {
                $stmt->bindValue($key, $value, PDO::PARAM_LOB);
            } elseif ($key === ':display_order' || $key === ':id') {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $value);
            }
        }

        if ($stmt->execute()) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Delete banner
     */
    public function delete($id)
    {
        $sql = "DELETE FROM Banners WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        if ($stmt->execute()) {
            return true;
        } else {
            return false;
        }
    }
}
