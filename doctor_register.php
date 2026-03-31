<?php
session_start();
require_once __DIR__ . '/db.php';

$error = '';

// Load hospitals (Wayanad) and specialties for selects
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $special_id = trim($_POST['special_id'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $specialty_id = (int)($_POST['specialty_id'] ?? 0);
    $hospital_id = (int)($_POST['hospital_id'] ?? 0);
    $password = $_POST['password'] ?? '';
    $days = $_POST['days'] ?? [];

    if ($special_id === '' || $name === '' || !$specialty_id || !$hospital_id || $password === '') {
        $error = 'Please fill in all required fields.';
    } elseif (empty($days)) {
        $error = 'Please select at least one available day.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $mysqli->prepare('INSERT INTO doctors (special_id, name, specialty_id, hospital_id, password_hash) VALUES (?, ?, ?, ?, ?)');
        if ($stmt) {
            $stmt->bind_param('ssiss', $special_id, $name, $specialty_id, $hospital_id, $hash);
            if ($stmt->execute()) {
                $doctor_id = $stmt->insert_id;
                $stmt->close();

                $ins = $mysqli->prepare('INSERT INTO doctor_availability (doctor_id, day_of_week, is_available) VALUES (?, ?, 1)');
                if ($ins) {
                    foreach ($days as $d) {
                        $day = (int)$d;
                        $ins->bind_param('ii', $doctor_id, $day);
                        $ins->execute();
                    }
                    $ins->close();
                }

                $_SESSION['flash'] = 'Doctor account created! Please log in.';
                header('Location: doctor_login.php');
                exit;
            } else {
                $error = 'Error creating account. Special ID might already exist.';
            }
        } else {
            $error = 'Server error. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Doctor Sign Up - Smart Clinic</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at top left, #4f46e5, #0f172a);
            color: #e5e7eb;
        }
        .shell {
            width: 100%;
            max-width: 520px;
            padding: 26px 22px 26px;
            border-radius: 24px;
            background: rgba(15, 23, 42, 0.9);
            border: 1px solid rgba(148, 163, 184, 0.5);
            box-shadow: 0 24px 80px rgba(15, 23, 42, 0.9);
            backdrop-filter: blur(18px);
            animation: fadeIn 0.6s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }
        h1 { font-size: 24px; margin-bottom: 6px; }
        .sub { font-size: 13px; color: #9ca3af; margin-bottom: 18px; }
        label { display: block; font-size: 13px; margin-bottom: 6px; }
        input, select {
            width: 100%;
            padding: 9px 11px;
            border-radius: 10px;
            border: 1px solid rgba(148, 163, 184, 0.7);
            background: rgba(15, 23, 42, 0.9);
            color: #e5e7eb;
            font-size: 14px;
            outline: none;
            transition: border-color 0.18s ease, box-shadow 0.18s ease, transform 0.12s ease;
        }
        input:focus, select:focus {
            border-color: #38bdf8;
            box-shadow: 0 0 0 1px rgba(56, 189, 248, 0.4);
            transform: translateY(-1px);
        }
        .field { margin-bottom: 14px; }
        .days {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            font-size: 12px;
        }
        .days label {
            display: flex;
            align-items: center;
            gap: 4px;
            background: rgba(15, 23, 42, 0.9);
            border-radius: 999px;
            padding: 4px 9px;
            border: 1px solid rgba(148, 163, 184, 0.6);
            cursor: pointer;
        }
        .days input[type="checkbox"] {
            width: auto;
            transform: translateY(0);
        }
        .btn {
            width: 100%;
            margin-top: 6px;
            padding: 10px 14px;
            border-radius: 999px;
            border: none;
            background: linear-gradient(to right, #22d3ee, #a855f7);
            color: #0f172a;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 12px 40px rgba(129, 140, 248, 0.9);
            transition: transform 0.15s ease, box-shadow 0.15s ease, filter 0.15s ease;
        }
        .btn:hover {
            transform: translateY(-1px);
            filter: brightness(1.03);
            box-shadow: 0 16px 44px rgba(129, 140, 248, 1);
        }
        .footer {
            margin-top: 14px;
            font-size: 12px;
            color: #9ca3af;
            text-align: center;
        }
        a { color: #38bdf8; text-decoration: none; }
        a:hover { text-decoration: underline; }
        .error {
            margin-bottom: 10px;
            font-size: 12px;
            color: #fecaca;
            background: rgba(248, 113, 113, 0.16);
            border-radius: 10px;
            padding: 8px 10px;
            border: 1px solid rgba(248, 113, 113, 0.5);
        }
    </style>
</head>
<body>
    <div class="shell">
        <h1>Doctor sign up</h1>
        <p class="sub">Register with your special ID, choose your specialist field, hospital in Wayanad, and available days.</p>
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post" autocomplete="off">
            <div class="field">
                <label for="special_id">Special ID</label>
                <input type="text" id="special_id" name="special_id" required>
            </div>
            <div class="field">
                <label for="name">Full name</label>
                <input type="text" id="name" name="name" required>
            </div>
            <div class="field">
                <label for="specialty_id">Specialist</label>
                <select id="specialty_id" name="specialty_id" required>
                    <option value="">Select specialist</option>
                    <?php foreach ($specialties as $s): ?>
                        <option value="<?= (int)$s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="hospital_id">Hospital in Wayanad</label>
                <select id="hospital_id" name="hospital_id" required>
                    <option value="">Select hospital</option>
                    <?php foreach ($hospitals as $h): ?>
                        <option value="<?= (int)$h['id'] ?>"><?= htmlspecialchars($h['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Available days</label>
                <div class="days">
                    <?php
                    $dayNames = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
                    foreach ($dayNames as $i => $nm): ?>
                        <label>
                            <input type="checkbox" name="days[]" value="<?= $i ?>">
                            <span><?= $nm ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn">Create doctor account</button>
        </form>
        <div class="footer">
            Already registered?
            <a href="doctor_login.php">Log in</a>
            · <a href="index.php">Back home</a>
        </div>
    </div>
</body>
</html>

