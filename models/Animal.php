<?php

require_once __DIR__ . "/../database/db.php";

class Animal {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
        $this->db = $this->db->getPDO();
    }

    public function getOrCreateAnimal($clientId, $name, $species, $breed, $age, $weight, $photo = null) {
        try {
            // First, try to find existing animal for this client
            $stmt = $this->db->prepare("SELECT id FROM animals WHERE client_id = ? AND name = ? AND species = ?");
            $stmt->execute([$clientId, $name, $species]);
            $animal = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($animal) {
                // Update animal details
                $updateStmt = $this->db->prepare("UPDATE animals SET breed = ?, age = ?, weight = ?, photo = ? WHERE id = ?");
                $updateStmt->execute([$breed, $age, $weight, $photo, $animal['id']]);
                return $animal['id'];
            }
            
            // Create new animal
            $stmt = $this->db->prepare("INSERT INTO animals (client_id, name, species, breed, age, weight, photo) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$clientId, $name, $species, $breed, $age, $weight, $photo]);
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new Exception("Error managing animal: " . $e->getMessage());
        }
    }
    

    public function getAllAnimals() {
        try {
            $stmt = $this->db->prepare("
                SELECT a.*, c.name AS owner_name, c.email AS owner_email 
                FROM animals a 
                INNER JOIN clients c ON a.client_id = c.id 
                ORDER BY a.created_at DESC
            ");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error fetching animals: " . $e->getMessage());
        }
    }
    

    public function getAnimalById($id) {
        try {
            $stmt = $this->db->prepare("
                SELECT a.*, c.name AS owner_name, c.email AS owner_email 
                FROM animals a 
                INNER JOIN clients c ON a.client_id = c.id 
                WHERE a.id = ?
            ");
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error fetching animal: " . $e->getMessage());
        }
    }
    

    public function getAnimalsByClientId($clientId) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM animals WHERE client_id = ? ORDER BY name ASC");
            $stmt->execute([$clientId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error fetching animals: " . $e->getMessage());
        }
    }
}






