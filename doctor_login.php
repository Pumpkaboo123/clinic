<?php
session_start();
require_once __DIR__ . '/db.php';

if (isset($_SESSION['doctor_id'])) {
    header('Location: doctor_dashboard.php');
    exit;
}

$error = '';
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $special_id = trim($_POST['special_id'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($special_id === '' || $password === '') {
        $error = 'Please enter both special ID and password.';
    } else {
        $stmt = $mysqli->prepare('SELECT id, name, password_hash FROM doctors WHERE special_id = ?');
        if ($stmt) {
            $stmt->bind_param('s', $special_id);
            $stmt->execute();
            $stmt->bind_result($id, $name, $hash);
            if ($stmt->fetch() && password_verify($password, $hash)) {
                $_SESSION['doctor_id'] = $id;
                $_SESSION['doctor_name'] = $name;
                $_SESSION['doctor_special_id'] = $special_id;
                header('Location: doctor_dashboard.php');
                exit;
            } else {
                $error = 'Invalid special ID or password.';
            }
            $stmt->close();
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
    <title>Doctor Login - Smart Clinic</title>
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
            max-width: 420px;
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
        input {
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
        input:focus {
            border-color: #38bdf8;
            box-shadow: 0 0 0 1px rgba(56, 189, 248, 0.4);
            transform: translateY(-1px);
        }
        .field { margin-bottom: 14px; }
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
        .error, .flash {
            margin-bottom: 10px;
            font-size: 12px;
            border-radius: 10px;
            padding: 8px 10px;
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
        <h1>Doctor login</h1>
        <p class="sub">Welcome back. View your patients, chat, and manage availability.</p>
        <?php if ($flash): ?>
            <div class="flash"><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post" autocomplete="off">
            <div class="field">
                <label for="special_id">Special ID</label>
                <input type="text" id="special_id" name="special_id" required>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn">Log in</button>
        </form>
        <div class="footer">
            New doctor?
            <a href="doctor_register.php">Create a doctor account</a>
            · <a href="index.php">Back home</a>
        </div>
    </div>
</body>
</html>

