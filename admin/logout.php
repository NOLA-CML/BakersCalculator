<?php
require_once '../includes/bootstrap.php';

// Initialize authentication
$auth = new RecipeAuth();

// Logout user
$auth->logoutEditor();

// Redirect to main page
header('Location: ../index.php?logged_out=1');
exit;
?>