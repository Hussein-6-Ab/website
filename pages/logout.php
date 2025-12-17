<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/database/db_config.php';

$auth = new Auth($conn);
$auth->logout();
?>