<?php
// users.php
require_once __DIR__ . '/includes/header.php';

// Restrict access to Admin role only
check_role('Admin');

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add' || $action === 'edit') {
        $username = trim($_POST['username']);
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $role = $_POST['role'] ?? 'Cashier';
        $status = $_POST['status'] ?? 'Active';
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($full_name) || empty($email)) {
            $_SESSION['error'] = "Username, Full Name, and Email are required fields.";
        } else {
            try {
                if ($action === 'add') {
                    if (empty($password)) {
                        $_SESSION['error'] = "Password is required for new users.";
                    } else {
                        // Check duplicates
                        $dup = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
                        $dup->execute([$username, $email]);
                        if ($dup->fetchColumn() > 0) {
                            $_SESSION['error'] = "Username or Email already exists.";
                        } else {
                            $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
                            $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, email, phone, role, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
                            $stmt->execute([$username, $hashed_pass, $full_name, $email, $phone, $role, $status]);
                            $_SESSION['success'] = "User account created successfully!";
                            header("Location: users.php");
                            exit;
                        }
                    }
                } else {
                    // Edit user
                    // Check duplicates excluding current user
                    $dup = $pdo->prepare("SELECT COUNT(*) FROM users WHERE (username = ? OR email = ?) AND id != ?");
                    $dup->execute([$username, $email, $id]);
                    if ($dup->fetchColumn() > 0) {
                        $_SESSION['error'] = "Username or Email already exists.";
                    } else {
                        if (!empty($password)) {
                            // Update password too
                            $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
                            $stmt = $pdo->prepare("UPDATE users SET username = ?, password = ?, full_name = ?, email = ?, phone = ?, role = ?, status = ? WHERE id = ?");
                            $stmt->execute([$username, $hashed_pass, $full_name, $email, $phone, $role, $status, $id]);
                        } else {
                            // Leave password unchanged
                            $stmt = $pdo->prepare("UPDATE users SET username = ?, full_name = ?, email = ?, phone = ?, role = ?, status = ? WHERE id = ?");
                            $stmt->execute([$username, $full_name, $email, $phone, $role, $status, $id]);
                        }
                        $_SESSION['success'] = "User account updated successfully!";
                        header("Location: users.php");
                        exit;
                    }
                }
            } catch (PDOException $e) {
                $_SESSION['error'] = "Database error: " . $e->getMessage();
            }
        }
    }
}

// Handle Delete User
if ($action === 'delete' && $id > 0) {
    // Prevent self deletion
    if ($id === (int)$_SESSION['user_id']) {
        $_SESSION['error'] = "You cannot delete your own account.";
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['success'] = "User account deleted successfully!";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error deleting user account: " . $e->getMessage();
        }
    }
    header("Location: users.php");
    exit;
}

// ----------------------------------------
// VIEWS
// ----------------------------------------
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
.sidebar, #sidebar, .side-nav {
    background: linear-gradient(175deg, #0a1f44 0%, #0e2d5e 55%, #0a3d2e 100%) !important;
    box-shadow:
        25px 0 50px rgba(10, 31, 68, 0.4),
        inset -15px 0 30px rgba(0,0,0,0.3) !important;
    border-right: 1px solid rgba(255,255,255,0.1);
    position: relative;
    overflow: hidden;
}
.sidebar::after, #sidebar::after, .side-nav::after {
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
.sidebar ul, .sidebar li, #sidebar ul, #sidebar li, .side-nav ul, .side-nav li { background: transparent !important; }
.sidebar a, #sidebar a, .side-nav a { color: rgba(255,255,255,0.85) !important; transition: all .3s ease; }
.sidebar a:hover, #sidebar a:hover, .side-nav a:hover { 
    background: rgba(255,255,255,0.1) !important; 
    color: #ffffff !important; 
    transform: translateX(5px);
    box-shadow: inset 4px 0 0 var(--sky);
}
.sidebar .active, .sidebar li.active, .sidebar a.active, .sidebar .nav-item.active, .sidebar .nav-link.active,
#sidebar .active, #sidebar li.active, #sidebar a.active, #sidebar .nav-item.active, #sidebar .nav-link.active,
.side-nav .active, .side-nav li.active, .side-nav a.active, .side-nav .nav-item.active, .side-nav .nav-link.active {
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
.usr-page {
    padding: 30px 30px 50px;
    min-height: 100vh;
    position: relative;
    overflow: hidden;
}
.usr-page::before {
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
.usr-page > * { position: relative; z-index: 1; }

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

.btn-outline {
    background: rgba(255,255,255,0.8); color: var(--navy);
    border: 1.5px solid rgba(10,31,68,0.1);
    box-shadow: 0 8px 0 rgba(10,31,68,0.08), 0 12px 20px rgba(10,31,68,0.06);
}
.btn-outline:hover { background: rgba(255,255,255,1); color:var(--navy); box-shadow: 0 11px 0 rgba(10,31,68,0.08), 0 16px 25px rgba(10,31,68,0.08); }
.btn-outline:active { box-shadow: 0 3px 0 rgba(10,31,68,0.08), 0 5px 10px rgba(10,31,68,0.06); }

.btn-sm { padding: 9px 18px; font-size:12.5px; border-radius:12px; }

/* Icon action buttons */
.ibtn {
    width: 36px; height: 36px; border-radius: 10px;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: 13px; text-decoration: none; border: none; cursor: pointer;
    transition: all .25s cubic-bezier(0.2, 0.8, 0.2, 1);
    box-shadow: 0 4px 10px rgba(0,0,0,0.06), inset 0 -2px 4px rgba(0,0,0,0.05), inset 0 2px 4px rgba(255,255,255,0.8);
}
.ibtn:hover { 
    transform: translateY(-3px) scale(1.1); 
    box-shadow: 0 8px 15px rgba(0,0,0,0.1), inset 0 -2px 4px rgba(0,0,0,0.05), inset 0 2px 4px rgba(255,255,255,0.8);
}
.ibtn-edit   { background:rgba(10,171,138,.12); color:var(--teal); }
.ibtn-del    { background:rgba(220,38,38,.12);  color:var(--red);  }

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
   TABLE (3D Rows)
═══════════════════════════════════════════ */
.tbl { width:100%; border-collapse:separate; border-spacing: 0; }
.tbl thead th {
    padding: 14px 20px;
    font-size:10.5px; font-weight:800; letter-spacing:1.8px;
    text-transform:uppercase; color:var(--muted);
    background:rgba(10,31,68,.03);
    border-bottom: 1px solid rgba(10,31,68,0.06);
    white-space: nowrap;
    box-shadow: inset 0 -2px 4px rgba(10,31,68,0.03);
}
.tbl thead th:first-child { border-radius: var(--r-md) 0 0 0; }
.tbl thead th:last-child  { border-radius: 0 var(--r-md) 0 0; }

.tbl tbody td {
    padding: 16px 20px; font-size: 13.5px;
    border-bottom: 1px solid rgba(10,31,68,.04);
    vertical-align: middle;
    transition: all 0.3s;
}
.tbl tbody tr:last-child td { border-bottom:none; }
.tbl tbody tr { 
    transition: all 0.35s cubic-bezier(0.2, 0.8, 0.2, 1);
    transform-style: preserve-3d;
    position: relative;
}
.tbl tbody tr:hover { 
    background:rgba(46,141,232,.04); 
    transform: translateX(10px) scale(1.005);
    box-shadow: -10px 0 25px rgba(46,141,232,0.06);
}
.tbl tbody tr:hover td:first-child { border-radius: 14px 0 0 14px; }
.tbl tbody tr:hover td:last-child  { border-radius: 0 14px 14px 0; }

.cell-name { font-weight:700; color:var(--navy); font-size:14px; }
.cell-sub  { font-size:11.5px; color:var(--muted); margin-top:2px; font-weight: 500; }
.cell-date { font-size:13px; color:var(--sub); font-weight: 500; }

/* mini avatar in table */
.mav {
    width:38px; height:38px; border-radius:12px;
    display:inline-flex; align-items:center; justify-content:center;
    font-weight:800; font-size:13px; color:#fff;
    flex-shrink:0; 
    box-shadow: 0 10px 20px rgba(0,0,0,0.15), inset 0 -4px 8px rgba(0,0,0,0.15), inset 0 4px 8px rgba(255,255,255,0.3);
    transform: translateZ(20px);
    transition: transform 0.4s cubic-bezier(0.2, 0.8, 0.2, 1);
}
.tbl tbody tr:hover .mav {
    transform: translateZ(35px) rotate(-8deg) scale(1.15);
}

/* ═══════════════════════════════════════════
   BADGES
═══════════════════════════════════════════ */
.badge {
    display:inline-flex; align-items:center; gap:5px;
    padding: 5px 12px; border-radius:20px;
    font-size:11.5px; font-weight:700; white-space:nowrap;
    box-shadow: 0 4px 10px rgba(0,0,0,0.05);
    transition: transform 0.2s;
}
.tbl tbody tr:hover .badge { transform: scale(1.05); }

.b-active   { background:rgba(18,164,82,.12); color:var(--green); }
.b-inactive { background:rgba(220,38,38,.12); color:var(--red); }
.b-admin    { background:rgba(79,70,229,.12); color:var(--indigo); }
.b-manager  { background:rgba(10,171,138,.12); color:var(--teal); }
.b-cashier  { background:rgba(90,106,138,.12); color:var(--sub); }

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
.finput, .fselect {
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
.finput:focus, .fselect:focus {
    border-color: var(--blue); 
    box-shadow: 
        inset 5px 5px 12px rgba(10,31,68,0.05), 
        inset -5px -5px 12px rgba(255,255,255,0.9),
        0 0 0 4px rgba(22,86,184,.12),
        0 8px 20px rgba(22,86,184,0.08);
}
.finput::placeholder { color:var(--muted); }

.form-footer {
    display:flex; justify-content:flex-end; gap:12px;
    padding: 26px 0 0; margin-top:26px;
    border-top: 1px solid rgba(10,31,68,0.06);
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
        document.querySelector('.side-nav .logo'),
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
    const sidebars = document.querySelectorAll('.sidebar, #sidebar, .side-nav');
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
                if(e.target.closest('input, select, button, a, textarea')) return;
                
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

<div class="usr-page">

<!-- ── ALERTS ── -->
<?php if(isset($_SESSION['success'])): ?>
    <div class="alert-c alert-ok">
        <i class="fa-solid fa-circle-check"></i>
        <span><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></span>
    </div>
<?php endif; ?>
<?php if(isset($_SESSION['error'])): ?>
    <div class="alert-c alert-err">
        <i class="fa-solid fa-circle-exclamation"></i>
        <span><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></span>
    </div>
<?php endif; ?>

<?php
/* ══════════════════════════════════════════
   ADD / EDIT FORM
══════════════════════════════════════════ */
if ($action === 'add' || $action === 'edit'):
    $usr = ['username' => '', 'full_name' => '', 'email' => '', 'phone' => '', 'role' => 'Cashier', 'status' => 'Active'];
    if ($action === 'edit' && $id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $db = $stmt->fetch();
        if (!$db) {
            $_SESSION['error'] = "User not found.";
            header("Location: users.php");
            exit;
        }
        $usr = $db;
    }
?>

<div class="pg-topbar">
    <div>
        <div class="pg-eyebrow">Users</div>
        <div class="pg-title"><?php echo $action==='add' ? 'Add System User' : 'Edit User Account'; ?></div>
        <div class="pg-sub"><?php echo $action==='add' ? 'Create a new operator account with specific roles.' : 'Update credentials, roles, and account status.'; ?></div>
    </div>
    <a href="users.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Back to Users</a>
</div>

<div class="panel" style="animation-delay:.05s;">
    <div class="panel-head">
        <div>
            <div class="panel-title"><i class="fa-solid fa-user-pen" style="margin-right:8px;color:var(--sky);"></i>User Details</div>
            <div class="panel-sub">All fields marked * are required</div>
        </div>
    </div>
    <div style="padding:32px 30px 10px;">
        <form action="users.php?action=<?php echo $action; ?><?php echo ($action === 'edit') ? '&id='.$id : ''; ?>" method="POST">
            <div class="form-grid">
                <div>
                    <label class="flabel">Full Name <span style="color:var(--red);">*</span></label>
                    <input type="text" name="full_name" id="full_name" class="finput" value="<?php echo htmlspecialchars($usr['full_name']); ?>" required placeholder="e.g. Cabdullahi Maxamed">
                </div>
                <div>
                    <label class="flabel">Username <span style="color:var(--red);">*</span></label>
                    <input type="text" name="username" id="username" class="finput" value="<?php echo htmlspecialchars($usr['username']); ?>" required placeholder="e.g. cabdullahi">
                </div>
                <div>
                    <label class="flabel">Email Address <span style="color:var(--red);">*</span></label>
                    <input type="email" name="email" id="email" class="finput" value="<?php echo htmlspecialchars($usr['email']); ?>" required placeholder="email@example.com">
                </div>
                <div>
                    <label class="flabel">Phone Number</label>
                    <input type="text" name="phone" id="phone" class="finput" value="<?php echo htmlspecialchars($usr['phone'] ?? ''); ?>" placeholder="e.g. +252 61 XXXXXXX">
                </div>
                <div class="span2">
                    <label class="flabel">Password 
                        <?php if ($action === 'add'): ?>
                            <span style="color:var(--red);">*</span>
                        <?php else: ?>
                            <span style="font-weight:400;color:var(--muted);text-transform:none;">(Leave blank to keep current)</span>
                        <?php endif; ?>
                    </label>
                    <input type="password" name="password" id="password" class="finput" <?php echo ($action === 'add') ? 'required' : ''; ?> placeholder="••••••••">
                </div>
                <div>
                    <label class="flabel">System Role</label>
                    <select name="role" id="role" class="fselect">
                        <option value="Admin" <?php echo ($usr['role'] === 'Admin') ? 'selected' : ''; ?>>Admin</option>
                        <option value="Manager" <?php echo ($usr['role'] === 'Manager') ? 'selected' : ''; ?>>Manager</option>
                        <option value="Cashier" <?php echo ($usr['role'] === 'Cashier') ? 'selected' : ''; ?>>Cashier</option>
                    </select>
                </div>
                <div>
                    <label class="flabel">Account Status</label>
                    <select name="status" id="status" class="fselect">
                        <option value="Active" <?php echo ($usr['status'] === 'Active') ? 'selected' : ''; ?>>Active</option>
                        <option value="Inactive" <?php echo ($usr['status'] === 'Inactive') ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
            </div>

            <div class="form-footer">
                <a href="users.php" class="btn btn-outline">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i> <?php echo ($action === 'add') ? 'Create User' : 'Save Changes'; ?>
                </button>
            </div>
        </form>
    </div>
</div>

<?php
/* ══════════════════════════════════════════
   LIST VIEW
══════════════════════════════════════════ */
else:
    try {
        $users = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll();
    } catch (PDOException $e) {
        die("Error loading users: " . $e->getMessage());
    }
    $av_colors=['#1656b8','#0aab8a','#4f46e5','#d97706','#dc2626','#0891b2'];
?>

<div class="pg-topbar">
    <div>
        <div class="pg-eyebrow">Water Billing System</div>
        <div class="pg-title">User Management</div>
        <div class="pg-sub">Manage credentials, permissions, and roles for billing officers.</div>
    </div>
    <a href="users.php?action=add" class="btn btn-primary">
        <i class="fa-solid fa-user-plus"></i> Add New User
    </a>
</div>

<div class="panel" style="animation-delay:.08s;">
    <div style="overflow-x:auto; padding: 0 4px 4px;">
        <table class="tbl">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if(empty($users)): ?>
                <tr><td colspan="6"><div style="text-align:center;padding:45px 20px;color:var(--muted);font-size:13.5px;">
                    <i class="fa-solid fa-users-slash fa-2x" style="display:block;margin-bottom:12px;opacity:.25;"></i>
                    No users found. Get started by creating your first system user.
                </div></td></tr>
            <?php else: ?>
                <?php foreach($users as $u):
                    $color = $av_colors[$u['id']%count($av_colors)];
                    $init  = strtoupper(substr($u['full_name'],0,1));
                    
                    $role_class = 'b-cashier';
                    if ($u['role'] === 'Admin') $role_class = 'b-admin';
                    elseif ($u['role'] === 'Manager') $role_class = 'b-manager';
                    
                    $status_class = ($u['status'] === 'Active') ? 'b-active' : 'b-inactive';
                ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:12px;">
                            <div class="mav" style="background:linear-gradient(135deg, <?php echo $color; ?>, <?php echo $color; ?>dd);"><?php echo $init; ?></div>
                            <div>
                                <div class="cell-name"><?php echo htmlspecialchars($u['full_name']); ?></div>
                                <div class="cell-sub"><i class="fa-solid fa-envelope" style="margin-right:4px;"></i><?php echo htmlspecialchars($u['email']); ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span style="font-family:'DM Mono',monospace; font-size:13px; color:var(--sub); font-weight:600;">@<?php echo htmlspecialchars($u['username']); ?></span>
                    </td>
                    <td>
                        <span class="badge <?php echo $role_class; ?>"><?php echo htmlspecialchars($u['role']); ?></span>
                    </td>
                    <td>
                        <span class="badge <?php echo $status_class; ?>"><i class="fa-solid fa-circle" style="font-size:7px;"></i> <?php echo htmlspecialchars($u['status']); ?></span>
                    </td>
                    <td class="cell-date"><?php echo date('d M Y', strtotime($u['created_at'])); ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;justify-content:flex-end;">
                            <a href="users.php?action=edit&id=<?php echo $u['id']; ?>" class="ibtn ibtn-edit" title="Edit User">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </a>
                            <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                            <a href="users.php?action=delete&id=<?php echo $u['id']; ?>"
                               class="ibtn ibtn-del" title="Delete User"
                               onclick="return confirm('Are you sure you want to delete this user account? This action cannot be undone.');">
                                <i class="fa-solid fa-trash-can"></i>
                            </a>
                            <?php else: ?>
                            <span class="ibtn" style="background:rgba(10,31,68,.06); color:var(--muted); cursor:not-allowed; box-shadow: inset 2px 2px 5px rgba(0,0,0,0.05);" title="Cannot delete self">
                                <i class="fa-solid fa-lock"></i>
                            </span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php endif; ?>
</div><!-- /usr-page -->

<?php
require_once __DIR__ . '/includes/footer.php';
?>