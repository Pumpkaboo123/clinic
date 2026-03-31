<?php
session_start();
require_once __DIR__ . '/db.php';

header('Content-Type: application/json');

$isPatient = isset($_SESSION['patient_id']);
$isDoctor  = isset($_SESSION['doctor_id']);

if (!$isPatient && !$isDoctor) {
    http_response_code(403);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

$action = $_REQUEST['action'] ?? 'fetch';
$patientId = (int)($_REQUEST['patient_id'] ?? 0);
$doctorId = (int)($_REQUEST['doctor_id'] ?? 0);

if (!$patientId || !$doctorId) {
    http_response_code(400);
    echo json_encode([]);
    exit;
}

// Ensure the session user is part of this conversation
if ($isPatient && $_SESSION['patient_id'] !== $patientId) {
    http_response_code(403);
    echo json_encode(['error' => 'Not allowed']);
    exit;
}
if ($isDoctor && $_SESSION['doctor_id'] !== $doctorId) {
    http_response_code(403);
    echo json_encode(['error' => 'Not allowed']);
    exit;
}

if ($action === 'fetch') {
    $stmt = $mysqli->prepare("
        SELECT sender, message, created_at
        FROM chat_messages
        WHERE patient_id = ? AND doctor_id = ?
        ORDER BY created_at ASC, id ASC
        LIMIT 100
    ");
    if ($stmt) {
        $stmt->bind_param('ii', $patientId, $doctorId);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        $stmt->close();
        echo json_encode($rows);
    } else {
        echo json_encode([]);
    }
    exit;
}

if ($action === 'send' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = trim($_POST['message'] ?? '');
    if ($message === '') {
        echo json_encode(['ok' => false]);
        exit;
    }

    $sender = $isPatient ? 'patient' : 'doctor';
    $stmt = $mysqli->prepare('INSERT INTO chat_messages (doctor_id, patient_id, sender, message) VALUES (?, ?, ?, ?)');
    if ($stmt) {
        $stmt->bind_param('iiss', $doctorId, $patientId, $sender, $message);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['ok' => true]);
    } else {
        echo json_encode(['ok' => false]);
    }
    exit;
}

echo json_encode([]);

