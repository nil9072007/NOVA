<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
Auth::requireAdmin();

require_once 'admin_functions.php';
AdminFunctions::exportUsersToCSV();
?>