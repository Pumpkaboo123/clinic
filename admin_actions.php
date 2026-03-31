<?php
session_start();
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_dashboard.php');
    exit;
}

$type = $_POST['type'] ?? '';
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$action = $_POST['action'] ?? '';

$allowedTypes = ['doctor', 'patient'];
$allowedActions = ['delete'];

if ($id <= 0 || !in_array($type, $allowedTypes, true) || !in_array($action, $allowedActions, true)) {
    $_SESSION['flash'] = 'Invalid action.';
    header('Location: admin_dashboard.php');
    exit;
}

// Helper to run a delete statement silently
function deleteWhere(mysqli $db, string $sql, int $id): bool {
    $stmt = $db->prepare($sql);
    if (!$stmt) return false;
    $stmt->bind_param('i', $id);
    $result = $stmt->execute();
    $stmt->close();
    return $result;
}

$ok = false;

if ($type === 'doctor') {
    // Remove all child rows that reference this doctor before deleting the doctor
    deleteWhere($mysqli, "DELETE FROM chat_messages WHERE doctor_id = ?", $id);
    deleteWhere($mysqli, "DELETE FROM appointments WHERE doctor_id = ?", $id);
    deleteWhere($mysqli, "DELETE FROM doctor_availability WHERE doctor_id = ?", $id);
    $ok = deleteWhere($mysqli, "DELETE FROM doctors WHERE id = ?", $id);
} else {
    // Remove all child rows that reference this patient before deleting the patient
    deleteWhere($mysqli, "DELETE FROM chat_messages WHERE patient_id = ?", $id);
    deleteWhere($mysqli, "DELETE FROM appointments WHERE patient_id = ?", $id);
    $ok = deleteWhere($mysqli, "DELETE FROM patients WHERE id = ?", $id);
}

if ($ok) {
    $_SESSION['flash'] = ucfirst($type) . ' and all related records removed.';
} else {
    $_SESSION['flash'] = 'Database error while deleting.';
}

header('Location: admin_dashboard.php');
exit;

