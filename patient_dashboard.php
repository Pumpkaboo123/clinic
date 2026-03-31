<?php
session_start();
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['patient_id'])) {
    header('Location: patient_login.php');
    exit;
}

$patientId = (int)$_SESSION['patient_id'];
$patientName = $_SESSION['patient_name'] ?? 'Patient';

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$error = '';

// Load hospitals and specialties
$hospitals = [];
$res = $mysqli->query("SELECT id, name FROM hospitals WHERE location = 'Wayanad' ORDER BY name");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $hospitals[] = $row;
    }
    $res->close();
}

$specialties = [];
$res2 = $mysqli->query("SELECT id, name FROM doctor_specialties ORDER BY name");
if ($res2) {
    while ($row = $res2->fetch_assoc()) {
        $specialties[] = $row;
    }
    $res2->close();
}

$selectedHospital = (int)($_GET['hospital_id'] ?? 0);
$selectedSpecialty = (int)($_GET['specialty_id'] ?? 0);

// Handle booking form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'book') {
    $doctorId = (int)($_POST['doctor_id'] ?? 0);
    $date = $_POST['date'] ?? '';
    $time = $_POST['time'] ?? '';
    $hospitalId = (int)($_POST['hospital_id'] ?? 0);

    if (!$doctorId || !$hospitalId || $date === '' || $time === '') {
        $error = 'Please choose date and time.';
    } else {
        $datetime = $date . ' ' . $time . ':00';
        $dayOfWeek = (int)date('w', strtotime($date)); // 0 (Sun) - 6 (Sat)

        $stmt = $mysqli->prepare('SELECT COUNT(*) FROM doctor_availability WHERE doctor_id = ? AND day_of_week = ? AND is_available = 1');
        if ($stmt) {
            $stmt->bind_param('ii', $doctorId, $dayOfWeek);
            $stmt->execute();
            $stmt->bind_result($count);
            $stmt->fetch();
            $stmt->close();

            if ($count == 0) {
                $error = 'This doctor is not available on selected day.';
            } else {
                $ins = $mysqli->prepare('INSERT INTO appointments (patient_id, doctor_id, hospital_id, appointment_datetime) VALUES (?, ?, ?, ?)');
                if ($ins) {
                    $ins->bind_param('iiis', $patientId, $doctorId, $hospitalId, $datetime);
                    if ($ins->execute()) {
                        $_SESSION['flash'] = 'Appointment requested successfully!';
                        header('Location: patient_dashboard.php');
                        exit;
                    } else {
                        $error = 'Could not create appointment. Please try again.';
                    }
                    $ins->close();
                } else {
                    $error = 'Server error. Please try again.';
                }
            }
        } else {
            $error = 'Server error. Please try again.';
        }
    }
}

// Load doctors according to selected hospital and specialty
$doctors = [];
if ($selectedHospital && $selectedSpecialty) {
    $stmt = $mysqli->prepare("
        SELECT d.id, d.name, s.name AS specialty_name, h.name AS hospital_name,
               GROUP_CONCAT(da.day_of_week ORDER BY da.day_of_week) AS days
        FROM doctors d
        JOIN doctor_specialties s ON d.specialty_id = s.id
        JOIN hospitals h ON d.hospital_id = h.id
        LEFT JOIN doctor_availability da ON da.doctor_id = d.id AND da.is_available = 1
        WHERE d.hospital_id = ? AND d.specialty_id = ?
        GROUP BY d.id, d.name, s.name, h.name
        ORDER BY d.name
    ");
    if ($stmt) {
        $stmt->bind_param('ii', $selectedHospital, $selectedSpecialty);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $doctors[] = $row;
        }
        $stmt->close();
    }
}

// Load existing appointments for this patient
$appointments = [];
$stmtA = $mysqli->prepare("
    SELECT a.id, a.appointment_datetime, a.status,
           d.name AS doctor_name, s.name AS specialty_name, h.name AS hospital_name
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    JOIN doctor_specialties s ON d.specialty_id = s.id
    JOIN hospitals h ON a.hospital_id = h.id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_datetime DESC
");
if ($stmtA) {
    $stmtA->bind_param('i', $patientId);
    $stmtA->execute();
    $resA = $stmtA->get_result();
    while ($row = $resA->fetch_assoc()) {
        $appointments[] = $row;
    }
    $stmtA->close();
}

function dayNamesFromList(?string $list): string {
    if (!$list) return 'No days set';
    $map = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
    $parts = explode(',', $list);
    $names = [];
    foreach ($parts as $p) {
        $i = (int)$p;
        if (isset($map[$i])) $names[] = $map[$i];
    }
    return implode(', ', $names);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Patient Dashboard - Smart Clinic</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        body {
            min-height: 100vh;
            background: radial-gradient(circle at top left, #4f46e5, #0f172a);
            color: #e5e7eb;
            padding: 18px 10px 24px;
        }
        .shell {
            max-width: 1100px;
            margin: 0 auto;
            border-radius: 26px;
            padding: 20px 22px 24px;
            background: rgba(15, 23, 42, 0.9);
            border: 1px solid rgba(148, 163, 184, 0.5);
            box-shadow: 0 24px 80px rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(18px);
            animation: fadeIn 0.5s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 16px;
        }
        .title {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .title h1 { font-size: 22px; }
        .title span { font-size: 13px; color: #9ca3af; }
        .actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .btn {
            padding: 7px 12px;
            border-radius: 999px;
            border: none;
            font-size: 13px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            text-decoration: none;
            transition: transform 0.15s ease, box-shadow 0.15s ease, filter 0.15s ease, background 0.15s ease;
        }
        .btn-primary {
            background: linear-gradient(to right, #22d3ee, #a855f7);
            color: #0f172a;
            box-shadow: 0 10px 35px rgba(129, 140, 248, 0.8);
        }
        .btn-primary:hover {
            transform: translateY(-1px);
            filter: brightness(1.03);
            box-shadow: 0 14px 42px rgba(129, 140, 248, 0.95);
        }
        .btn-ghost {
            background: transparent;
            color: #e5e7eb;
            border: 1px solid rgba(148, 163, 184, 0.7);
        }
        .btn-ghost:hover {
            background: rgba(15, 23, 42, 0.9);
        }
        .grid {
            display: grid;
            grid-template-columns: minmax(0, 1.3fr) minmax(0, 1fr);
            gap: 18px;
        }
        @media (max-width: 900px) {
            .grid { grid-template-columns: minmax(0,1fr); }
        }
        h2 {
            font-size: 16px;
            margin-bottom: 10px;
        }
        .panel {
            border-radius: 18px;
            padding: 12px 12px 14px;
            background: radial-gradient(circle at top left, rgba(56, 189, 248, 0.28), rgba(15, 23, 42, 0.96));
            border: 1px solid rgba(148, 163, 184, 0.7);
        }
        .panel-secondary {
            background: radial-gradient(circle at top, rgba(148, 163, 184, 0.26), rgba(15, 23, 42, 0.96));
        }
        label {
            display: block;
            font-size: 13px;
            margin-bottom: 4px;
        }
        select, input[type="date"], input[type="time"] {
            width: 100%;
            padding: 8px 9px;
            border-radius: 10px;
            border: 1px solid rgba(148, 163, 184, 0.7);
            background: rgba(15, 23, 42, 0.94);
            color: #e5e7eb;
            font-size: 13px;
            outline: none;
            margin-bottom: 8px;
            transition: border-color 0.18s ease, box-shadow 0.18s ease, transform 0.12s ease;
        }
        select:focus, input[type="date"]:focus, input[type="time"]:focus {
            border-color: #38bdf8;
            box-shadow: 0 0 0 1px rgba(56, 189, 248, 0.4);
            transform: translateY(-1px);
        }
        .flex-row {
            display: flex;
            gap: 8px;
        }
        .flex-row > div { flex: 1; }
        .doctor-list {
            margin-top: 8px;
            display: grid;
            grid-template-columns: minmax(0,1fr);
            gap: 8px;
            max-height: 360px;
            overflow: auto;
        }
        .doctor-card {
            border-radius: 14px;
            padding: 10px 11px;
            background: rgba(15, 23, 42, 0.95);
            border: 1px solid rgba(148, 163, 184, 0.7);
            display: flex;
            flex-direction: column;
            gap: 4px;
            transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        }
        .doctor-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.9);
            border-color: #e5e7eb;
        }
        .doctor-header {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 6px;
        }
        .doctor-name { font-weight: 600; font-size: 14px; }
        .doctor-meta { font-size: 11px; color: #9ca3af; }
        .doctor-actions {
            margin-top: 6px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .badge {
            font-size: 11px;
            padding: 3px 7px;
            border-radius: 999px;
            border: 1px solid rgba(148, 163, 184, 0.7);
            background: rgba(15, 23, 42, 0.9);
        }
        .small {
            font-size: 11px;
            color: #9ca3af;
        }
        .list {
            max-height: 360px;
            overflow: auto;
            display: flex;
            flex-direction: column;
            gap: 8px;
            font-size: 12px;
        }
        .list-item {
            padding: 8px 9px;
            border-radius: 12px;
            background: rgba(15, 23, 42, 0.95);
            border: 1px solid rgba(148, 163, 184, 0.7);
            display: flex;
            justify-content: space-between;
            gap: 8px;
            align-items: center;
        }
        .error, .flash {
            margin-bottom: 8px;
            font-size: 12px;
            border-radius: 10px;
            padding: 7px 9px;
        }
        .error {
            color: #fecaca;
            background: rgba(248, 113, 113, 0.16);
            border: 1px solid rgba(248, 113, 113, 0.5);
        }
        .flash {
            color: #bbf7d0;
            background: rgba(34, 197, 94, 0.16);
            border: 1px solid rgba(34, 197, 94, 0.5);
        }
    </style>
</head>
<body>
    <div class="shell">
        <div class="topbar">
            <div class="title">
                <h1>Hello, <?= htmlspecialchars($patientName) ?></h1>
                <span>Choose your hospital, specialist, doctor – then chat and book.</span>
            </div>
            <div class="actions">
                <a href="index.php" class="btn btn-ghost">Home</a>
                <a href="logout.php" class="btn btn-primary">Log out</a>
            </div>
        </div>
        <?php if ($flash): ?>
            <div class="flash"><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="grid">
            <section class="panel">
                <h2>Select hospital & specialist</h2>
                <form method="get">
                    <div class="flex-row">
                        <div>
                            <label for="hospital_id">Hospital (Wayanad)</label>
                            <select id="hospital_id" name="hospital_id">
                                <option value="">Select</option>
                                <?php foreach ($hospitals as $h): ?>
                                    <option value="<?= (int)$h['id'] ?>" <?= $selectedHospital === (int)$h['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($h['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="specialty_id">Doctor specialist</label>
                            <select id="specialty_id" name="specialty_id">
                                <option value="">Select</option>
                                <?php foreach ($specialties as $s): ?>
                                    <option value="<?= (int)$s['id'] ?>" <?= $selectedSpecialty === (int)$s['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($s['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-ghost" style="margin-top:4px;">Show doctors</button>
                </form>

                <div class="doctor-list">
                    <?php if ($selectedHospital && $selectedSpecialty && empty($doctors)): ?>
                        <p class="small" style="margin-top:6px;">No doctors found for this combination yet.</p>
                    <?php endif; ?>
                    <?php foreach ($doctors as $d): ?>
                        <div class="doctor-card">
                            <div class="doctor-header">
                                <div class="doctor-name"><?= htmlspecialchars($d['name']) ?></div>
                                <div class="badge"><?= htmlspecialchars($d['specialty_name']) ?></div>
                            </div>
                            <div class="doctor-meta">
                                <?= htmlspecialchars($d['hospital_name']) ?> · Days: <?= htmlspecialchars(dayNamesFromList($d['days'])) ?>
                            </div>
                            <div class="doctor-actions">
                                <div class="small">
                                    Chat with this doctor or book an appointment on an available day.
                                </div>
                                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                    <a href="chat.php?doctor_id=<?= (int)$d['id'] ?>" class="btn btn-ghost">Chat</a>
                                    <form method="post" style="display:flex;gap:4px;align-items:center;flex-wrap:wrap;">
                                        <input type="hidden" name="action" value="book">
                                        <input type="hidden" name="doctor_id" value="<?= (int)$d['id'] ?>">
                                        <input type="hidden" name="hospital_id" value="<?= $selectedHospital ?>">
                                        <input type="date" name="date" required>
                                        <input type="time" name="time" required>
                                        <button type="submit" class="btn btn-primary" style="padding:6px 10px;font-size:11px;">Book</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="panel panel-secondary">
                <h2>Your appointments</h2>
                <div class="list">
                    <?php if (empty($appointments)): ?>
                        <p class="small">No appointments yet. Choose a hospital and doctor to get started.</p>
                    <?php else: ?>
                        <?php foreach ($appointments as $a): ?>
                            <div class="list-item">
                                <div>
                                    <div><?= htmlspecialchars($a['doctor_name']) ?> (<?= htmlspecialchars($a['specialty_name']) ?>)</div>
                                    <div class="small"><?= htmlspecialchars($a['hospital_name']) ?></div>
                                    <div class="small">On <?= htmlspecialchars($a['appointment_datetime']) ?></div>
                                </div>
                                <div class="small" style="text-transform:capitalize;">
                                    <?= htmlspecialchars($a['status']) ?>
                                    <br>
                                    <a href="chat.php?doctor_id=<?= (int)$a['id'] ?>" style="color:#38bdf8;">Chat</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </div>
</body>
</html>

