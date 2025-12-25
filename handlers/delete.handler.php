<?php
declare(strict_types=1);
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../public/login.php');
    exit;
}

require_once '../models/appointment.model.php';
require_once '../models/Request.php';
require_once '../database/db.php';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if($id <= 0) {
        $_SESSION['errors'] = ['Invalid appointment ID'];
        header('Location: ../appointments.php');
        exit;
    }

    $appointmentModel = new AppointmentModel();
    $appointment = $appointmentModel->getAppointmentById($id);
    
    if(!$appointment || is_string($appointment)) {
        $_SESSION['errors'] = ['Appointment not found'];
        header('Location: ../appointments.php');
        exit;
    }

    try {
        $db = new Database();
        $pdo = $db->getPDO();

        $owner_email = $appointment['owner_email'];
        $owner_name = $appointment['owner_name'];
        $pet_name = $appointment['pet_name'];
        $pet_species = $appointment['pet_species'];
        $appointment_date = $appointment['appointment_date'];
        $problem_description = $appointment['problem_description'];

        if(!empty($appointment['pet_photo'])) {
            $photo_path = '../uploads/' . $appointment['pet_photo'];
            if(file_exists($photo_path)) {
                unlink($photo_path);
            }
        }

        $requestModel = new Request();
        $findRequestStmt = $pdo->prepare("
            SELECT r.id FROM requests r
            INNER JOIN clients c ON r.client_id = c.id
            INNER JOIN animals a ON r.animal_id = a.id
            WHERE c.email = ? AND a.name = ? AND a.species = ? 
            AND r.appointment_date = ? AND r.problem_description = ?
            LIMIT 1
        ");
        $findRequestStmt->execute([$owner_email, $pet_name, $pet_species, $appointment_date, $problem_description]);
        $request = $findRequestStmt->fetch(PDO::FETCH_ASSOC);
        
        if($request) {
            $requestModel->deleteRequest($request['id']);
        } else {

            $findClientStmt = $pdo->prepare("SELECT id FROM clients WHERE email = ? LIMIT 1");
            $findClientStmt->execute([$owner_email]);
            $client = $findClientStmt->fetch(PDO::FETCH_ASSOC);
            
            if($client) {
                $findAnimalStmt = $pdo->prepare("SELECT id FROM animals WHERE client_id = ? AND name = ? AND species = ? LIMIT 1");
                $findAnimalStmt->execute([$client['id'], $pet_name, $pet_species]);
                $animal = $findAnimalStmt->fetch(PDO::FETCH_ASSOC);
                
                if($animal) {
                    $findRequestStmt2 = $pdo->prepare("SELECT id FROM requests WHERE client_id = ? AND animal_id = ? AND appointment_date = ? LIMIT 1");
                    $findRequestStmt2->execute([$client['id'], $animal['id'], $appointment_date]);
                    $request2 = $findRequestStmt2->fetch(PDO::FETCH_ASSOC);
                    
                    if($request2) {
                        $requestModel->deleteRequest($request2['id']);
                    }
                }
            }
        }

        $result = $appointmentModel->deleteAppointment($id);
        
        if($result > 0) {
            $_SESSION['success'] = "Appointment deleted successfully!";
        } else {
            $_SESSION['errors'] = ['Failed to delete appointment'];
        }
    } catch (Exception $e) {
        $_SESSION['errors'] = ['An error occurred while deleting the appointment. Please try again.'];
        error_log("Error in delete.handler.php: " . $e->getMessage());
    }
    
    header('Location: ../appointments.php');
    exit;
} else {
    header('Location: ../appointments.php');
    exit;
}

