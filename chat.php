<?php
session_start();
require_once __DIR__ . '/db.php';

$isPatient = isset($_SESSION['patient_id']);
$isDoctor  = isset($_SESSION['doctor_id']);

if (!$isPatient && !$isDoctor) {
    header('Location: index.php');
    exit;
}

// Resolve the conversation pair (patient_id, doctor_id)
$patientId = null;
$doctorId = null;

if ($isPatient) {
    $patientId = (int)$_SESSION['patient_id'];
    $doctorId = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;
} else {
    $doctorId = (int)$_SESSION['doctor_id'];
    $patientId = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;
}

if (!$patientId || !$doctorId) {
    header('Location: ' . ($isPatient ? 'patient_dashboard.php' : 'doctor_dashboard.php'));
    exit;
}

// Load basic info
$patientName = '';
$doctorName  = '';

$stmt = $mysqli->prepare('SELECT name FROM patients WHERE id = ?');
if ($stmt) {
    $stmt->bind_param('i', $patientId);
    $stmt->execute();
    $stmt->bind_result($patientName);
    $stmt->fetch();
    $stmt->close();
}

$stmt2 = $mysqli->prepare('SELECT name FROM doctors WHERE id = ?');
if ($stmt2) {
    $stmt2->bind_param('i', $doctorId);
    $stmt2->execute();
    $stmt2->bind_result($doctorName);
    $stmt2->fetch();
    $stmt2->close();
}

$selfLabel = $isPatient ? $patientName : ('Dr. ' . $doctorName);
$otherLabel = $isPatient ? ('Dr. ' . $doctorName) : $patientName;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Chat - Smart Clinic</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        body {
            min-height: 100vh;
            background: radial-gradient(circle at top left, #4f46e5, #0f172a);
            color: #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 14px 10px;
        }
        .shell {
            width: 100%;
            max-width: 720px;
            border-radius: 26px;
            background: rgba(15, 23, 42, 0.97);
            border: 1px solid rgba(148, 163, 184, 0.5);
            box-shadow: 0 24px 80px rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(18px);
            padding: 14px 14px 16px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            animation: fadeIn 0.4s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }
        .titles {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }
        .titles h1 { font-size: 18px; }
        .titles span { font-size: 12px; color: #9ca3af; }
        .actions {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }
        .btn {
            padding: 6px 10px;
            border-radius: 999px;
            border: none;
            font-size: 12px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: transform 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
        }
        .btn-primary {
            background: linear-gradient(to right, #22d3ee, #a855f7);
            color: #0f172a;
            box-shadow: 0 10px 35px rgba(129, 140, 248, 0.8);
        }
        .btn-primary:hover { transform: translateY(-1px); }
        .btn-ghost {
            background: transparent;
            color: #e5e7eb;
            border: 1px solid rgba(148, 163, 184, 0.7);
        }
        .btn-ghost:hover { background: rgba(15, 23, 42, 0.9); }
        .chat-window {
            border-radius: 18px;
            background: radial-gradient(circle at top left, rgba(56, 189, 248, 0.25), rgba(15, 23, 42, 0.98));
            border: 1px solid rgba(148, 163, 184, 0.7);
            padding: 10px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            height: 420px;
        }
        .messages {
            flex: 1;
            overflow-y: auto;
            padding-right: 4px;
            display: flex;
            flex-direction: column;
            gap: 4px;
            scroll-behavior: smooth;
        }
        .bubble-row {
            display: flex;
        }
        .bubble-row.self { justify-content: flex-end; }
        .bubble {
            max-width: 70%;
            padding: 6px 9px;
            border-radius: 12px;
            font-size: 13px;
            line-height: 1.35;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.9);
            animation: pop 0.18s ease-out;
        }
        .bubble.self {
            background: linear-gradient(to right, #22d3ee, #a855f7);
            color: #0f172a;
            border-bottom-right-radius: 4px;
        }
        .bubble.other {
            background: rgba(15, 23, 42, 0.96);
            border: 1px solid rgba(148, 163, 184, 0.7);
            border-bottom-left-radius: 4px;
        }
        .meta {
            font-size: 10px;
            color: #9ca3af;
            margin-top: 2px;
        }
        @keyframes pop {
            from { opacity: 0; transform: translateY(4px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .input-row {
            display: flex;
            gap: 6px;
            margin-top: 4px;
        }
        textarea {
            flex: 1;
            padding: 7px 9px;
            border-radius: 12px;
            border: 1px solid rgba(148, 163, 184, 0.7);
            background: rgba(15, 23, 42, 0.96);
            color: #e5e7eb;
            font-size: 13px;
            resize: none;
            min-height: 42px;
            max-height: 80px;
            outline: none;
        }
        textarea:focus {
            border-color: #38bdf8;
            box-shadow: 0 0 0 1px rgba(56, 189, 248, 0.4);
        }
        .hint {
            font-size: 10px;
            color: #9ca3af;
            text-align: right;
            margin-top: -2px;
        }
    </style>
</head>
<body>
    <div class="shell">
        <div class="topbar">
            <div class="titles">
                <h1><?= htmlspecialchars($selfLabel) ?></h1>
                <span>Chat with <?= htmlspecialchars($otherLabel) ?> in real time.</span>
            </div>
            <div class="actions">
                <a href="<?= $isPatient ? 'patient_dashboard.php' : 'doctor_dashboard.php' ?>" class="btn btn-ghost">Back</a>
                <a href="logout.php" class="btn btn-primary">Log out</a>
            </div>
        </div>
        <div class="chat-window">
            <div id="messages" class="messages"></div>
            <div class="hint">Messages refresh every second while this chat is open.</div>
            <div class="input-row">
                <textarea id="messageInput" placeholder="Type a message and press Enter..."></textarea>
                <button id="sendBtn" class="btn btn-primary">Send</button>
            </div>
        </div>
    </div>
    <script>
        const isPatient = <?= $isPatient ? 'true' : 'false' ?>;
        const patientId = <?= (int)$patientId ?>;
        const doctorId = <?= (int)$doctorId ?>;
        const messagesEl = document.getElementById('messages');
        const inputEl = document.getElementById('messageInput');
        const sendBtn = document.getElementById('sendBtn');

        let lastRendered = '';

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.innerText = text;
            return div.innerHTML;
        }

        async function fetchMessages() {
            try {
                const res = await fetch(`chat_api.php?action=fetch&patient_id=${patientId}&doctor_id=${doctorId}`);
                if (!res.ok) return;
                const data = await res.json();
                const key = JSON.stringify(data);
                if (key === lastRendered) return;
                lastRendered = key;

                messagesEl.innerHTML = '';
                data.forEach(msg => {
                    const row = document.createElement('div');
                    row.className = 'bubble-row ' + (msg.sender === (isPatient ? 'patient' : 'doctor') ? 'self' : 'other');
                    const bubble = document.createElement('div');
                    bubble.className = 'bubble ' + (msg.sender === (isPatient ? 'patient' : 'doctor') ? 'self' : 'other');
                    bubble.innerHTML = escapeHtml(msg.message);
                    const meta = document.createElement('div');
                    meta.className = 'meta';
                    meta.textContent = msg.sender === 'patient' ? 'Patient · ' + msg.created_at : 'Doctor · ' + msg.created_at;
                    row.appendChild(bubble);
                    row.appendChild(meta);
                    messagesEl.appendChild(row);
                });
                messagesEl.scrollTop = messagesEl.scrollHeight;
            } catch (e) {
                // ignore
            }
        }

        async function sendMessage() {
            const text = inputEl.value.trim();
            if (!text) return;
            inputEl.value = '';
            try {
                await fetch('chat_api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({
                        action: 'send',
                        patient_id: patientId,
                        doctor_id: doctorId,
                        message: text
                    })
                });
                fetchMessages();
            } catch (e) {
                // ignore
            }
        }

        sendBtn.addEventListener('click', sendMessage);
        inputEl.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });

        fetchMessages();
        setInterval(fetchMessages, 1000);
    </script>
</body>
</html>

