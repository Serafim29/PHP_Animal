<?php
declare(strict_types=1);
session_start();

require_once '../controllers/veterinary.controller.php';
require_once '../models/Client.php';
require_once '../models/Animal.php';
require_once '../models/Request.php';
require_once '../models/appointment.model.php';

if($_SERVER['REQUEST_METHOD'] === 'POST') {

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
    

    $photoValidation = validatePetPhoto($pet_photo, $pet_name);
    $pet_photo_filename = "";
    if(is_array($photoValidation)) {
        $errors = array_merge($errors, $photoValidation);
    } else {
        $pet_photo_filename = $photoValidation;
    }

    if(empty($errors)) {
        try {
            $clientModel = new Client();
            $clientId = $clientModel->getOrCreateClient($owner_name, $owner_email);
            
            $animalModel = new Animal();
            $animalId = $animalModel->getOrCreateAnimal($clientId, $pet_name, $pet_species, $pet_breed, $pet_age, $pet_weight, $pet_photo_filename);
            
            $requestModel = new Request();
            $requestModel->createRequest($clientId, $animalId, $appointment_date, $problem_description);
            
            $appointmentModel = new AppointmentModel();
            $result = $appointmentModel->createAppointment(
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
            
            if (is_string($result) && strpos($result, 'Error') !== false) {
                error_log("Error creating appointment: " . $result);
            }
            
            $_SESSION['success'] = "Appointment scheduled successfully for " . $pet_name . "! We will contact you at " . $owner_email . " to confirm.";
            header('Location: ../index.php');
            exit;
        } catch (Exception $e) {
            $_SESSION['errors'] = ['An error occurred while processing your request. Please try again.'];
            error_log("Error in veterinary.handler.php: " . $e->getMessage());
            header('Location: ../index.php');
            exit;
        }
    } else {
        $_SESSION['errors'] = $errors;
        header('Location: ../index.php');
        exit;
    }
}