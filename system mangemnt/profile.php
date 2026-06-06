<?php
// profile.php
require_once __DIR__ . '/includes/header.php';

$user_id = $_SESSION['user_id'];

// Fetch current user details
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $_SESSION['error'] = "User account not found.";
        header("Location: index.php");
        exit;
    }
} catch (PDOException $e) {
    die("Error loading profile: " . $e->getMessage());
}

// Handle Profile and Password Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action_type = $_POST['action_type'] ?? 'info';

    if ($action_type === 'info') {
        // Update basic info
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);

        if (empty($full_name) || empty($email)) {
            $_SESSION['error'] = "Full name and email are required fields.";
        } else {
            try {
                $pdo->beginTransaction();

                // Handle Profile picture upload if provided
                $avatar_path = $user['profile_picture'];
                if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
                    $fileTmpPath = $_FILES['profile_pic']['tmp_name'];
                    $fileName = $_FILES['profile_pic']['name'];
                    $fileNameCmps = explode(".", $fileName);
                    $fileExtension = strtolower(end($fileNameCmps));

                    $allowedExtensions = ['jpg', 'png', 'jpeg', 'webp'];
                    if (in_array($fileExtension, $allowedExtensions)) {
                        $uploadFileDir = __DIR__ . '/assets/uploads/';
                        if (!is_dir($uploadFileDir)) {
                            mkdir($uploadFileDir, 0777, true);
                        }
                        $newFileName = 'avatar_' . $user_id . '_' . time() . '.' . $fileExtension;
                        $dest_path = $uploadFileDir . $newFileName;

                        if (move_uploaded_file($fileTmpPath, $dest_path)) {
                            // Delete old profile picture if exists
                            if ($avatar_path && file_exists(__DIR__ . '/' . $avatar_path)) {
                                unlink(__DIR__ . '/' . $avatar_path);
                            }
                            $avatar_path = 'assets/uploads/' . $newFileName;
                        } else {
                            throw new Exception("Error saving profile picture file.");
                        }
                    } else {
                        throw new Exception("Invalid file format. Only JPG, PNG, WEBP are allowed.");
                    }
                }

                // Update database
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, profile_picture = ? WHERE id = ?");
                $stmt->execute([$full_name, $email, $phone, $avatar_path, $user_id]);

                // Update current session values
                $_SESSION['full_name'] = $full_name;
                $_SESSION['profile_picture'] = $avatar_path;

                $pdo->commit();
                $_SESSION['success'] = "Profile details updated successfully!";
                header("Location: profile.php");
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                $_SESSION['error'] = "Profile update failed: " . $e->getMessage();
            }
        }

    } elseif ($action_type === 'password') {
        // Change password
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $_SESSION['error'] = "All password fields are required.";
        } elseif ($new_password !== $confirm_password) {
            $_SESSION['error'] = "New password and confirmation do not match.";
        } elseif (strlen($new_password) < 6) {
            $_SESSION['error'] = "New password must be at least 6 characters long.";
        } else {
            // Verify current password
            if (password_verify($current_password, $user['password'])) {
                try {
                    $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt->execute([$new_hashed_password, $user_id]);
                    $_SESSION['success'] = "Password changed successfully!";
                    header("Location: profile.php");
                    exit;
                } catch (PDOException $e) {
                    $_SESSION['error'] = "Database error: " . $e->getMessage();
                }
            } else {
                $_SESSION['error'] = "Incorrect current password.";
            }
        }
    }
}

$avatar_img = !empty($user['profile_picture']) ? $user['profile_picture'] : 'assets/images/default-avatar.png';
if (!file_exists(__DIR__ . '/' . $avatar_img)) {
    $avatar_img = 'https://ui-avatars.com/api/?name=' . urlencode($user['full_name']) . '&background=0f52ba&color=fff&size=128';
}
?>

<link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800;900&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">

<style>
/* ═══════════════════════════════════════════
   TOKENS & VARIABLES
═══════════════════════════════════════════ */
:root {
    --navy:    #0a1f44;
    --blue:    #1656b8;
    --sky:     #2e8de8;
    --teal:    #0aab8a;
    --green:   #12a452;
    --amber:   #d97706;
    --red:     #dc2626;
    --indigo:  #4f46e5;
    --white:   #ffffff;
    --surface: #eef2f7;
    --card:    rgba(255, 255, 255, 0.75);
    --border:  rgba(255, 255, 255, 0.8);
    --text:    #0a1f44;
    --sub:     #5a6a8a;
    --muted:   #8a9ab8;
    
    /* 3D Depth Shadows */
    --sh-xs:   0 2px 4px rgba(10,31,68,.04);
    --sh-sm:   0 8px 16px rgba(10,31,68,.06);
    --sh-md:   0 15px 30px rgba(10,31,68,.10);
    --sh-lg:   0 25px 50px rgba(10,31,68,.15);
    --sh-xl:   0 35px 70px rgba(10,31,68,.20);
    
    --r-sm:    12px;
    --r-md:    18px;
    --r-lg:    24px;
    --r-xl:    32px;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
body{
    font-family:'Sora',sans-serif;
    background:var(--surface);
    color:var(--text);
    font-size:14px;
    perspective: 2000px;
    overflow-x: hidden;
}

/* ═══════════════════════════════════════════
   CRAZY 3D BACKGROUND
═══════════════════════════════════════════ */
body::before {
    content: '';
    position: fixed;
    inset: 0;
    background:
        radial-gradient(circle at 15% 20%, rgba(22, 86, 184, 0.12) 0%, transparent 40%),
        radial-gradient(circle at 85% 80%, rgba(10, 171, 138, 0.12) 0%, transparent 40%),
        radial-gradient(circle at 50% 50%, rgba(79, 70, 229, 0.06) 0%, transparent 60%);
    z-index: -2;
    animation: bgFloat 20s ease-in-out infinite alternate;
}
@keyframes bgFloat {
    0% { transform: scale(1) translate(0, 0); }
    100% { transform: scale(1.1) translate(-20px, 20px); }
}

body::after {
    content: '';
    position: fixed;
    inset: 0;
    background-image:
        linear-gradient(rgba(10,31,68,0.03) 1px, transparent 1px),
        linear-gradient(90deg, rgba(10,31,68,0.03) 1px, transparent 1px);
    background-size: 50px 50px;
    z-index: -1;
    transform: perspective(500px) rotateX(60deg) translateY(-30%) scale(2.5);
    transform-origin: center top;
    opacity: 0.5;
    mask-image: linear-gradient(to bottom, transparent 0%, black 40%, black 60%, transparent 100%);
    pointer-events: none;
}

.orb {
    position: fixed;
    border-radius: 50%;
    filter: blur(100px);
    opacity: 0.25;
    z-index: -1;
    animation: orbFloat 25s infinite alternate;
    pointer-events: none;
}
.orb-1 { width: 500px; height: 500px; background: #2e8de8; top: -150px; left: -150px; }
.orb-2 { width: 400px; height: 400px; background: #0aab8a; bottom: -100px; right: -100px; animation-delay: -7s; }
.orb-3 { width: 300px; height: 300px; background: #4f46e5; top: 40%; left: 60%; animation-delay: -14s; }
@keyframes orbFloat {
    0% { transform: translate(0, 0) scale(1); }
    33% { transform: translate(60px, -60px) scale(1.15); }
    66% { transform: translate(-40px, 40px) scale(0.9); }
    100% { transform: translate(30px, 30px) scale(1.05); }
}

/* ═══════════════════════════════════════════
   SIDEBAR  (3D Depth)
═══════════════════════════════════════════ */
.sidebar, #sidebar, .main-side-nav {
    background: linear-gradient(175deg, #0a1f44 0%, #0e2d5e 55%, #0a3d2e 100%) !important;
    box-shadow:
        25px 0 50px rgba(10, 31, 68, 0.4),
        inset -15px 0 30px rgba(0,0,0,0.3) !important;
    border-right: 1px solid rgba(255,255,255,0.1);
    position: relative;
    overflow: hidden;
}
.sidebar::after, #sidebar::after, .main-side-nav::after {
    content: '';
    position: absolute;
    bottom: -30px;
    left: 50%;
    transform: translateX(-50%);
    width: 220px;
    height: 220px;
    background: url('assets/images/logo.png') center/contain no-repeat;
    opacity: 0.05;
    pointer-events: none;
    filter: brightness(10) drop-shadow(0 0 20px rgba(255,255,255,0.2));
}
.sidebar ul, .sidebar li, #sidebar ul, #sidebar li, .main-side-nav ul, .main-side-nav li { background: transparent !important; }
.sidebar a, #sidebar a, .main-side-nav a { color: rgba(255,255,255,0.85) !important; transition: all .3s ease; }
.sidebar a:hover, #sidebar a:hover, .main-side-nav a:hover { 
    background: rgba(255,255,255,0.1) !important; 
    color: #ffffff !important; 
    transform: translateX(5px);
    box-shadow: inset 4px 0 0 var(--sky);
}
.sidebar .active, .sidebar li.active, .sidebar a.active, .sidebar .nav-item.active, .sidebar .nav-link.active,
#sidebar .active, #sidebar li.active, #sidebar a.active, #sidebar .nav-item.active, #sidebar .nav-link.active,
.main-side-nav .active, .main-side-nav li.active, .main-side-nav a.active, .main-side-nav .nav-item.active, .main-side-nav .nav-link.active {
    background: rgba(255,255,255,0.15) !important;
    color: #ffffff !important;
    border-left: none !important;
    box-shadow: inset 4px 0 0 var(--sky), 0 5px 15px rgba(0,0,0,0.2) !important;
}
.sidebar-top-right-logo {
    position: absolute !important;
    top: 20px !important;
    right: 20px !important;
    width: 45px !important;
    height: 45px !important;
    object-fit: contain !important;
    z-index: 999 !important;
    filter: brightness(0) invert(1) drop-shadow(0 4px 10px rgba(0,0,0,0.5)) !important;
    opacity: 0.95 !important;
    pointer-events: none !important;
}

/* ═══════════════════════════════════════════
   PAGE WRAPPER
═══════════════════════════════════════════ */
.prof-page {
    padding: 30px 30px 50px;
    min-height: 100vh;
    position: relative;
    overflow: hidden;
}
.prof-page::before {
    content:'';
    position: fixed;
    top: 50%; left: 50%;
    transform: translate(-50%,-50%) perspective(1000px) rotateX(25deg);
    width: 600px; height: 600px;
    background: url('assets/images/logo.png') center/contain no-repeat;
    opacity: .015;
    pointer-events: none;
    z-index: 0;
    filter: saturate(0) drop-shadow(0 20px 40px rgba(0,0,0,0.1));
}
.prof-page > * { position: relative; z-index: 1; }

/* Profile Grid */
.profile-grid { display:grid; grid-template-columns:340px 1fr; gap:24px; }
@media(max-width:900px){ .profile-grid{ grid-template-columns:1fr; } }

/* Profile Tabs Nav */
.profile-tabs-nav { display:flex; flex-direction:column; gap:6px; margin-top:24px; padding-top:24px; border-top:1px solid rgba(10,31,68,0.06); }
.profile-tabs-nav a {
    display:flex; align-items:center; gap:12px;
    padding:14px 18px; border-radius:16px;
    font-size:13.5px; font-weight:700; color:var(--sub);
    text-decoration:none; transition:all .25s cubic-bezier(0.2, 0.8, 0.2, 1);
    box-shadow: 0 4px 10px rgba(0,0,0,0.02);
}
.profile-tabs-nav a:hover { 
    background: rgba(255,255,255,0.8); 
    color:var(--navy); 
    transform: translateX(6px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.06);
}
.profile-tabs-nav a.active { 
    background: linear-gradient(135deg, rgba(22,86,184,0.12), rgba(46,141,232,0.05)); 
    color:var(--blue); 
    box-shadow: inset 4px 0 0 var(--blue), 0 8px 20px rgba(22,86,184,0.12);
}
.profile-tabs-nav a i { width:20px; text-align:center; font-size:15px; }

/* Avatar */
.av-wrap { position:relative; display:inline-block; margin-bottom:20px; }
.av-wrap img {
    width:110px; height:110px; border-radius:50%; object-fit:cover;
    border:5px solid rgba(255,255,255,0.9); 
    box-shadow: 0 15px 30px rgba(10,31,68,0.15), inset 0 -5px 10px rgba(0,0,0,0.05), inset 0 5px 10px rgba(255,255,255,0.8);
    transform: translateZ(20px);
}
.av-edit {
    position:absolute; bottom:6px; right:6px;
    width:38px; height:38px; border-radius:50%;
    background: linear-gradient(135deg, var(--navy), var(--blue));
    border:3px solid var(--white);
    display:flex; align-items:center; justify-content:center;
    cursor:pointer; color:var(--white); font-size:14px;
    box-shadow: 0 8px 15px rgba(22,86,184,0.3); 
    transition:all .25s cubic-bezier(0.2, 0.8, 0.2, 1);
    text-decoration:none;
}
.av-edit:hover { 
    transform: scale(1.1) translateY(-2px); 
    box-shadow: 0 12px 20px rgba(22,86,184,0.4);
}

/* ═══════════════════════════════════════════
   ALERTS (3D Glass)
═══════════════════════════════════════════ */
.alert-c {
    display: flex; align-items: flex-start; gap: 12px;
    border-radius: var(--r-md); padding: 15px 20px;
    font-size: 13.5px; margin-bottom: 24px;
    animation: fadeDown .5s cubic-bezier(.23,1,.32,1) both;
    box-shadow: 0 10px 25px rgba(0,0,0,0.08), inset 0 -3px 6px rgba(0,0,0,0.05), inset 0 3px 6px rgba(255,255,255,0.8);
    border: 1px solid var(--border);
    backdrop-filter: blur(8px);
    font-weight: 600;
}
.alert-ok  { background: rgba(236, 253, 245, 0.85); border-left: 4px solid #10b981; color:#065f46; }
.alert-err { background: rgba(254, 242, 242, 0.85); border-left: 4px solid #ef4444; color:#991b1b; }

/* ═══════════════════════════════════════════
   TOPBAR (Glassmorphism 3D)
═══════════════════════════════════════════ */
.pg-topbar {
    display: flex; align-items: center; justify-content: space-between;
    flex-wrap: wrap; gap: 16px; margin-bottom: 28px;
    background: rgba(255, 255, 255, 0.65);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border: 1px solid var(--border);
    border-radius: var(--r-xl);
    padding: 22px 28px;
    box-shadow:
        0 15px 35px rgba(10,31,68,0.08),
        inset 0 -3px 8px rgba(10,31,68,0.04),
        inset 0 3px 8px rgba(255,255,255,0.9);
    animation: slideDown .6s cubic-bezier(.23,1,.32,1) both;
    transform-style: preserve-3d;
}
.pg-eyebrow {
    font-size: 11px; font-weight: 800; letter-spacing: 3px;
    text-transform: uppercase; color: var(--sky); margin-bottom: 6px;
    text-shadow: 0 2px 4px rgba(46,141,232,0.2);
}
.pg-title { 
    font-size: 1.8rem; font-weight: 900; color: var(--navy); letter-spacing:-.5px; 
    text-shadow: 0 2px 0 rgba(22,86,184,0.1), 0 5px 15px rgba(22,86,184,0.08);
    transform: translateZ(20px);
}
.pg-sub   { font-size: 13px; color: var(--sub); margin-top: 4px; font-weight: 500; }

/* ═══════════════════════════════════════════
   BUTTONS (3D Pushable)
═══════════════════════════════════════════ */
.btn {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 12px 24px; border-radius: 16px;
    font-family: 'Sora',sans-serif; font-size: 13.5px; font-weight: 700;
    border: none; cursor: pointer; text-decoration: none;
    transition: all 0.15s cubic-bezier(0.4, 0, 0.2, 1);
    letter-spacing: .2px;
    position: relative;
    transform: translateZ(15px);
}
.btn:hover { transform: translateY(-3px) translateZ(15px); }
.btn:active { transform: translateY(5px) translateZ(15px); }

.btn-primary {
    background: linear-gradient(135deg,var(--navy),var(--blue));
    color: #fff; 
    box-shadow: 0 8px 0 rgba(10,31,68,0.4), 0 12px 20px rgba(22,86,184,0.3);
}
.btn-primary:hover { filter: brightness(1.08); color:#fff; box-shadow: 0 11px 0 rgba(10,31,68,0.4), 0 16px 25px rgba(22,86,184,0.4); }
.btn-primary:active { box-shadow: 0 3px 0 rgba(10,31,68,0.4), 0 5px 10px rgba(22,86,184,0.3); }

/* ═══════════════════════════════════════════
   PANEL / CARD (Glassmorphism 3D)
═══════════════════════════════════════════ */
.panel {
    background: var(--card);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border: 1px solid var(--border);
    border-radius: var(--r-xl); 
    box-shadow:
        0 25px 50px rgba(10, 31, 68, 0.08),
        0 10px 20px rgba(10, 31, 68, 0.04),
        inset 0 -3px 8px rgba(10, 31, 68, 0.04),
        inset 0 3px 8px rgba(255, 255, 255, 0.9);
    overflow: visible;
    animation: riseUp .6s cubic-bezier(.23,1,.32,1) both;
    position: relative;
    transform-style: preserve-3d;
    transition: transform 0.4s, box-shadow 0.4s;
}
.panel::before {
    content: '';
    position: absolute;
    inset: 0;
    border-radius: var(--r-xl);
    padding: 1.5px;
    background: linear-gradient(135deg, rgba(46,141,232,0.5), transparent, rgba(10,171,138,0.5));
    -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
    -webkit-mask-composite: xor;
    mask-composite: exclude;
    opacity: 0;
    transition: opacity 0.5s;
    pointer-events: none;
    z-index: 3;
}
.panel:hover::before { opacity: 1; }

.panel-head {
    padding: 20px 26px; border-bottom: 1px solid rgba(10,31,68,0.05);
    display: flex; align-items: center; justify-content: space-between; gap:14px;
    background: rgba(255,255,255,0.5);
    border-radius: var(--r-xl) var(--r-xl) 0 0;
    transform: translateZ(10px);
}
.panel-title { font-size:15px; font-weight:800; color:var(--navy); text-shadow: 0 2px 4px rgba(255,255,255,0.8); }
.panel-sub   { font-size:12px; color:var(--muted); margin-top:2px; font-weight: 500; }

/* ═══════════════════════════════════════════
   FORM (3D Inputs)
═══════════════════════════════════════════ */
.form-grid { display:grid; grid-template-columns:1fr 1fr; gap:22px; }
@media(max-width:680px){ .form-grid{ grid-template-columns:1fr; } }
.form-grid .span2 { grid-column: span 2; }
@media(max-width:680px){ .form-grid .span2{ grid-column:span 1; } }

.flabel {
    display:block; font-size:12px; font-weight:800;
    letter-spacing:.5px; color:var(--sub); margin-bottom:8px;
    text-transform:uppercase;
}
.finput {
    width:100%; padding:12px 16px;
    border:1.5px solid var(--border); border-radius:var(--r-md);
    font-family:'Sora',sans-serif; font-size:13.5px; color:var(--text);
    background: linear-gradient(145deg, rgba(240,244,249,0.6), rgba(255,255,255,0.9));
    outline:none;
    box-shadow: 
        inset 5px 5px 12px rgba(10,31,68,0.05), 
        inset -5px -5px 12px rgba(255,255,255,0.9),
        0 4px 10px rgba(10,31,68,0.03);
    transition: all .3s ease;
}
.finput:focus {
    border-color: var(--blue); 
    box-shadow: 
        inset 5px 5px 12px rgba(10,31,68,0.05), 
        inset -5px -5px 12px rgba(255,255,255,0.9),
        0 0 0 4px rgba(22,86,184,.12),
        0 8px 20px rgba(22,86,184,0.08);
}
.finput::placeholder { color:var(--muted); }
.fhint{ font-size:11.5px; color:var(--muted); margin-top:6px; font-weight: 500; }

.form-footer {
    display:flex; justify-content:flex-end; gap:12px;
    padding: 26px 0 0; margin-top:26px;
    border-top: 1px solid rgba(10,31,68,0.06);
}

/* ═══════════════════════════════════════════
   FILE INPUT (3D)
═══════════════════════════════════════════ */
.file-input-wrapper { position: relative; }
.file-input-wrapper input[type="file"] {
    position: absolute; left: 0; top: 0; opacity: 0;
    width: 100%; height: 100%; cursor: pointer;
    z-index: 2;
}
.file-input-display {
    border: 1.5px dashed rgba(10,31,68,0.15);
    border-radius: var(--r-md);
    padding: 24px;
    text-align: center;
    background: linear-gradient(145deg, rgba(240,244,249,0.6), rgba(255,255,255,0.9));
    box-shadow: inset 5px 5px 12px rgba(10,31,68,0.05), inset -5px -5px 12px rgba(255,255,255,0.9);
    transition: all 0.3s;
    cursor: pointer;
    color: var(--sub);
    font-size: 13.5px;
    font-weight: 600;
}
.file-input-wrapper:hover .file-input-display {
    border-color: var(--blue);
    background: linear-gradient(145deg, rgba(22,86,184,0.04), rgba(46,141,232,0.02));
    color: var(--blue);
    box-shadow: inset 5px 5px 12px rgba(22,86,184,0.05), inset -5px -5px 12px rgba(255,255,255,0.9), 0 0 0 4px rgba(22,86,184,.08);
}

/* ═══════════════════════════════════════════
   ANIMATIONS
═══════════════════════════════════════════ */
@keyframes riseUp {
    from{opacity:0;transform:translateY(30px) perspective(1000px) rotateX(10deg);}
    to  {opacity:1;transform:translateY(0) perspective(1000px) rotateX(0);}
}
@keyframes slideDown {
    from{opacity:0;transform:translateY(-20px) perspective(1000px) rotateX(-10deg);}
    to  {opacity:1;transform:translateY(0) perspective(1000px) rotateX(0);}
}
@keyframes fadeDown {
    from{opacity:0;transform:translateY(-10px);}
    to  {opacity:1;transform:translateY(0);}
}

::-webkit-scrollbar{width:8px;height:8px;}
::-webkit-scrollbar-track{background:transparent;}
::-webkit-scrollbar-thumb{ 
    background: linear-gradient(180deg, var(--sky), var(--blue)); 
    border-radius:10px; 
    box-shadow: inset 0 0 4px rgba(0,0,0,0.2);
}
</style>

<!-- ══════════ SIDEBAR & GLOBAL 3D EFFECTS ══════════ -->
<script>
document.addEventListener('DOMContentLoaded', function(){
    // 1. Inject Brand Text
    const targets = [
        document.querySelector('.sidebar-brand'),
        document.querySelector('.sidebar-header'),
        document.querySelector('.brand-wrapper'),
        document.querySelector('#sidebar .logo'),
        document.querySelector('.main-side-nav .logo'),
    ].filter(Boolean);

    if(targets.length){
        const t = targets[0];
        if(!t.querySelector('.sidebar-brand-text')){
            t.innerHTML = `
              <div style="display:flex;align-items:center;gap:12px; padding-right: 70px;">
                <div>
                  <div class="sidebar-brand-text" style="color: #fff; font-weight: 800; font-size: 17px; text-shadow: 0 2px 10px rgba(0,0,0,0.3);">Ceelka Biyaha</div>
                  <div class="sidebar-brand-sub" style="color: rgba(255,255,255,0.7); font-size: 11.5px; font-weight: 600;">Saajid &bull; Water System</div>
                </div>
              </div>` + t.innerHTML;
        }
    }

    // 2. Inject Logo at Top-Right Corner
    const sidebars = document.querySelectorAll('.sidebar, #sidebar, .main-side-nav');
    sidebars.forEach(function(sb) {
        if(!sb.querySelector('.sidebar-top-right-logo')){
            const logo = document.createElement('img');
            logo.src = 'assets/images/logo.png';
            logo.className = 'sidebar-top-right-logo';
            logo.alt = 'Logo';
            logo.onerror = function(){ this.style.display='none'; };
            sb.appendChild(logo);
        }
    });

    // 3. Add Floating Orbs to Background
    ['orb-1', 'orb-2', 'orb-3'].forEach(cls => {
        const orb = document.createElement('div');
        orb.className = `orb ${cls}`;
        document.body.appendChild(orb);
    });

    // 4. Interactive 3D Tilt Effect for Cards & Panels
    if (!('ontouchstart' in window)) { // Disable on touch devices
        document.querySelectorAll('.panel').forEach(card => {
            card.addEventListener('mousemove', (e) => {
                if(e.target.closest('input, select, button, a, textarea, label')) return;
                
                const rect = card.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                const centerX = rect.width / 2;
                const centerY = rect.height / 2;

                const rotateX = ((y - centerY) / centerY) * -3; 
                const rotateY = ((x - centerX) / centerX) * 3;

                card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale3d(1.005, 1.005, 1.005)`;
                card.style.transition = 'transform 0.1s ease-out';
            });

            card.addEventListener('mouseleave', () => {
                card.style.transform = 'perspective(1000px) rotateX(0) rotateY(0) scale3d(1, 1, 1)';
                card.style.transition = 'transform 0.6s ease-out';
            });
        });
    }
});
</script>

<div class="prof-page">

<!-- ── ALERTS ── -->
<?php if (isset($_SESSION['success'])): ?>
    <div class="alert-c alert-ok">
        <i class="fa-solid fa-circle-check"></i>
        <span><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></span>
    </div>
<?php endif; ?>
<?php if (isset($_SESSION['error'])): ?>
    <div class="alert-c alert-err">
        <i class="fa-solid fa-circle-exclamation"></i>
        <span><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></span>
    </div>
<?php endif; ?>

<!-- ── TOPBAR ── -->
<div class="pg-topbar">
    <div>
        <div class="pg-eyebrow">Account</div>
        <div class="pg-title">Account Settings</div>
        <div class="pg-sub">Manage your profile information and account security.</div>
    </div>
</div>

<div class="profile-grid">
    <!-- LEFT SIDEBAR -->
    <div class="panel" style="animation-delay:.05s; height:fit-content; position:sticky; top:30px;">
        <div style="padding:32px 26px; text-align:center;">
            <div class="av-wrap">
                <img src="<?php echo $avatar_img; ?>" alt="Avatar">
                <label for="profile_pic" class="av-edit" title="Change Picture">
                    <i class="fa-solid fa-camera"></i>
                </label>
            </div>
            <div style="font-size:1.25rem; font-weight:900; color:var(--navy); margin-bottom:6px; letter-spacing:-.2px; text-shadow: 0 2px 4px rgba(10,31,68,0.05);"><?php echo htmlspecialchars($user['full_name']); ?></div>
            <div style="font-size:13px; color:var(--muted); font-weight:500;"><?php echo htmlspecialchars($user['email']); ?></div>
            
            <div class="profile-tabs-nav">
                <a href="#profile-info" class="active" onclick="switchTab(event, 'profile-info')">
                    <i class="fa-solid fa-user"></i> Profile Information
                </a>
                <a href="#security" onclick="switchTab(event, 'security')">
                    <i class="fa-solid fa-shield-halved"></i> Password & Security
                </a>
            </div>
        </div>
    </div>

    <!-- RIGHT CONTENT -->
    <div>
        <!-- Profile Info Panel -->
        <div class="panel" id="profile-info" style="margin-bottom:24px; animation-delay:.1s;">
            <div class="panel-head">
                <div>
                    <div class="panel-title"><i class="fa-solid fa-user-pen" style="margin-right:8px;color:var(--sky);"></i>Profile Information</div>
                    <div class="panel-sub">Update your personal details and public profile.</div>
                </div>
            </div>
            <div style="padding:32px 30px 10px;">
                <form action="profile.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action_type" value="info">
                    <div class="form-grid">
                        <div>
                            <label class="flabel">Full Name <span style="color:var(--red);">*</span></label>
                            <input type="text" name="full_name" id="full_name" class="finput" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        </div>
                        <div>
                            <label class="flabel">Email Address <span style="color:var(--red);">*</span></label>
                            <input type="email" name="email" id="email" class="finput" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                        <div>
                            <label class="flabel">Phone Number</label>
                            <input type="text" name="phone" id="phone" class="finput" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="e.g. +252 61 XXXXXXX">
                        </div>
                        <div>
                            <label class="flabel">Profile Picture</label>
                            <div class="file-input-wrapper">
                                <div class="file-input-display">
                                    <i class="fa-solid fa-cloud-arrow-up" style="margin-right:8px;"></i>
                                    <span id="file-name-display">Click to upload new picture</span>
                                    <input type="file" name="profile_pic" id="profile_pic" accept=".jpg,.jpeg,.png,.webp">
                                </div>
                                <div class="fhint">JPG, PNG, WEBP. Max 2MB.</div>
                            </div>
                        </div>
                    </div>
                    <div class="form-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-floppy-disk"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Security Panel -->
        <div class="panel" id="security" style="display:none; animation-delay:.15s;">
            <div class="panel-head">
                <div>
                    <div class="panel-title"><i class="fa-solid fa-shield-halved" style="margin-right:8px;color:var(--teal);"></i>Password & Security</div>
                    <div class="panel-sub">Ensure your account is using a strong, secure password.</div>
                </div>
            </div>
            <div style="padding:32px 30px 10px;">
                <form action="profile.php" method="POST">
                    <input type="hidden" name="action_type" value="password">
                    <div class="form-grid">
                        <div class="span2">
                            <label class="flabel">Current Password <span style="color:var(--red);">*</span></label>
                            <input type="password" name="current_password" id="current_password" class="finput" required placeholder="Enter current password">
                        </div>
                        <div>
                            <label class="flabel">New Password <span style="color:var(--red);">*</span></label>
                            <input type="password" name="new_password" id="new_password" class="finput" required placeholder="At least 6 characters">
                        </div>
                        <div>
                            <label class="flabel">Confirm New Password <span style="color:var(--red);">*</span></label>
                            <input type="password" name="confirm_password" id="confirm_password" class="finput" required placeholder="Re-enter new password">
                        </div>
                    </div>
                    <div class="form-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-key"></i> Update Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

</div><!-- /prof-page -->

<script>
// Tab switching logic
function switchTab(e, tabId) {
    e.preventDefault();
    document.getElementById('profile-info').style.display = 'none';
    document.getElementById('security').style.display = 'none';
    document.getElementById(tabId).style.display = 'block';
    
    document.querySelectorAll('.profile-tabs-nav a').forEach(a => a.classList.remove('active'));
    e.currentTarget.classList.add('active');
}

// File input display text
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('profile_pic');
    const fileNameDisplay = document.getElementById('file-name-display');
    
    if (fileInput && fileNameDisplay) {
        fileInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                fileNameDisplay.textContent = this.files[0].name;
                fileNameDisplay.style.color = 'var(--navy)';
                fileNameDisplay.style.fontWeight = '700';
            } else {
                fileNameDisplay.textContent = 'Click to upload new picture';
                fileNameDisplay.style.color = 'var(--sub)';
                fileNameDisplay.style.fontWeight = '600';
            }
        });
    }
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>