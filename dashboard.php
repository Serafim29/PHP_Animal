<?php
// Dashboard router used by existing links.
// It simply redirects users to the correct place based on their role.

session_start();

require_once __DIR__ . '/database/db.php';
require_once __DIR__ . '/models/User.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: public/login.php');
    exit;
}

$pdo = (new Database())->getPDO();
$user = User::getUserById($_SESSION['user_id'], $pdo);

if (!$user) {
    session_destroy();
    header('Location: public/login.php');
    exit;
}

// Admins -> dedicated admin dashboard
if (User::isAdmin($user)) {
    header('Location: admin/dashboard.php');
    exit;
}

// Regular users -> profile page
header('Location: public/profile.php');
exit;


