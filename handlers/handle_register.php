<?php
session_start();
$_SESSION['errors'] = ['Registration is disabled. Please use the account created in the database.'];
header('Location: ../public/login.php');
exit;

