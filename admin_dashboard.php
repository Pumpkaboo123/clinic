<?php
session_start();
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

$adminUsername = $_SESSION['admin_username'] ?? 'Admin';
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

// Stats
function tableCount(mysqli $db, string $table): int {
    $res = $db->query("SELECT COUNT(*) AS c FROM {$table}");
    if ($res) {
        $row = $res->fetch_assoc();
        $res->close();
        return (int)$row['c'];
    }
    return 0;
}

$patientCount     = tableCount($mysqli, 'patients');
$doctorCount      = tableCount($mysqli, 'doctors');
$appointmentCount = tableCount($mysqli, 'appointments');
$messageCount     = tableCount($mysqli, 'chat_messages');

// Recent doctors
$doctors = [];
$resD = $mysqli->query("
    SELECT d.id, d.name, d.special_id, s.name AS specialty_name, h.name AS hospital_name,
           d.created_at, IFNULL(d.status, 'approved') AS status
    FROM doctors d
    JOIN doctor_specialties s ON d.specialty_id = s.id
    JOIN hospitals h ON d.hospital_id = h.id
    ORDER BY d.created_at DESC
    LIMIT 6
");
if ($resD) {
    while ($row = $resD->fetch_assoc()) {
        $doctors[] = $row;
    }
    $resD->close();
}

// Recent patients
$patients = [];
$resP = $mysqli->query("
    SELECT id, name, created_at, IFNULL(status, 'approved') AS status
    FROM patients
    ORDER BY created_at DESC
    LIMIT 6
");
if ($resP) {
    while ($row = $resP->fetch_assoc()) {
        $patients[] = $row;
    }
    $resP->close();
}

// Recent appointments
$appointments = [];
$resA = $mysqli->query("
    SELECT a.id, a.appointment_datetime, a.status,
           p.name AS patient_name, d.name AS doctor_name, h.name AS hospital_name
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN doctors d ON a.doctor_id = d.id
    JOIN hospitals h ON a.hospital_id = h.id
    ORDER BY a.appointment_datetime DESC
    LIMIT 8
");
if ($resA) {
    while ($row = $resA->fetch_assoc()) {
        $appointments[] = $row;
    }
    $resA->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Smart Clinic</title>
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
            max-width: 1150px;
            margin: 0 auto;
            border-radius: 26px;
            padding: 20px 22px 24px;
            background: rgba(15, 23, 42, 0.94);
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
        .stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0,1fr));
            gap: 10px;
            margin-bottom: 16px;
        }
        @media (max-width: 900px) {
            .stats { grid-template-columns: repeat(2, minmax(0,1fr)); }
        }
        @media (max-width: 600px) {
            .stats { grid-template-columns: minmax(0,1fr); }
        }
        .stat {
            border-radius: 16px;
            padding: 10px 11px;
            background: radial-gradient(circle at top left, rgba(56, 189, 248, 0.3), rgba(15, 23, 42, 0.96));
            border: 1px solid rgba(148, 163, 184, 0.7);
        }
        .stat label {
            display: block;
            font-size: 11px;
            color: #9ca3af;
            margin-bottom: 4px;
        }
        .stat .value {
            font-size: 20px;
            font-weight: 600;
        }
        .stat .hint {
            font-size: 11px;
            color: #9ca3af;
            margin-top: 2px;
        }
        .grid {
            display: grid;
            grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr);
            gap: 16px;
        }
        @media (max-width: 900px) {
            .grid { grid-template-columns: minmax(0,1fr); }
        }
        h2 {
            font-size: 16px;
            margin-bottom: 8px;
        }
        .panel {
            border-radius: 18px;
            padding: 12px 12px 14px;
            background: radial-gradient(circle at top, rgba(148, 163, 184, 0.26), rgba(15, 23, 42, 0.98));
            border: 1px solid rgba(148, 163, 184, 0.7);
        }
        .list {
            max-height: 340px;
            overflow: auto;
            display: flex;
            flex-direction: column;
            gap: 8px;
            font-size: 12px;
        }
        .item {
            padding: 8px 9px;
            border-radius: 12px;
            background: rgba(15, 23, 42, 0.96);
            border: 1px solid rgba(148, 163, 184, 0.7);
            display: flex;
            justify-content: space-between;
            gap: 8px;
            align-items: center;
        }
        .small { font-size: 11px; color: #9ca3af; }
        .badge {
            font-size: 11px;
            padding: 3px 7px;
            border-radius: 999px;
            border: 1px solid rgba(148, 163, 184, 0.7);
            background: rgba(15, 23, 42, 0.9);
        }
    </style>
</head>
<body>
    <div class="shell">
        <div class="topbar">
            <div class="title">
                <h1>Admin panel</h1>
                <span>Signed in as <?= htmlspecialchars($adminUsername) ?> · Full overview of your smart clinic.</span>
            </div>
            <div class="actions">
                <a href="index.php" class="btn btn-ghost">Public home</a>
                <a href="logout.php" class="btn btn-primary">Log out</a>
            </div>
        </div>
        <?php if ($flash): ?>
            <div style="margin-bottom:8px;font-size:12px;border-radius:10px;padding:7px 9px;color:#bbf7d0;background:rgba(34,197,94,0.16);border:1px solid rgba(34,197,94,0.5);">
                <?= htmlspecialchars($flash) ?>
            </div>
        <?php endif; ?>

        <div class="stats">
            <div class="stat">
                <label>Patients</label>
                <div class="value"><?= $patientCount ?></div>
                <div class="hint">Registered users</div>
            </div>
            <div class="stat">
                <label>Doctors</label>
                <div class="value"><?= $doctorCount ?></div>
                <div class="hint">Active consultants</div>
            </div>
            <div class="stat">
                <label>Appointments</label>
                <div class="value"><?= $appointmentCount ?></div>
                <div class="hint">All time</div>
            </div>
            <div class="stat">
                <label>Chat messages</label>
                <div class="value"><?= $messageCount ?></div>
                <div class="hint">Across all conversations</div>
            </div>
        </div>

        <div class="grid">
            <section class="panel">
                <h2>Recent doctors</h2>
                <div class="list">
                    <?php if (empty($doctors)): ?>
                        <p class="small">No doctors registered yet.</p>
                    <?php else: ?>
                        <?php foreach ($doctors as $d): ?>
                            <div class="item">
                                <div>
                                    <div><?= htmlspecialchars($d['name']) ?> <span class="small">(<?= htmlspecialchars($d['special_id']) ?>)</span></div>
                                    <div class="small">
                                        <?= htmlspecialchars($d['specialty_name']) ?> · <?= htmlspecialchars($d['hospital_name']) ?><br>
                                        Joined: <?= htmlspecialchars($d['created_at']) ?>
                                    </div>
                                </div>
                                <span class="badge">Doctor</span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="small" style="margin-top:6px;">
                    <a href="admin_doctors.php" style="color:#93c5fd;text-decoration:underline;">View all doctors</a>
                </div>

                <h2 style="margin-top:14px;">Recent patients</h2>
                <div class="list">
                    <?php if (empty($patients)): ?>
                        <p class="small">No patients registered yet.</p>
                    <?php else: ?>
                        <?php foreach ($patients as $p): ?>
                            <div class="item">
                                <div>
                                    <div><?= htmlspecialchars($p['name']) ?></div>
                                    <div class="small">
                                        Joined: <?= htmlspecialchars($p['created_at']) ?>
                                    </div>
                                </div>
                                <span class="badge">Patient</span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="small" style="margin-top:6px;">
                    <a href="admin_patients.php" style="color:#93c5fd;text-decoration:underline;">View all patients</a>
                </div>
            </section>

            <section class="panel">
                <h2>Recent appointments</h2>
                <div class="list">
                    <?php if (empty($appointments)): ?>
                        <p class="small">No appointments yet.</p>
                    <?php else: ?>
                        <?php foreach ($appointments as $a): ?>
                            <div class="item">
                                <div>
                                    <div><?= htmlspecialchars($a['patient_name']) ?> ↔ Dr. <?= htmlspecialchars($a['doctor_name']) ?></div>
                                    <div class="small">
                                        <?= htmlspecialchars($a['hospital_name']) ?><br>
                                        On <?= htmlspecialchars($a['appointment_datetime']) ?>
                                    </div>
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

