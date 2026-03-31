<?php
session_start();
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

$adminUsername = $_SESSION['admin_username'] ?? 'Admin';

$doctors = [];
$res = $mysqli->query("
    SELECT d.id, d.name, d.special_id, s.name AS specialty_name, h.name AS hospital_name,
           d.created_at, IFNULL(d.status, 'approved') AS status
    FROM doctors d
    JOIN doctor_specialties s ON d.specialty_id = s.id
    JOIN hospitals h ON d.hospital_id = h.id
    ORDER BY d.created_at DESC
");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $doctors[] = $row;
    }
    $res->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>All Doctors - Admin - Smart Clinic</title>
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
        }
        .btn-ghost {
            background: transparent;
            color: #e5e7eb;
            border: 1px solid rgba(148, 163, 184, 0.7);
        }
        .btn-ghost:hover {
            background: rgba(15, 23, 42, 0.9);
        }
        .list {
            max-height: 520px;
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
        .actions-inline {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            margin-top: 4px;
        }
        .mini-btn {
            font-size: 10px;
            padding: 3px 6px;
            border-radius: 999px;
            border: 1px solid rgba(248, 113, 113, 0.8);
            background: rgba(15, 23, 42, 0.95);
            color: #fecaca;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="shell">
        <div class="topbar">
            <div class="title">
                <h1>All doctors</h1>
                <span>Signed in as <?= htmlspecialchars($adminUsername) ?> · Full list of all doctor accounts.</span>
            </div>
            <div class="actions">
                <a href="admin_dashboard.php" class="btn btn-ghost">Back to admin dashboard</a>
            </div>
        </div>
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
                            <div class="actions-inline">
                                <form method="post" action="admin_actions.php" onsubmit="return confirm('Remove this doctor? This cannot be undone.');">
                                    <input type="hidden" name="type" value="doctor">
                                    <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="mini-btn">Remove</button>
                                </form>
                            </div>
                        </div>
                        <span class="badge">Doctor</span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

