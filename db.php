<?php
// Simple database connection helper

$db_host = 'localhost';
$db_user = 'root';
$db_pass = ''; // TODO: set your MySQL password if any
$db_name = 'smart_clinic';

$mysqli = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($mysqli->connect_errno) {
    die('Failed to connect to MySQL: ' . $mysqli->connect_error);
}

// Ensure UTF-8
$mysqli->set_charset('utf8mb4');

