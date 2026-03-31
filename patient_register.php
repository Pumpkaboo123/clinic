<?php
session_start();
require_once __DIR__ . '/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || $password === '') {
        $error = 'Please enter both name and password.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $mysqli->prepare('INSERT INTO patients (name, password_hash) VALUES (?, ?)');
        if ($stmt) {
            $stmt->bind_param('ss', $name, $hash);
            if ($stmt->execute()) {
                $_SESSION['flash'] = 'Account created! Please log in.';
                header('Location: patient_login.php');
                exit;
            } else {
                $error = 'Error creating account. Please try again.';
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
    <title>Patient Sign Up - Smart Clinic</title>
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
        h1 {
            font-size: 24px;
            margin-bottom: 6px;
        }
        .sub {
            font-size: 13px;
            color: #9ca3af;
            margin-bottom: 18px;
        }
        label {
            display: block;
            font-size: 13px;
            margin-bottom: 6px;
        }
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
        .field {
            margin-bottom: 14px;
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
        a {
            color: #38bdf8;
            text-decoration: none;
        }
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
        <h1>Patient sign up</h1>
        <p class="sub">Create your Smart Clinic account to chat and book with doctors in Wayanad.</p>
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post" autocomplete="off">
            <div class="field">
                <label for="name">Full name</label>
                <input type="text" id="name" name="name" required>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn">Create account</button>
        </form>
        <div class="footer">
            Already have an account?
            <a href="patient_login.php">Log in</a>
            · <a href="index.php">Back home</a>
        </div>
    </div>
</body>
</html>

