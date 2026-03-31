<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Smart Clinic - Welcome</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at top left, #4f46e5, #0f172a);
            color: #0f172a;
            overflow: hidden;
        }
        .background-orbit {
            position: fixed;
            inset: 0;
            pointer-events: none;
            overflow: hidden;
        }
        .blob {
            position: absolute;
            border-radius: 999px;
            filter: blur(40px);
            opacity: 0.6;
            animation: float 18s ease-in-out infinite alternate;
        }
        .blob:nth-child(1) {
            width: 320px;
            height: 320px;
            background: #22d3ee;
            top: 5%;
            left: 10%;
        }
        .blob:nth-child(2) {
            width: 380px;
            height: 380px;
            background: #f97316;
            bottom: -10%;
            right: 0%;
            animation-delay: -5s;
        }
        .blob:nth-child(3) {
            width: 260px;
            height: 260px;
            background: #a855f7;
            bottom: 10%;
            left: -5%;
            animation-delay: -9s;
        }
        @keyframes float {
            0% { transform: translate3d(0,0,0) scale(1); }
            100% { transform: translate3d(40px,-40px,0) scale(1.1); }
        }
        .container {
            position: relative;
            z-index: 10;
            max-width: 1100px;
            width: 100%;
            padding: 32px 20px;
        }
        .shell {
            backdrop-filter: blur(18px);
            background: rgba(15, 23, 42, 0.78);
            border-radius: 28px;
            border: 1px solid rgba(148, 163, 184, 0.4);
            box-shadow: 0 24px 80px rgba(15, 23, 42, 0.85);
            padding: 28px 28px 32px;
            color: #e5e7eb;
            overflow: hidden;
        }
        .header {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 16px;
            align-items: center;
            margin-bottom: 28px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .logo {
            width: 40px;
            height: 40px;
            border-radius: 999px;
            background: conic-gradient(from 180deg at 50% 50%, #22d3ee, #a855f7, #f97316, #22d3ee);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #0f172a;
            font-weight: 800;
            font-size: 20px;
            box-shadow: 0 10px 35px rgba(56, 189, 248, 0.7);
            animation: pulse 2.4s ease-in-out infinite;
        }
        @keyframes pulse {
            0%,100% { transform: scale(1); box-shadow: 0 10px 35px rgba(56, 189, 248, 0.8); }
            50% { transform: scale(1.06); box-shadow: 0 16px 45px rgba(147, 197, 253, 0.9); }
        }
        .brand h1 {
            font-size: 24px;
            font-weight: 700;
            letter-spacing: 0.04em;
        }
        .brand span {
            font-size: 13px;
            color: #9ca3af;
        }
        .tagline {
            font-size: 14px;
            color: #9ca3af;
        }
        .grid {
            display: grid;
            grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
            gap: 26px;
        }
        .hero {
            display: flex;
            flex-direction: column;
            gap: 18px;
            animation: slideUp 0.7s ease-out;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .hero-title {
            font-size: 32px;
            line-height: 1.15;
            font-weight: 700;
        }
        .hero-title span {
            background: linear-gradient(to right, #22d3ee, #a855f7);
            -webkit-background-clip: text;
            color: transparent;
        }
        .hero-sub {
            font-size: 14px;
            color: #9ca3af;
            max-width: 420px;
        }
        .chips {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .chip {
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            border: 1px solid rgba(148, 163, 184, 0.5);
            background: rgba(15, 23, 42, 0.9);
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .chip-dot {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: #22c55e;
            box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.25);
        }
        .role-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            margin-top: 10px;
        }
        .card {
            position: relative;
            border-radius: 20px;
            padding: 18px 18px 20px;
            background: radial-gradient(circle at top left, rgba(56, 189, 248, 0.3), rgba(15, 23, 42, 0.96));
            border: 1px solid rgba(148, 163, 184, 0.7);
            cursor: pointer;
            transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease, background 0.25s ease;
            overflow: hidden;
        }
        .card::after {
            content: "";
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 0 0, rgba(255, 255, 255, 0.18), transparent 55%);
            opacity: 0;
            transition: opacity 0.25s ease;
        }
        .card:hover {
            transform: translateY(-6px) scale(1.01);
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.9);
            border-color: #e5e7eb;
        }
        .card:hover::after {
            opacity: 1;
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }
        .card-title {
            font-size: 18px;
            font-weight: 600;
        }
        .pill {
            font-size: 11px;
            padding: 4px 9px;
            border-radius: 999px;
            border: 1px solid rgba(148, 163, 184, 0.9);
            background: rgba(15, 23, 42, 0.9);
        }
        .card-body {
            font-size: 12px;
            color: #d1d5db;
            margin-bottom: 14px;
        }
        .card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 11px;
            color: #9ca3af;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 999px;
            border: none;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            background: linear-gradient(to right, #22d3ee, #a855f7);
            color: #0f172a;
            box-shadow: 0 10px 35px rgba(129, 140, 248, 0.7);
            transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
        }
        .btn:hover {
            transform: translateY(-1px);
            filter: brightness(1.05);
            box-shadow: 0 14px 42px rgba(129, 140, 248, 0.9);
        }
        .btn-secondary {
            background: transparent;
            color: #e5e7eb;
            border: 1px solid rgba(148, 163, 184, 0.9);
            box-shadow: none;
        }
        .btn-secondary:hover {
            background: rgba(15, 23, 42, 0.9);
            transform: translateY(-1px);
        }
        .cta-row {
            margin-top: 18px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }
        .mini {
            font-size: 11px;
            color: #9ca3af;
        }
        .right-panel {
            position: relative;
            border-radius: 22px;
            padding: 18px 18px 22px;
            border: 1px solid rgba(148, 163, 184, 0.6);
            background: radial-gradient(circle at top, rgba(56, 189, 248, 0.3), rgba(15, 23, 42, 0.96));
            overflow: hidden;
            animation: slideUp 0.9s ease-out;
        }
        .right-tag {
            font-size: 11px;
            color: #e5e7eb;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .right-tag-dot {
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: #22c55e;
        }
        .timeline {
            list-style: none;
            font-size: 12px;
            color: #e5e7eb;
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 6px;
        }
        .timeline-item {
            display: flex;
            gap: 10px;
        }
        .timeline-icon {
            width: 18px;
            text-align: center;
            color: #22d3ee;
        }
        .timeline-content {
            flex: 1;
        }
        .timeline-title {
            font-weight: 500;
        }
        .timeline-sub {
            font-size: 11px;
            color: #9ca3af;
        }
        .floating-badge {
            position: absolute;
            bottom: 14px;
            right: 14px;
            padding: 6px 11px;
            font-size: 11px;
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.9);
            border: 1px solid rgba(148, 163, 184, 0.7);
            color: #e5e7eb;
            display: flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 8px 28px rgba(15, 23, 42, 0.9);
        }
        .floating-dot {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: #22d3ee;
        }
        @media (max-width: 900px) {
            .shell {
                padding: 20px 18px 22px;
            }
            .grid {
                grid-template-columns: minmax(0,1fr);
            }
        }
        @media (max-width: 640px) {
            .hero-title {
                font-size: 26px;
            }
            .role-grid {
                grid-template-columns: minmax(0,1fr);
            }
        }
    </style>
</head>
<body>
    <div class="background-orbit" aria-hidden="true">
        <div class="blob"></div>
        <div class="blob"></div>
        <div class="blob"></div>
    </div>
    <div class="container">
        <div class="shell">
            <div class="header">
                <div class="brand">
                    <div class="logo">SC</div>
                    <div>
                        <h1>Smart Clinic</h1>
                        <span>Wayanad · Online appointments & chat</span>
                    </div>
                </div>
                <div class="tagline">
                    Manage your care in one beautiful space – patients and doctors connected in real time.
                </div>
            </div>

            <div class="grid">
                <section class="hero">
                    <div class="chips">
                        <div class="chip">
                            <span class="chip-dot"></span>
                            Live doctor chat
                        </div>
                        <div class="chip">
                            ⚡ Smart booking
                        </div>
                        <div class="chip">
                            🏥 Wayanad hospitals
                        </div>
                    </div>
                    <h2 class="hero-title">
                        Choose your <span>role</span><br>
                        and start your smart clinic.
                    </h2>
                    <p class="hero-sub">
                        Patients can sign up, pick hospitals and specialists in Wayanad, chat with doctors and book slots.
                        Doctors can register with their special ID, choose available days and manage patients.
                    </p>

                    <div class="role-grid">
                        <div class="card" onclick="window.location.href='patient_login.php'">
                            <div class="card-header">
                                <div class="card-title">Patient</div>
                                <div class="pill">For you & family</div>
                            </div>
                            <div class="card-body">
                                Create your account, pick a hospital and specialist, see which doctor is available and book
                                – all with a friendly animated interface.
                            </div>
                            <div class="card-footer">
                                <div>Chat · Appointments · History</div>
                                <a href="patient_login.php" class="btn btn-small">Enter</a>
                            </div>
                        </div>
                        <div class="card" onclick="window.location.href='doctor_login.php'">
                            <div class="card-header">
                                <div class="card-title">Doctor</div>
                                <div class="pill">For consultants</div>
                            </div>
                            <div class="card-body">
                                Register with your special ID, set your specialist field, hospital in Wayanad, and available
                                days. View patients and chat instantly.
                            </div>
                            <div class="card-footer">
                                <div>Availability · Patients · Chat</div>
                                <a href="doctor_login.php" class="btn btn-small">Enter</a>
                            </div>
                        </div>
                    </div>

                    <div class="cta-row">
                        <a href="patient_register.php" class="btn">Patient sign up</a>
                        <a href="doctor_register.php" class="btn btn-secondary">Doctor sign up</a>
                        <span class="mini">No installs · works in your browser.</span>
                        <span class="mini" style="margin-left:auto;">
                            <a href="admin_login.php" style="color:#93c5fd;text-decoration:underline;">Admin</a>
                        </span>
                    </div>
                </section>

                <aside class="right-panel">
                    <div class="right-tag">
                        <span class="right-tag-dot"></span>
                        Live preview
                        <span style="opacity:.7;">(sample flow)</span>
                    </div>
                    <ul class="timeline">
                        <li class="timeline-item">
                            <div class="timeline-icon">1</div>
                            <div class="timeline-content">
                                <div class="timeline-title">Patient sign up</div>
                                <div class="timeline-sub">Enter your name and password to create a secure account.</div>
                            </div>
                        </li>
                        <li class="timeline-item">
                            <div class="timeline-icon">2</div>
                            <div class="timeline-content">
                                <div class="timeline-title">Choose hospital & specialist</div>
                                <div class="timeline-sub">Filter doctors by hospital in Wayanad and their speciality.</div>
                            </div>
                        </li>
                        <li class="timeline-item">
                            <div class="timeline-icon">3</div>
                            <div class="timeline-content">
                                <div class="timeline-title">Check doctor availability</div>
                                <div class="timeline-sub">See which days each doctor is available and pick your slot.</div>
                            </div>
                        </li>
                        <li class="timeline-item">
                            <div class="timeline-icon">4</div>
                            <div class="timeline-content">
                                <div class="timeline-title">Chat & confirm</div>
                                <div class="timeline-sub">Chat with the doctor and receive confirmation of your booking.</div>
                            </div>
                        </li>
                    </ul>
                    <div class="floating-badge">
                        <span class="floating-dot"></span>
                        Smooth animations · built for clarity
                    </div>
                </aside>
            </div>
        </div>
    </div>
</body>
</html>

