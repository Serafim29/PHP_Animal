<?php
session_start();

require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/../models/User.php';

$pdo = (new Database())->getPDO();

try {
    $admin = User::getFirstAdmin($pdo);

    if (!$admin) {
        $adminId = User::createUser('admin', 'admin@clinic.com', 'admin123', $pdo, 'admin');
        $admin = User::getUserById($adminId, $pdo);
    }

    $_SESSION['user_id'] = $admin['id'];
    $_SESSION['user_role'] = $admin['role'] ?? 'admin';

    header('Location: ../admin/dashboard.php');
    exit;
} catch (Exception $e) {
    $_SESSION['errors'] = ['Unable to log in as admin. Please ensure the users table has a role column.'];
    header('Location: ../public/login.php');
    exit;
}

