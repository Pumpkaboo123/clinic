<?php
session_start();
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['doctor_id'])) {
    header('Location: doctor_login.php');
    exit;
}

$doctorId = (int)$_SESSION['doctor_id'];
$doctorName = $_SESSION['doctor_name'] ?? 'Doctor';
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

// Load doctor details and availability
$doctorInfo = null;
$stmt = $mysqli->prepare("
    SELECT d.name, d.special_id, s.name AS specialty_name, h.name AS hospital_name,
           GROUP_CONCAT(da.day_of_week ORDER BY da.day_of_week) AS days
    FROM doctors d
    JOIN doctor_specialties s ON d.specialty_id = s.id
    JOIN hospitals h ON d.hospital_id = h.id
    LEFT JOIN doctor_availability da ON da.doctor_id = d.id AND da.is_available = 1
    WHERE d.id = ?
    GROUP BY d.name, d.special_id, s.name, h.name
");
if ($stmt) {
    $stmt->bind_param('i', $doctorId);
    $stmt->execute();
    $res = $stmt->get_result();
    $doctorInfo = $res->fetch_assoc();
    $stmt->close();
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

// Load patients for this doctor via appointments
$patients = [];
$stmt2 = $mysqli->prepare("
    SELECT DISTINCT p.id, p.name,
           MIN(a.appointment_datetime) AS first_appt,
           MAX(a.appointment_datetime) AS last_appt
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    WHERE a.doctor_id = ?
    GROUP BY p.id, p.name
    ORDER BY last_appt DESC
");
if ($stmt2) {
    $stmt2->bind_param('i', $doctorId);
    $stmt2->execute();
    $res2 = $stmt2->get_result();
    while ($row = $res2->fetch_assoc()) {
        $patients[] = $row;
    }
    $stmt2->close();
}

// Upcoming appointments
$appointments = [];
$stmt3 = $mysqli->prepare("
    SELECT a.id, a.appointment_datetime, a.status,
           p.name AS patient_name, h.name AS hospital_name
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN hospitals h ON a.hospital_id = h.id
    WHERE a.doctor_id = ?
    ORDER BY a.appointment_datetime DESC
");
if ($stmt3) {
    $stmt3->bind_param('i', $doctorId);
    $stmt3->execute();
    $res3 = $stmt3->get_result();
    while ($row = $res3->fetch_assoc()) {
        $appointments[] = $row;
    }
    $stmt3->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Doctor Dashboard - Smart Clinic</title>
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
            grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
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
        .small { font-size: 11px; color: #9ca3af; }
        .badge {
            font-size: 11px;
            padding: 3px 7px;
            border-radius: 999px;
            border: 1px solid rgba(148, 163, 184, 0.7);
            background: rgba(15, 23, 42, 0.9);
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
        .flash {
            margin-bottom: 8px;
            font-size: 12px;
            border-radius: 10px;
            padding: 7px 9px;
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
                <h1>Welcome, Dr. <?= htmlspecialchars($doctorName) ?></h1>
                <span>See your availability, upcoming appointments and patient list.</span>
            </div>
            <div class="actions">
                <a href="index.php" class="btn btn-ghost">Home</a>
                <a href="logout.php" class="btn btn-primary">Log out</a>
            </div>
        </div>
        <?php if ($flash): ?>
            <div class="flash"><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>

        <div class="grid">
            <section class="panel">
                <h2>Your profile & availability</h2>
                <?php if ($doctorInfo): ?>
                    <p><strong><?= htmlspecialchars($doctorInfo['name']) ?></strong></p>
                    <p class="small">Special ID: <?= htmlspecialchars($doctorInfo['special_id']) ?></p>
                    <p class="small">Specialist: <?= htmlspecialchars($doctorInfo['specialty_name']) ?></p>
                    <p class="small">Hospital: <?= htmlspecialchars($doctorInfo['hospital_name']) ?></p>
                    <p class="small">Available days: <?= htmlspecialchars(dayNamesFromList($doctorInfo['days'])) ?></p>
                <?php else: ?>
                    <p class="small">Profile details not found.</p>
                <?php endif; ?>

                <h2 style="margin-top:14px;">Patients</h2>
                <div class="list">
                    <?php if (empty($patients)): ?>
                        <p class="small">No patients yet. Once patients book appointments you will see them here.</p>
                    <?php else: ?>
                        <?php foreach ($patients as $p): ?>
                            <div class="list-item">
                                <div>
                                    <div><?= htmlspecialchars($p['name']) ?></div>
                                    <div class="small">
                                        First: <?= htmlspecialchars($p['first_appt']) ?><br>
                                        Last: <?= htmlspecialchars($p['last_appt']) ?>
                                    </div>
                                </div>
                                <a href="chat.php?patient_id=<?= (int)$p['id'] ?>" class="btn btn-ghost">Chat</a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <section class="panel panel-secondary">
                <h2>Your appointments</h2>
                <div class="list">
                    <?php if (empty($appointments)): ?>
                        <p class="small">No appointments yet.</p>
                    <?php else: ?>
                        <?php foreach ($appointments as $a): ?>
                            <div class="list-item">
                                <div>
                                    <div><?= htmlspecialchars($a['patient_name']) ?></div>
                                    <div class="small"><?= htmlspecialchars($a['hospital_name']) ?></div>
                                    <div class="small">On <?= htmlspecialchars($a['appointment_datetime']) ?></div>
                                </div>
                                <span class="badge" style="text-transform:capitalize;"><?= htmlspecialchars($a['status']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </div>
</body>
</html>

