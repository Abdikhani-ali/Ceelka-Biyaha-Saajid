<?php
// login.php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

// Redirect if already logged in
redirect_if_logged_in();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND status = 'Active'");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['profile_picture'] = $user['profile_picture'];
                $_SESSION['success'] = "Welcome back, " . $user['full_name'] . "!";
                
                header("Location: index.php");
                exit;
            } else {
                $error = "Invalid username or password, or your account is deactivated.";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ceelka Biyaha Saajid – Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --neon-pink: #ff006e;
            --neon-purple: #8338ec;
            --neon-blue: #3a86ff;
            --neon-cyan: #00f5ff;
            --neon-green: #06ffa5;
            --neon-orange: #ff9500;
            --neon-yellow: #ffbe0b;
            --dark-bg: #0a0a1a;
            --dark-surface: #1a1a2e;
            --glass-bg: rgba(255, 255, 255, 0.08);
            --glass-border: rgba(255, 255, 255, 0.18);
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        html, body {
            height: 100%;
            font-family: 'Inter', sans-serif;
            background: var(--dark-bg);
            overflow-x: hidden;
            perspective: 1000px;
        }

        /* ========== ANIMATED MESH GRADIENT BACKGROUND ========== */
        .page {
            min-height: 100vh;
            display: flex;
            align-items: stretch;
            position: relative;
            overflow: hidden;
        }

        .page::before {
            content: '';
            position: absolute;
            inset: 0;
            background: 
                radial-gradient(circle at 20% 50%, rgba(255, 0, 110, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(131, 56, 236, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 40% 20%, rgba(0, 245, 255, 0.25) 0%, transparent 50%),
                radial-gradient(circle at 90% 10%, rgba(6, 255, 165, 0.2) 0%, transparent 50%);
            animation: meshMove 15s ease-in-out infinite;
            z-index: 0;
        }

        @keyframes meshMove {
            0%, 100% { transform: scale(1) rotate(0deg); }
            33% { transform: scale(1.1) rotate(120deg); }
            66% { transform: scale(0.9) rotate(240deg); }
        }

        /* ========== FLOATING 3D SHAPES ========== */
        .shape {
            position: absolute;
            border-radius: 50%;
            filter: blur(60px);
            opacity: 0.6;
            animation: float3d 20s ease-in-out infinite;
            z-index: 0;
        }
        .shape:nth-child(1) {
            width: 300px; height: 300px;
            background: linear-gradient(135deg, var(--neon-pink), var(--neon-purple));
            top: -100px; left: -100px;
            animation-delay: 0s;
        }
        .shape:nth-child(2) {
            width: 400px; height: 400px;
            background: linear-gradient(135deg, var(--neon-cyan), var(--neon-blue));
            bottom: -150px; right: -150px;
            animation-delay: 5s;
        }
        .shape:nth-child(3) {
            width: 250px; height: 250px;
            background: linear-gradient(135deg, var(--neon-green), var(--neon-yellow));
            top: 50%; left: 50%;
            animation-delay: 10s;
        }
        .shape:nth-child(4) {
            width: 350px; height: 350px;
            background: linear-gradient(135deg, var(--neon-orange), var(--neon-pink));
            top: 20%; right: 20%;
            animation-delay: 7s;
        }

        @keyframes float3d {
            0%, 100% { transform: translate(0, 0) rotateX(0deg) rotateY(0deg); }
            25% { transform: translate(50px, -50px) rotateX(90deg) rotateY(90deg); }
            50% { transform: translate(-30px, 30px) rotateX(180deg) rotateY(180deg); }
            75% { transform: translate(40px, 40px) rotateX(270deg) rotateY(270deg); }
        }

        /* ========== LEFT PANEL - 3D GLASSMORPHISM ========== */
        .left {
            flex: 1 1 0;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 60px 48px;
            overflow: hidden;
            z-index: 1;
            transform-style: preserve-3d;
            animation: slideIn3D 1s cubic-bezier(.23,1,.32,1) both;
        }

        @keyframes slideIn3D {
            from { opacity: 0; transform: translateX(-100px) rotateY(-20deg); }
            to { opacity: 1; transform: translateX(0) rotateY(0); }
        }

        .left::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, 
                rgba(255, 0, 110, 0.15) 0%,
                rgba(131, 56, 236, 0.15) 50%,
                rgba(0, 245, 255, 0.15) 100%);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            margin: 20px;
            z-index: -1;
        }

        /* Holographic grid effect */
        .left::after {
            content: '';
            position: absolute;
            inset: 0;
            background-image: 
                linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: gridMove 20s linear infinite;
            z-index: -1;
        }

        @keyframes gridMove {
            0% { transform: perspective(500px) rotateX(60deg) translateY(0); }
            100% { transform: perspective(500px) rotateX(60deg) translateY(50px); }
        }

        .left-content {
            position: relative; z-index: 2;
            text-align: center; color: #fff;
            transform-style: preserve-3d;
        }

        /* 3D LOGO RING WITH NEON GLOW */
        .left-logo-ring {
            width: 160px; height: 160px;
            border: 3px solid transparent;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 32px;
            background: linear-gradient(135deg, 
                rgba(255, 0, 110, 0.3),
                rgba(131, 56, 236, 0.3),
                rgba(0, 245, 255, 0.3));
            backdrop-filter: blur(20px);
            box-shadow: 
                0 0 40px rgba(255, 0, 110, 0.5),
                0 0 80px rgba(131, 56, 236, 0.3),
                inset 0 0 40px rgba(0, 245, 255, 0.2);
            padding: 20px;
            position: relative;
            animation: logo3d 6s ease-in-out infinite;
            transform-style: preserve-3d;
        }

        .left-logo-ring::before {
            content: '';
            position: absolute;
            inset: -5px;
            border-radius: 50%;
            background: linear-gradient(45deg, 
                var(--neon-pink),
                var(--neon-purple),
                var(--neon-cyan),
                var(--neon-green));
            z-index: -1;
            animation: rotate360 4s linear infinite;
            filter: blur(10px);
            opacity: 0.7;
        }

        @keyframes rotate360 {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        @keyframes logo3d {
            0%, 100% { transform: rotateY(0deg) rotateX(0deg) translateZ(0); }
            50% { transform: rotateY(15deg) rotateX(10deg) translateZ(20px); }
        }

        .left-logo-ring img {
            max-width: 100%; max-height: 100%;
            object-fit: contain;
            filter: drop-shadow(0 0 20px rgba(255, 255, 255, 0.8));
        }
        .left-logo-ring .fa-fallback {
            font-size: 4rem;
            background: linear-gradient(135deg, var(--neon-cyan), var(--neon-green));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 0 20px rgba(0, 245, 255, 0.8));
        }

        .left-title {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 2.5rem; font-weight: 700;
            letter-spacing: 2px; line-height: 1.2;
            background: linear-gradient(135deg, 
                #fff 0%,
                var(--neon-cyan) 50%,
                var(--neon-green) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 0 40px rgba(0, 245, 255, 0.5);
            margin-bottom: 16px;
        }

        .left-dash {
            width: 80px; height: 4px;
            background: linear-gradient(90deg, 
                var(--neon-pink),
                var(--neon-purple),
                var(--neon-cyan));
            margin: 20px auto;
            border-radius: 4px;
            box-shadow: 0 0 20px rgba(131, 56, 236, 0.8);
            animation: dashGlow 2s ease-in-out infinite;
        }

        @keyframes dashGlow {
            0%, 100% { box-shadow: 0 0 20px rgba(131, 56, 236, 0.8); }
            50% { box-shadow: 0 0 40px rgba(0, 245, 255, 0.8); }
        }

        .left-sub {
            font-size: 15px; font-weight: 500;
            opacity: .9; letter-spacing: .5px;
            line-height: 1.7;
            color: rgba(255, 255, 255, 0.85);
        }

        .badges {
            display: flex; gap: 12px;
            justify-content: center; margin-top: 36px; flex-wrap: wrap;
        }
        .badge-pill {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: rgba(255, 255, 255, 0.95);
            font-size: 12px; font-weight: 600;
            padding: 8px 18px; border-radius: 25px;
            backdrop-filter: blur(10px);
            display: flex; align-items: center; gap: 8px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
        }
        .badge-pill:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 8px 30px rgba(131, 56, 236, 0.5);
            background: rgba(255, 255, 255, 0.15);
        }

        /* ========== RIGHT PANEL - GLASSMORPHIC 3D CARD ========== */
        .right {
            flex: 0 0 500px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 60px 56px;
            position: relative;
            z-index: 1;
            transform-style: preserve-3d;
            animation: slideInRight3D 1s cubic-bezier(.23,1,.32,1) .2s both;
        }

        @keyframes slideInRight3D {
            from { opacity: 0; transform: translateX(100px) rotateY(20deg); }
            to { opacity: 1; transform: translateX(0) rotateY(0); }
        }

        .right::before {
            content: '';
            position: absolute;
            inset: 0;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(30px);
            border-radius: 30px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 
                0 20px 60px rgba(0, 0, 0, 0.5),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            margin: 20px;
            z-index: -1;
        }

        .form-eyebrow {
            font-size: 11px; font-weight: 700;
            letter-spacing: 3px; text-transform: uppercase;
            background: linear-gradient(135deg, var(--neon-cyan), var(--neon-green));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
        }
        .form-title {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 32px; font-weight: 700;
            background: linear-gradient(135deg, #fff, rgba(255, 255, 255, 0.7));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            line-height: 1.2;
            margin-bottom: 8px;
        }
        .form-sub {
            font-size: 14px; color: rgba(255, 255, 255, 0.6);
            margin-bottom: 36px;
        }

        /* Alert */
        .alert {
            display: flex; align-items: flex-start; gap: 12px;
            background: rgba(255, 0, 110, 0.15);
            border: 1px solid rgba(255, 0, 110, 0.3);
            border-left: 4px solid var(--neon-pink);
            border-radius: 12px; padding: 14px 18px;
            font-size: 14px; color: #ff6b9d;
            margin-bottom: 24px;
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 20px rgba(255, 0, 110, 0.3);
            animation: shake3d .5s;
        }
        @keyframes shake3d {
            0%,100%{ transform:translateX(0) rotateZ(0); }
            20%{ transform:translateX(-8px) rotateZ(-2deg); }
            60%{ transform:translateX(8px) rotateZ(2deg); }
        }

        /* Fields */
        .field { margin-bottom: 20px; }
        .field label {
            display: block;
            font-size: 13px; font-weight: 600;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 8px;
            letter-spacing: .5px;
        }
        .input-wrap {
            position: relative;
        }
        .input-wrap .ico {
            position: absolute; left: 16px; top: 50%;
            transform: translateY(-50%);
            background: linear-gradient(135deg, var(--neon-cyan), var(--neon-green));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 16px;
            pointer-events: none;
        }
        .input-wrap input {
            width: 100%;
            padding: 15px 48px;
            border: 1.5px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            font-family: 'Inter', sans-serif;
            font-size: 15px; color: #fff;
            outline: none;
            transition: all .3s ease;
        }
        .input-wrap input::placeholder { color: rgba(255, 255, 255, 0.4); }
        .input-wrap input:focus {
            border-color: var(--neon-cyan);
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 
                0 0 0 4px rgba(0, 245, 255, 0.15),
                0 0 30px rgba(0, 245, 255, 0.3);
        }
        .eye-toggle {
            position: absolute; right: 14px; top: 50%;
            transform: translateY(-50%);
            background: none; border: none; cursor: pointer;
            color: rgba(255, 255, 255, 0.5); font-size: 16px; padding: 4px;
            transition: all .3s ease;
        }
        .eye-toggle:hover { 
            color: var(--neon-cyan);
            transform: translateY(-50%) scale(1.2);
        }

        /* Submit Button - 3D NEON */
        .btn-submit {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, 
                var(--neon-pink) 0%,
                var(--neon-purple) 50%,
                var(--neon-blue) 100%);
            color: #fff;
            font-family: 'Space Grotesk', sans-serif;
            font-size: 16px; font-weight: 700;
            border: none; border-radius: 12px; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 12px;
            box-shadow: 
                0 10px 40px rgba(131, 56, 236, 0.5),
                0 0 60px rgba(255, 0, 110, 0.3);
            transition: all .3s cubic-bezier(.23,1,.32,1);
            margin-top: 12px;
            position: relative; overflow: hidden;
            transform-style: preserve-3d;
            letter-spacing: 1px;
        }
        .btn-submit::before {
            content: '';
            position: absolute; inset: 0;
            background: linear-gradient(135deg, 
                rgba(255,255,255,0.2),
                transparent 50%);
            opacity: 0;
            transition: opacity .3s;
        }
        .btn-submit::after {
            content: '';
            position: absolute;
            top: -50%; left: -50%;
            width: 200%; height: 200%;
            background: linear-gradient(45deg,
                transparent 30%,
                rgba(255,255,255,0.3) 50%,
                transparent 70%);
            transform: rotate(45deg) translateY(-100%);
            transition: transform .6s;
        }
        .btn-submit:hover {
            transform: translateY(-4px) scale(1.02);
            box-shadow: 
                0 15px 50px rgba(131, 56, 236, 0.7),
                0 0 80px rgba(255, 0, 110, 0.5);
        }
        .btn-submit:hover::before { opacity: 1; }
        .btn-submit:hover::after {
            transform: rotate(45deg) translateY(100%);
        }
        .btn-submit:active { 
            transform: translateY(-2px) scale(0.98);
        }

        /* Hint box */
        .hint-box {
            margin-top: 28px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 16px 20px;
            backdrop-filter: blur(10px);
        }
        .hint-box .hint-label {
            font-size: 11px; font-weight: 700;
            text-transform: uppercase; letter-spacing: 2px;
            background: linear-gradient(135deg, var(--neon-orange), var(--neon-yellow));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
            display: flex; align-items: center; gap: 8px;
        }
        .hint-box .cred-row {
            display: flex; align-items: center; gap: 10px;
            font-size: 13px; color: rgba(255, 255, 255, 0.8); margin-bottom: 6px;
        }
        .hint-box .cred-row:last-child { margin-bottom: 0; }
        .badge-cred {
            background: linear-gradient(135deg, var(--neon-purple), var(--neon-blue));
            color: #fff;
            font-size: 12px; font-weight: 700;
            padding: 4px 12px; border-radius: 8px;
            letter-spacing: .5px;
            box-shadow: 0 4px 15px rgba(131, 56, 236, 0.4);
        }

        /* Footer */
        .right-footer {
            margin-top: 30px; text-align: center;
            font-size: 12px; color: rgba(255, 255, 255, 0.4);
        }
        .right-footer a { 
            background: linear-gradient(135deg, var(--neon-cyan), var(--neon-green));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-decoration: none; 
            font-weight: 600;
        }

        /* ========== MOBILE ========== */
        @media (max-width: 820px) {
            .page { flex-direction: column; }
            .left {
                padding: 40px 28px 50px;
                flex: none;
                min-height: 280px;
            }
            .left-title { font-size: 1.8rem; }
            .left-logo-ring { width: 120px; height: 120px; padding: 15px; }
            .badges { display: none; }
            .right {
                flex: none;
                padding: 40px 28px 44px;
            }
        }
        @media (max-width: 480px) {
            .right { padding: 32px 20px 36px; }
            .form-title { font-size: 24px; }
        }
    </style>
</head>
<body>
<div class="page">
    <!-- Floating 3D shapes -->
    <div class="shape"></div>
    <div class="shape"></div>
    <div class="shape"></div>
    <div class="shape"></div>

    <!-- ===== LEFT PANEL ===== -->
    <div class="left">
        <div class="left-content">
            <div class="left-logo-ring">
                <img src="assets/images/logo.png"
                     alt="Ceelka Biyaha Saajid Logo"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                <i class="fa-solid fa-droplet fa-fallback" style="display:none;"></i>
            </div>
            <div class="left-title">Ceelka Biyaha<br>Saajid</div>
            <div class="left-dash"></div>
            <div class="left-sub">Water Billing Management System<br>Biyo Nadiif ah, Nolol Wanaagsan</div>
            <div class="badges">
                <span class="badge-pill"><i class="fa-solid fa-droplet fa-xs"></i> Clean Water</span>
                <span class="badge-pill"><i class="fa-solid fa-shield-halved fa-xs"></i> Secure</span>
                <span class="badge-pill"><i class="fa-solid fa-chart-line fa-xs"></i> Analytics</span>
            </div>
        </div>
    </div>

    <!-- ===== RIGHT PANEL ===== -->
    <div class="right">
        <div class="form-eyebrow">Ceelka Biyaha Saajid</div>
        <div class="form-title">Sign In to<br>Your Account</div>
        <div class="form-sub">Enter your credentials to access the dashboard</div>

        <?php if (!empty($error)): ?>
        <div class="alert">
            <i class="fa-solid fa-circle-exclamation" style="margin-top:2px;flex-shrink:0;"></i>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
        <?php endif; ?>

        <form action="login.php" method="POST" novalidate>

            <div class="field">
                <label for="username">Username</label>
                <div class="input-wrap">
                    <i class="fa-solid fa-user ico"></i>
                    <input type="text" name="username" id="username"
                           placeholder="Enter your username"
                           required autocomplete="username">
                </div>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <div class="input-wrap">
                    <i class="fa-solid fa-lock ico"></i>
                    <input type="password" name="password" id="password"
                           placeholder="Enter your password"
                           required autocomplete="current-password">
                    <button type="button" class="eye-toggle" onclick="togglePw(this)" aria-label="Toggle password">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-submit">
                <i class="fa-solid fa-right-to-bracket"></i>
                Sign In
            </button>
        </form>

        <div class="hint-box">
            <div class="hint-label"><i class="fa-solid fa-circle-info"></i> Default Credentials</div>
            <div class="cred-row">
                <span style="color:rgba(255,255,255,0.5);font-size:12px;min-width:72px;">Username</span>
                <span class="badge-cred">admin</span>
            </div>
            <div class="cred-row">
                <span style="color:rgba(255,255,255,0.5);font-size:12px;min-width:72px;">Password</span>
                <span class="badge-cred">adminpassword</span>
            </div>
        </div>

        <div class="right-footer">
            &copy; 2026 Ceelka Biyaha Saajid &mdash; All rights reserved
        </div>
    </div>

</div>

<script>
function togglePw(btn) {
    const inp = document.getElementById('password');
    const ico = btn.querySelector('i');
    if (inp.type === 'password') {
        inp.type = 'text';
        ico.className = 'fa-regular fa-eye-slash';
    } else {
        inp.type = 'password';
        ico.className = 'fa-regular fa-eye';
    }
}

// Add parallax effect on mouse move
document.addEventListener('mousemove', (e) => {
    const shapes = document.querySelectorAll('.shape');
    const x = e.clientX / window.innerWidth;
    const y = e.clientY / window.innerHeight;
    
    shapes.forEach((shape, index) => {
        const speed = (index + 1) * 20;
        const xMove = (x - 0.5) * speed;
        const yMove = (y - 0.5) * speed;
        shape.style.transform = `translate(${xMove}px, ${yMove}px)`;
    });
});
</script>
</body>
</html>