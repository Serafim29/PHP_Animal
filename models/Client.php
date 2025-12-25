<?php

require_once __DIR__ . "/../database/db.php";

class Client {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
        $this->db = $this->db->getPDO();
    }
    

    public function getOrCreateClient($name, $email) {
        try {

            $stmt = $this->db->prepare("SELECT id FROM clients WHERE email = ?");
            $stmt->execute([$email]);
            $client = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($client) {

                $updateStmt = $this->db->prepare("UPDATE clients SET name = ? WHERE id = ?");
                $updateStmt->execute([$name, $client['id']]);
                return $client['id'];
            }
            

            $stmt = $this->db->prepare("INSERT INTO clients (name, email) VALUES (?, ?)");
            $stmt->execute([$name, $email]);
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new Exception("Error managing client: " . $e->getMessage());
        }
    }
    

    public function getAllClients() {
        try {
            $stmt = $this->db->prepare("SELECT * FROM clients ORDER BY name ASC");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error fetching clients: " . $e->getMessage());
        }
    }
    
    public function getClientById($id) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM clients WHERE id = ?");
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error fetching client: " . $e->getMessage());
        }
    }
}






