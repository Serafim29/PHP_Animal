<?php
declare(strict_types=1);
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../public/login.php');
    exit;
}

require_once '../controllers/veterinary.controller.php';
require_once '../models/appointment.model.php';
require_once '../models/Client.php';
require_once '../models/Animal.php';
require_once '../models/Request.php';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $current_photo = isset($_POST['current_photo']) ? $_POST['current_photo'] : '';

    if($id <= 0) {
        $_SESSION['errors'] = ['Invalid appointment ID'];
        header('Location: ../edit.php?id=' . $id);
        exit;
    }

    $appointmentModel = new AppointmentModel();
    $existingAppointment = $appointmentModel->getAppointmentById($id);
    
    if(!$existingAppointment || is_string($existingAppointment)) {
        $_SESSION['errors'] = ['Appointment not found'];
        header('Location: ../appointments.php');
        exit;
    }

    $old_owner_email = $existingAppointment['owner_email'];
    $old_owner_name = $existingAppointment['owner_name'];
    $old_pet_name = $existingAppointment['pet_name'];
    $old_pet_species = $existingAppointment['pet_species'];
    $old_appointment_date = $existingAppointment['appointment_date'];
    $old_problem_description = $existingAppointment['problem_description'];

    $pet_name = sanitizeInput($_POST['pet_name'] ?? '');
    $pet_species = sanitizeInput($_POST['pet_species'] ?? '');
    $pet_breed = sanitizeInput($_POST['pet_breed'] ?? '');
    $pet_age = sanitizeInput($_POST['pet_age'] ?? '');
    $pet_weight = sanitizeInput($_POST['pet_weight'] ?? '');
    $appointment_date = sanitizeInput($_POST['appointment_date'] ?? '');
    $owner_name = sanitizeInput($_POST['owner_name'] ?? '');
    $owner_email = sanitizeInput($_POST['owner_email'] ?? '');
    $problem_description = sanitizeInput($_POST['problem_description'] ?? '');
    $pet_photo = $_FILES['pet_photo'] ?? [];

    $errors = [];

    $errors = array_merge($errors, validatePetName($pet_name));
    $errors = array_merge($errors, validateSpecies($pet_species));
    $errors = array_merge($errors, validateAge($pet_age));
    $errors = array_merge($errors, validateWeight($pet_weight));
    $errors = array_merge($errors, validateAppointmentDate($appointment_date));
    $errors = array_merge($errors, validateOwnerName($owner_name));
    $errors = array_merge($errors, validateOwnerEmail($owner_email));
    $errors = array_merge($errors, validateProblemDescription($problem_description));
    
    $pet_photo_filename = $current_photo;
    
    if(isset($pet_photo['error']) && $pet_photo['error'] === UPLOAD_ERR_OK) {
        $photoValidation = validatePetPhoto($pet_photo, $pet_name);
        if(is_array($photoValidation)) {
            $errors = array_merge($errors, $photoValidation);
        } else {
            $pet_photo_filename = $photoValidation;
            if(!empty($current_photo) && file_exists('../uploads/' . $current_photo)) {
                unlink('../uploads/' . $current_photo);
            }
        }
    }

    if(empty($errors)) {
        try {
            $db = new Database();
            $pdo = $db->getPDO();

            $findOldClientStmt = $pdo->prepare("SELECT id FROM clients WHERE email = ? LIMIT 1");
            $findOldClientStmt->execute([$old_owner_email]);
            $oldClient = $findOldClientStmt->fetch(PDO::FETCH_ASSOC);
            
            $clientId = null;
            if($oldClient) {

                $updateClientStmt = $pdo->prepare("UPDATE clients SET name = ?, email = ? WHERE id = ?");
                $updateClientStmt->execute([$owner_name, $owner_email, $oldClient['id']]);
                $clientId = $oldClient['id'];
            } else {

                $clientModel = new Client();
                $clientId = $clientModel->getOrCreateClient($owner_name, $owner_email);
            }


            $findOldAnimalStmt = $pdo->prepare("SELECT id FROM animals WHERE client_id = ? AND name = ? AND species = ? LIMIT 1");
            $findOldAnimalStmt->execute([$clientId, $old_pet_name, $old_pet_species]);
            $oldAnimal = $findOldAnimalStmt->fetch(PDO::FETCH_ASSOC);
            
            $animalId = null;
            if($oldAnimal) {

                $updateAnimalStmt = $pdo->prepare("UPDATE animals SET name = ?, species = ?, breed = ?, age = ?, weight = ?, photo = ? WHERE id = ?");
                $updateAnimalStmt->execute([$pet_name, $pet_species, $pet_breed, $pet_age, $pet_weight, $pet_photo_filename, $oldAnimal['id']]);
                $animalId = $oldAnimal['id'];
            } else {

                $animalModel = new Animal();
                $animalId = $animalModel->getOrCreateAnimal($clientId, $pet_name, $pet_species, $pet_breed, $pet_age, $pet_weight, $pet_photo_filename);
            }


            $requestModel = new Request();
            $findOldRequestStmt = $pdo->prepare("
                SELECT r.id FROM requests r
                WHERE r.client_id = ? AND r.animal_id = ? AND r.appointment_date = ?
                LIMIT 1
            ");
            $findOldRequestStmt->execute([$clientId, $animalId, $old_appointment_date]);
            $oldRequest = $findOldRequestStmt->fetch(PDO::FETCH_ASSOC);
            
            if($oldRequest) {

                $requestModel->updateRequest($oldRequest['id'], $clientId, $animalId, $appointment_date, $problem_description);
            } else {

                $findRequestByDescStmt = $pdo->prepare("
                    SELECT r.id FROM requests r
                    WHERE r.client_id = ? AND r.animal_id = ? AND r.problem_description = ?
                    LIMIT 1
                ");
                $findRequestByDescStmt->execute([$clientId, $animalId, $old_problem_description]);
                $requestByDesc = $findRequestByDescStmt->fetch(PDO::FETCH_ASSOC);
                
                if($requestByDesc) {

                    $requestModel->updateRequest($requestByDesc['id'], $clientId, $animalId, $appointment_date, $problem_description);
                }

            }

            $result = $appointmentModel->updateAppointment(
                $id,
                $owner_name,
                $owner_email,
                $pet_name,
                $pet_species,
                $pet_breed,
                $pet_age,
                $pet_weight,
                $appointment_date,
                $problem_description,
                $pet_photo_filename
            );
            
            if($result > 0) {
                $_SESSION['success'] = "Appointment updated successfully for " . $pet_name . "!";
                header('Location: ../appointments.php');
                exit;
            } else {
                $_SESSION['errors'] = ['Failed to update appointment'];
                header('Location: ../edit.php?id=' . $id);
                exit;
            }
        } catch (Exception $e) {
            $_SESSION['errors'] = ['An error occurred while updating the appointment. Please try again.'];
            error_log("Error in update.handler.php: " . $e->getMessage());
            header('Location: ../edit.php?id=' . $id);
            exit;
        }
    } else {
        $_SESSION['errors'] = $errors;
        header('Location: ../edit.php?id=' . $id);
        exit;
    }
} else {
    header('Location: ../appointments.php');
    exit;
}

