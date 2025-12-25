<?php

require_once __DIR__ . "/../database/db.php";

class Request {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
        $this->db = $this->db->getPDO();
    }
    

    public function createRequest($clientId, $animalId, $appointmentDate, $problemDescription, $status = 'pending') {
        try {
            $stmt = $this->db->prepare("INSERT INTO requests (client_id, animal_id, appointment_date, problem_description, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$clientId, $animalId, $appointmentDate, $problemDescription, $status]);
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new Exception("Error creating request: " . $e->getMessage());
        }
    }
    

    public function getAllRequests() {
        try {
            $stmt = $this->db->prepare("
                SELECT r.*, 
                    c.name AS owner_name, 
                    c.email AS owner_email,
                    a.name AS pet_name,
                    a.species AS pet_species,
                    a.breed AS pet_breed,
                    a.age AS pet_age,
                    a.weight AS pet_weight,
                    a.photo AS pet_photo
                FROM requests r
                INNER JOIN clients c ON r.client_id = c.id
                INNER JOIN animals a ON r.animal_id = a.id
                ORDER BY r.appointment_date DESC, r.created_at DESC
            ");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error fetching requests: " . $e->getMessage());
        }
    }
    

    public function getRequestById($id) {
        try {
            $stmt = $this->db->prepare("
                SELECT r.*, 
                    c.name AS owner_name, 
                    c.email AS owner_email,
                    a.name AS pet_name,
                    a.species AS pet_species,
                    a.breed AS pet_breed,
                    a.age AS pet_age,
                    a.weight AS pet_weight,
                    a.photo AS pet_photo
                FROM requests r
                INNER JOIN clients c ON r.client_id = c.id
                INNER JOIN animals a ON r.animal_id = a.id
                WHERE r.id = ?
            ");
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error fetching request: " . $e->getMessage());
        }
    }
    

    public function updateRequest($id, $clientId, $animalId, $appointmentDate, $problemDescription, $status = null) {
        try {
            if ($status !== null) {
                $stmt = $this->db->prepare("UPDATE requests SET client_id = ?, animal_id = ?, appointment_date = ?, problem_description = ?, status = ? WHERE id = ?");
                $stmt->execute([$clientId, $animalId, $appointmentDate, $problemDescription, $status, $id]);
            } else {
                $stmt = $this->db->prepare("UPDATE requests SET client_id = ?, animal_id = ?, appointment_date = ?, problem_description = ? WHERE id = ?");
                $stmt->execute([$clientId, $animalId, $appointmentDate, $problemDescription, $id]);
            }
            return $stmt->rowCount();
        } catch (PDOException $e) {
            throw new Exception("Error updating request: " . $e->getMessage());
        }
    }

    public function deleteRequest($id) {
        try {
            $stmt = $this->db->prepare("DELETE FROM requests WHERE id = ?");
            $stmt->execute([$id]);
            return $stmt->rowCount();
        } catch (PDOException $e) {
            throw new Exception("Error deleting request: " . $e->getMessage());
        }
    }
}






