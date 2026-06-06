<?php
// customers.php
require_once __DIR__ . '/includes/header.php';

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add' || $action === 'edit') {
        $full_name         = trim($_POST['full_name']);
        $phone_number      = trim($_POST['phone_number']);
        $address           = trim($_POST['address']);
        $customer_type     = $_POST['customer_type'] ?? 'metered';
        $status            = $_POST['status'] ?? 'Active';
        $registration_date = $_POST['registration_date'] ?? date('Y-m-d');
        $fixed_price       = ($customer_type === 'non_metered') ? (float)($_POST['fixed_price'] ?? 0.00) : null;
        $initial_balance   = isset($_POST['balance'])      ? (float)$_POST['balance']      : 0.00;
        $initial_reading   = isset($_POST['prev_reading']) ? (float)$_POST['prev_reading'] : 0.00;

        $errors = [];
        if (empty($full_name) || empty($phone_number) || empty($address))
            $errors[] = "Name, Phone, and Address fields are required.";
        if (!preg_match('/^[a-zA-Z\s]+$/', $full_name))
            $errors[] = "Full Name must contain only letters and spaces.";
        if (!preg_match('/^[0-9]+$/', $phone_number))
            $errors[] = "Phone Number must contain only numeric values.";

        if (empty($errors)) {
            $dup = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE phone_number = ? AND id != ?");
            $dup->execute([$phone_number, $id]);
            if ($dup->fetchColumn() > 0) $errors[] = "A customer with this phone number already exists.";

            $dup2 = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE full_name = ? AND phone_number = ? AND id != ?");
            $dup2->execute([$full_name, $phone_number, $id]);
            if ($dup2->fetchColumn() > 0) $errors[] = "A customer with the same name and phone number already exists.";
        }

        if (!empty($errors)) {
            $_SESSION['error'] = implode("<br>", $errors);
            $_SESSION['form_data'] = $_POST;
            header("Location: customers.php?action=$action" . ($action === 'edit' ? "&id=$id" : ""));
            exit;
        }

        try {
            if ($action === 'add') {
                $meter_number = null;
                if ($customer_type === 'metered') {
                    $nextId = $pdo->query("SELECT IFNULL(MAX(id), 0) + 1 FROM customers")->fetchColumn();
                    $meter_number = 'MTR-' . str_pad($nextId, 4, '0', STR_PAD_LEFT);
                }
                $stmt = $pdo->prepare("INSERT INTO customers (full_name,phone_number,address,customer_type,meter_number,fixed_price,balance,prev_reading,status,registration_date) VALUES (?,?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$full_name,$phone_number,$address,$customer_type,$meter_number,$fixed_price,$initial_balance,$initial_reading,$status,$registration_date]);
                $_SESSION['success'] = "Customer added successfully!";
            } else {
                $stmt = $pdo->prepare("UPDATE customers SET full_name=?,phone_number=?,address=?,customer_type=?,fixed_price=?,status=?,registration_date=? WHERE id=?");
                $stmt->execute([$full_name,$phone_number,$address,$customer_type,$fixed_price,$status,$registration_date,$id]);
                $_SESSION['success'] = "Customer updated successfully!";
            }
            header("Location: customers.php"); exit;
        } catch (PDOException $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    }
}

if ($action === 'delete' && $id > 0) {
    if ($_SESSION['role'] !== 'Admin' && $_SESSION['role'] !== 'Manager') {
        $_SESSION['error'] = "You do not have permission to delete customers.";
    } else {
        try {
            $pdo->prepare("DELETE FROM customers WHERE id=?")->execute([$id]);
            $_SESSION['success'] = "Customer deleted successfully!";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Cannot delete customer. They might have existing invoices or payments.";
        }
    }
    header("Location: customers.php"); exit;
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
.cust-page {
    padding: 30px 30px 50px;
    min-height: 100vh;
    position: relative;
    overflow: hidden;
}
.cust-page::before {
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
.cust-page > * { position: relative; z-index: 1; }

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

.btn-teal {
    background: linear-gradient(135deg,var(--teal),#0891b2);
    color:#fff; box-shadow: 0 8px 0 rgba(10,171,138,0.4), 0 12px 20px rgba(10,171,138,0.3);
}
.btn-teal:hover { filter:brightness(1.07); color:#fff; box-shadow: 0 11px 0 rgba(10,171,138,0.4), 0 16px 25px rgba(10,171,138,0.4); }
.btn-teal:active { box-shadow: 0 3px 0 rgba(10,171,138,0.4), 0 5px 10px rgba(10,171,138,0.3); }

.btn-sm { padding: 9px 18px; font-size:12.5px; border-radius:12px; }
.btn-danger-outline {
    background: rgba(255,245,245,0.8); color: var(--red);
    border: 1.5px solid rgba(220,38,38,.25);
    box-shadow: 0 8px 0 rgba(220,38,38,0.1), 0 12px 20px rgba(220,38,38,0.08);
}
.btn-danger-outline:hover { background: rgba(254,226,226,0.9); box-shadow: 0 11px 0 rgba(220,38,38,0.1), 0 16px 25px rgba(220,38,38,0.1); }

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
.ibtn-view   { background:rgba(22,86,184,.12);  color:var(--blue); }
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
   SEARCH BAR (3D Inputs)
═══════════════════════════════════════════ */
.search-row {
    display: flex; gap: 12px; flex-wrap: wrap;
    padding: 20px 22px;
}
.search-wrap {
    position: relative; flex: 1 1 260px;
}
.search-wrap i {
    position: absolute; left: 16px; top: 50%;
    transform: translateY(-50%); color: var(--muted); font-size: 14px;
    pointer-events: none;
    z-index: 2;
}
.inp, .sel {
    width: 100%;
    padding: 12px 16px 12px 42px;
    border: 1.5px solid var(--border); border-radius: var(--r-md);
    font-family: 'Sora',sans-serif; font-size: 13.5px;
    color: var(--text); 
    background: linear-gradient(145deg, rgba(240,244,249,0.6), rgba(255,255,255,0.9));
    outline: none;
    box-shadow: 
        inset 5px 5px 12px rgba(10,31,68,0.05), 
        inset -5px -5px 12px rgba(255,255,255,0.9),
        0 4px 10px rgba(10,31,68,0.03);
    transition: all .3s ease;
}
.sel { padding-left: 16px; cursor: pointer; min-width: 180px; }
.inp:focus, .sel:focus {
    border-color: var(--blue); 
    box-shadow: 
        inset 5px 5px 12px rgba(10,31,68,0.05), 
        inset -5px -5px 12px rgba(255,255,255,0.9),
        0 0 0 4px rgba(22,86,184,.12),
        0 8px 20px rgba(22,86,184,0.08);
}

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

.cell-id   { font-family:'DM Mono',monospace; font-size:12px; color:var(--muted); font-weight:600; }
.cell-name { font-weight:700; color:var(--navy); font-size:14px; }
.cell-sub  { font-size:11.5px; color:var(--muted); margin-top:2px; font-weight: 500; }
.cell-bal-ok  { font-family:'DM Mono',monospace; font-weight:800; color:var(--green); text-shadow: 0 2px 4px rgba(18,164,82,0.1); }
.cell-bal-due { font-family:'DM Mono',monospace; font-weight:800; color:var(--red); text-shadow: 0 2px 4px rgba(220,38,38,0.1); }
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
.b-metered  { background:rgba(22,86,184,.12); color:var(--blue); }
.b-fixed    { background:rgba(217,119,6,.12); color:var(--amber);}
.b-paid     { background:rgba(18,164,82,.12); color:var(--green); }
.b-pending  { background:rgba(217,119,6,.12); color:var(--amber); }
.b-partial  { background:rgba(79,70,229,.12); color:var(--indigo);}
.b-cash     { background:rgba(18,164,82,.12); color:var(--green); }
.b-mobile   { background:rgba(22,86,184,.12); color:var(--blue); }
.b-method   { background:rgba(90,106,138,.12);color:var(--sub); }

/* ═══════════════════════════════════════════
   PAGINATION (3D)
═══════════════════════════════════════════ */
.pag { display:flex; gap:6px; list-style:none; padding:0; margin:28px 0 0; justify-content:center; }
.pag li a, .pag li span {
    display:flex; align-items:center; justify-content:center;
    width:38px; height:38px; border-radius:var(--r-sm);
    border:1.5px solid var(--border); color:var(--sub);
    text-decoration:none; font-size:13px; font-weight:600;
    transition: all .25s;
    background: rgba(255,255,255,0.6);
    box-shadow: 0 4px 10px rgba(10,31,68,0.04), inset 0 -2px 4px rgba(10,31,68,0.04), inset 0 2px 4px rgba(255,255,255,0.9);
}
.pag li a:hover { 
    background:var(--surface); border-color:var(--blue); color:var(--blue); 
    transform: translateY(-2px);
    box-shadow: 0 8px 15px rgba(22,86,184,0.15);
}
.pag li.active span { 
    background: linear-gradient(135deg, var(--navy), var(--blue)); 
    border-color: transparent; color:#fff; 
    box-shadow: 0 8px 15px rgba(22,86,184,0.3), inset 0 -3px 6px rgba(0,0,0,0.2);
}
.pag li.disabled a { pointer-events:none; opacity:.4; }

/* ═══════════════════════════════════════════
   FORM (3D Inputs)
═══════════════════════════════════════════ */
.form-grid { display:grid; grid-template-columns:1fr 1fr; gap:22px; }
@media(max-width:680px){ .form-grid{ grid-template-columns:1fr; } }
.form-grid .span2 { grid-column: span 2; }
@media(max-width:680px){ .form-grid .span2{ grid-column:span 1; } }
.form-grid-3 { display:grid; grid-template-columns:1fr 1fr 1fr; gap:22px; }
@media(max-width:900px){ .form-grid-3{ grid-template-columns:1fr 1fr; } }
@media(max-width:560px){ .form-grid-3{ grid-template-columns:1fr; } }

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
.finput.disabled { opacity:.6; cursor:not-allowed; background: rgba(240,244,249,0.3); }
.finput.is-valid   { border-color:var(--green); box-shadow: inset 5px 5px 12px rgba(10,31,68,0.05), inset -5px -5px 12px rgba(255,255,255,0.9), 0 0 0 4px rgba(18,164,82,.12); }
.finput.is-invalid { border-color:var(--red); box-shadow: inset 5px 5px 12px rgba(10,31,68,0.05), inset -5px -5px 12px rgba(255,255,255,0.9), 0 0 0 4px rgba(220,38,38,.12); }
.ferr { font-size:11.5px; color:var(--red); margin-top:6px; display:none; font-weight: 600; }
.fhint{ font-size:11.5px; color:var(--muted); margin-top:6px; font-weight: 500; }

.form-footer {
    display:flex; justify-content:flex-end; gap:12px;
    padding: 26px 0 0; margin-top:26px;
    border-top: 1px solid rgba(10,31,68,0.06);
}

/* ═══════════════════════════════════════════
   PROFILE VIEW (3D Hero & Chips)
═══════════════════════════════════════════ */
.profile-hero {
    background: linear-gradient(135deg,var(--navy) 0%,var(--blue) 55%,#0891b2 100%);
    border-radius: var(--r-xl);
    padding: 32px 36px;
    margin-bottom: 26px;
    box-shadow: 
        0 30px 60px rgba(10, 31, 68, 0.25),
        inset 0 -5px 15px rgba(0,0,0,0.2), 
        inset 0 5px 15px rgba(255,255,255,0.1);
    position: relative; overflow: hidden;
    color: #fff;
    animation: slideDown .6s cubic-bezier(.23,1,.32,1) both;
    transform-style: preserve-3d;
}
.profile-hero::after {
    content:'';
    position:absolute; right:-20px; bottom:-30px;
    width:220px; height:220px;
    background: url('assets/images/logo.png') center/contain no-repeat;
    opacity:.06; pointer-events:none;
    filter: brightness(10) drop-shadow(0 0 20px rgba(255,255,255,0.2));
}
.profile-hero .rings { position:absolute; inset:0; pointer-events:none; }
.profile-hero .ring {
    position:absolute; border-radius:50%;
    border:1px solid rgba(255,255,255,.08);
}
.profile-hero .ring:nth-child(1){ width:220px;height:220px;top:-80px;left:-60px; }
.profile-hero .ring:nth-child(2){ width:320px;height:320px;top:-120px;left:-100px; }

.ph-av {
    width:76px; height:76px; border-radius:22px;
    display:flex; align-items:center; justify-content:center;
    font-weight:900; font-size:24px; color:var(--navy);
    background:rgba(255,255,255,.95);
    box-shadow: 0 15px 30px rgba(0,0,0,0.25), inset 0 -5px 10px rgba(0,0,0,0.1), inset 0 5px 10px rgba(255,255,255,0.8);
    flex-shrink:0;
    transform: translateZ(30px);
}
.ph-name {
    font-size:1.7rem; font-weight:900; letter-spacing:-.4px; line-height:1.1;
    text-shadow: 0 4px 10px rgba(0,0,0,0.2);
    transform: translateZ(20px);
}
.ph-tags { display:flex; gap:10px; flex-wrap:wrap; margin-top:10px; transform: translateZ(15px); }
.ph-tag {
    display:inline-flex; align-items:center; gap:6px;
    padding:5px 14px; border-radius:20px;
    font-size:11.5px; font-weight:700;
    background:rgba(255,255,255,.15); color:#fff;
    border:1px solid rgba(255,255,255,.2);
    backdrop-filter: blur(4px);
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}

/* 3 stat chips under hero */
.stat-chips {
    display: grid; grid-template-columns:1fr 1fr 1fr; gap:20px;
    margin-bottom: 26px;
    animation: riseUp .6s cubic-bezier(.23,1,.32,1) .1s both;
}
@media(max-width:680px){ .stat-chips{ grid-template-columns:1fr; } }
.chip {
    background: linear-gradient(145deg, #ffffff, #f0f4f9);
    border: 1px solid rgba(255,255,255,0.9);
    border-radius:var(--r-lg); padding:22px 24px;
    box-shadow:
        15px 15px 30px rgba(10, 31, 68, 0.08),
        -15px -15px 30px rgba(255, 255, 255, 0.95),
        inset 0 -5px 10px rgba(10, 31, 68, 0.04),
        inset 0 5px 10px rgba(255, 255, 255, 0.9);
    display:flex; align-items:center; gap:16px;
    transition: transform .3s cubic-bezier(0.2, 0.8, 0.2, 1), box-shadow .3s;
    transform-style: preserve-3d;
}
.chip:hover { 
    transform: translateY(-6px) scale(1.02); 
    box-shadow:
        25px 25px 50px rgba(10, 31, 68, 0.12),
        -25px -25px 50px rgba(255, 255, 255, 1),
        inset 0 -8px 15px rgba(10, 31, 68, 0.06),
        inset 0 8px 15px rgba(255, 255, 255, 1);
}
.chip-icon {
    width:52px; height:52px; border-radius:16px;
    display:flex; align-items:center; justify-content:center;
    font-size:1.25rem; flex-shrink:0;
    box-shadow: 0 10px 20px rgba(0,0,0,0.1), inset 0 -4px 8px rgba(0,0,0,0.08), inset 0 4px 8px rgba(255,255,255,0.5);
    transform: translateZ(25px);
}
.chip-label { font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:1.5px; color:var(--muted); margin-bottom:4px; }
.chip-val   { font-size:1.6rem; font-weight:900; color:var(--navy); line-height:1; letter-spacing:-.5px; text-shadow: 0 3px 6px rgba(10,31,68,0.08); }
.chip-sub   { font-size:12px; color:var(--muted); margin-top:3px; font-weight: 500; }

/* profile 2-col layout */
.profile-grid { display:grid; grid-template-columns:380px 1fr; gap:24px; }
@media(max-width:1000px){ .profile-grid{ grid-template-columns:1fr; } }

/* info card rows */
.info-rows { padding: 6px 0; }
.info-row {
    display:flex; align-items:center; gap:14px;
    padding: 16px 24px;
    border-bottom: 1px solid rgba(10,31,68,.04);
    transition: all 0.25s;
}
.info-row:hover {
    background: rgba(46,141,232,0.03);
    transform: translateX(6px);
}
.info-row:last-child { border-bottom:none; }
.ir-icon {
    width:38px; height:38px; border-radius:11px;
    display:flex; align-items:center; justify-content:center;
    font-size:13.5px; flex-shrink:0;
    box-shadow: 0 6px 12px rgba(0,0,0,0.08), inset 0 -3px 6px rgba(0,0,0,0.06), inset 0 3px 6px rgba(255,255,255,0.6);
    transform: translateZ(10px);
}
.ir-label { font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:1.2px; color:var(--muted); }
.ir-val   { font-size:14px; font-weight:700; color:var(--navy); margin-top:2px; }

/* small table inside profile */
.stbl { width:100%; border-collapse:separate; border-spacing: 0; }
.stbl thead th {
    padding:12px 20px; font-size:10.5px; font-weight:800;
    letter-spacing:1.8px; text-transform:uppercase; color:var(--muted);
    background:rgba(10,31,68,.03); border-bottom:1px solid var(--border);
    box-shadow: inset 0 -2px 4px rgba(10,31,68,0.03);
}
.stbl thead th:first-child { border-radius: var(--r-md) 0 0 0; }
.stbl thead th:last-child  { border-radius: 0 var(--r-md) 0 0; }

.stbl tbody td {
    padding:14px 20px; font-size:13.5px;
    border-bottom:1px solid rgba(10,31,68,.04); vertical-align:middle;
    transition: all 0.3s;
}
.stbl tbody tr:last-child td { border-bottom:none; }
.stbl tbody tr {
    transition: all 0.3s cubic-bezier(0.2, 0.8, 0.2, 1);
    transform-style: preserve-3d;
}
.stbl tbody tr:hover { 
    background:rgba(46,141,232,.04); 
    transform: translateX(8px);
    box-shadow: -8px 0 15px rgba(46,141,232,0.06);
}
.empty-s { text-align:center; padding:36px 20px; color:var(--muted); font-size:13.5px; }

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

<!-- ══════════ SIDEBAR LOGO INJECTION ══════════ -->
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
        document.querySelectorAll('.panel, .chip').forEach(card => {
            card.addEventListener('mousemove', (e) => {
                // Prevent tilt if hovering over interactive elements
                if(e.target.closest('input, select, button, a, textarea')) return;
                
                const rect = card.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                const centerX = rect.width / 2;
                const centerY = rect.height / 2;

                const rotateX = ((y - centerY) / centerY) * -4; 
                const rotateY = ((x - centerX) / centerX) * 4;

                card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale3d(1.01, 1.01, 1.01)`;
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

<div class="cust-page">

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
        <span><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></span>
    </div>
<?php endif; ?>

<?php
/* ══════════════════════════════════════════
   ADD / EDIT FORM
══════════════════════════════════════════ */
if ($action === 'add' || $action === 'edit'):
    $cust = ['full_name'=>'','phone_number'=>'','address'=>'','customer_type'=>'metered','meter_number'=>'','fixed_price'=>'','status'=>'Active','registration_date'=>date('Y-m-d'),'balance'=>'0.00','prev_reading'=>'0.00'];
    if ($action === 'edit' && $id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM customers WHERE id=?");
        $stmt->execute([$id]);
        $db = $stmt->fetch();
        if (!$db) { $_SESSION['error']="Customer not found."; header("Location: customers.php"); exit; }
        $cust = $db;
    }
    if (isset($_SESSION['form_data'])) { $cust = array_merge($cust,$_SESSION['form_data']); unset($_SESSION['form_data']); }
?>

<div class="pg-topbar">
    <div>
        <div class="pg-eyebrow">Customers</div>
        <div class="pg-title"><?php echo $action==='add' ? 'Add New Customer' : 'Edit Customer'; ?></div>
        <div class="pg-sub"><?php echo $action==='add' ? 'Create a new consumer profile.' : 'Modify existing customer information.'; ?></div>
    </div>
    <a href="customers.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Back to List</a>
</div>

<div class="panel" style="animation-delay:.05s;">
    <div class="panel-head">
        <div>
            <div class="panel-title"><i class="fa-solid fa-user-pen" style="margin-right:8px;color:var(--sky);"></i>Customer Details</div>
            <div class="panel-sub">All fields marked * are required</div>
        </div>
    </div>
    <div style="padding:32px 30px 10px;">
        <form action="customers.php?action=<?php echo $action; ?><?php echo $action==='edit'?"&id=$id":''; ?>" method="POST" novalidate>
            <div class="form-grid">

                <div>
                    <label class="flabel">Full Name <span style="color:var(--red);">*</span></label>
                    <input type="text" name="full_name" id="full_name" class="finput"
                           value="<?php echo htmlspecialchars($cust['full_name']); ?>"
                           placeholder="e.g. Maxamed Cali" required>
                    <div class="ferr" id="fn_err">Only letters and spaces allowed.</div>
                </div>

                <div>
                    <label class="flabel">Phone Number <span style="color:var(--red);">*</span></label>
                    <input type="text" name="phone_number" id="phone_number" class="finput"
                           value="<?php echo htmlspecialchars($cust['phone_number']); ?>"
                           placeholder="e.g. 25261XXXXXXX" required>
                    <div class="ferr" id="ph_err">Only numeric values allowed.</div>
                </div>

                <div class="span2">
                    <label class="flabel">Address <span style="color:var(--red);">*</span></label>
                    <input type="text" name="address" id="address" class="finput"
                           value="<?php echo htmlspecialchars($cust['address']); ?>"
                           placeholder="e.g. Hodan, Mogadishu" required>
                </div>

                <div>
                    <label class="flabel">Customer Type <span style="color:var(--red);">*</span></label>
                    <select name="customer_type" id="customer_type" class="fselect" onchange="toggleFields()">
                        <option value="metered"    <?php echo $cust['customer_type']==='metered'    ?'selected':''; ?>>Metered Customer</option>
                        <option value="non_metered"<?php echo $cust['customer_type']==='non_metered'?'selected':''; ?>>Non-Metered Customer</option>
                    </select>
                </div>

                <div id="fixed_price_div" style="display:<?php echo $cust['customer_type']==='non_metered'?'block':'none'; ?>;">
                    <label class="flabel">Fixed Monthly Price (<?php echo htmlspecialchars($sys_settings['currency']??'$'); ?>) <span style="color:var(--red);">*</span></label>
                    <input type="number" step="0.01" name="fixed_price" id="fixed_price" class="finput"
                           value="<?php echo htmlspecialchars($cust['fixed_price']??''); ?>" placeholder="e.g. 15.00">
                </div>

                <?php if($action==='edit' && $cust['customer_type']==='metered'): ?>
                <div>
                    <label class="flabel">Meter Number</label>
                    <input type="text" class="finput disabled" value="<?php echo htmlspecialchars($cust['meter_number']??''); ?>" disabled>
                    <div class="fhint">Auto-assigned — cannot be changed.</div>
                </div>
                <?php endif; ?>

            </div>

            <div class="form-grid-3" style="margin-top:24px;">
                <div>
                    <label class="flabel">Status</label>
                    <select name="status" class="fselect">
                        <option value="Active"   <?php echo $cust['status']==='Active'  ?'selected':''; ?>>Active</option>
                        <option value="Inactive" <?php echo $cust['status']==='Inactive'?'selected':''; ?>>Inactive</option>
                    </select>
                </div>
                <div>
                    <label class="flabel">Registration Date</label>
                    <input type="date" name="registration_date" class="finput" value="<?php echo htmlspecialchars($cust['registration_date']); ?>">
                </div>
                <?php if($action==='add'): ?>
                <div id="prev_reading_div" style="display:<?php echo $cust['customer_type']==='metered'?'block':'none'; ?>;">
                    <label class="flabel">Initial Meter Reading (m³)</label>
                    <input type="number" step="0.01" name="prev_reading" class="finput"
                           value="<?php echo htmlspecialchars($cust['prev_reading']??'0.00'); ?>" min="0">
                </div>
                <div>
                    <label class="flabel">Initial Balance (<?php echo htmlspecialchars($sys_settings['currency']??'$'); ?>)</label>
                    <input type="number" step="0.01" name="balance" class="finput"
                           value="<?php echo htmlspecialchars($cust['balance']??'0.00'); ?>">
                </div>
                <?php endif; ?>
            </div>

            <div class="form-footer">
                <a href="customers.php" class="btn btn-outline">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i> Save Customer
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded',function(){
    const fn  = document.getElementById('full_name');
    const ph  = document.getElementById('phone_number');
    const fne = document.getElementById('fn_err');
    const phe = document.getElementById('ph_err');

    function val(inp,regex,errEl){
        if(!inp.value){ inp.classList.remove('is-invalid','is-valid'); errEl.style.display='none'; return true; }
        const ok = regex.test(inp.value);
        inp.classList.toggle('is-invalid',!ok);
        inp.classList.toggle('is-valid',ok);
        errEl.style.display = ok?'none':'block';
        return ok;
    }
    fn.addEventListener('input',()=>val(fn,/^[a-zA-Z\s]+$/,fne));
    ph.addEventListener('input',()=>val(ph,/^[0-9]+$/,phe));

    document.querySelector('form').addEventListener('submit',function(e){
        if(!val(fn,/^[a-zA-Z\s]+$/,fne)||!val(ph,/^[0-9]+$/,phe)) e.preventDefault();
    });

    window.toggleFields = function(){
        const t = document.getElementById('customer_type').value;
        document.getElementById('fixed_price_div').style.display  = t==='non_metered'?'block':'none';
        const pr = document.getElementById('prev_reading_div');
        if(pr) pr.style.display = t==='metered'?'block':'none';
    };
});
</script>

<?php
/* ══════════════════════════════════════════
   PROFILE VIEW
══════════════════════════════════════════ */
elseif ($action === 'view' && $id > 0):
    try {
        $stmt = $pdo->prepare("SELECT * FROM customers WHERE id=?");
        $stmt->execute([$id]); $cust=$stmt->fetch();
        if(!$cust){ $_SESSION['error']="Customer not found."; header("Location: customers.php"); exit; }

        $inv_s = $pdo->prepare("SELECT COUNT(*) as ti, COALESCE(SUM(total_amount),0) as tb FROM invoices WHERE customer_id=?");
        $inv_s->execute([$id]); $inv_stats=$inv_s->fetch();

        $pay_stats=['total_payments'=>0,'total_paid'=>0];
        try {
            $ps=$pdo->prepare("SELECT COUNT(*) as total_payments, COALESCE(SUM(amount),0) as total_paid FROM payments WHERE customer_id=?");
            $ps->execute([$id]); $pay_stats=$ps->fetch();
        } catch(PDOException $e){}

        $ri=$pdo->prepare("SELECT invoice_number,created_at,total_amount,status FROM invoices WHERE customer_id=? ORDER BY created_at DESC LIMIT 5");
        $ri->execute([$id]); $recent_inv=$ri->fetchAll();

        $rp=$pdo->prepare("SELECT id,amount,payment_date,method FROM payments WHERE customer_id=? ORDER BY payment_date DESC LIMIT 5");
        $rp->execute([$id]); $recent_pay=$rp->fetchAll();
    } catch(PDOException $e){ die("Error: ".$e->getMessage()); }

    $currency = htmlspecialchars($sys_settings['currency']??'$');
    $parts    = explode(' ',trim($cust['full_name']));
    $initials = count($parts)>=2 ? strtoupper(substr($parts[0],0,1).substr($parts[1],0,1)) : strtoupper(substr($cust['full_name'],0,2));
    $av_colors=['#1656b8','#0aab8a','#4f46e5','#d97706','#dc2626','#0891b2'];
    $av_color  = $av_colors[$cust['id']%count($av_colors)];
?>

<!-- PROFILE HERO -->
<div class="profile-hero">
    <div class="rings">
        <div class="ring"></div>
        <div class="ring"></div>
    </div>
    <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:16px;position:relative;z-index:1;">
        <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
            <a href="customers.php" style="color:rgba(255,255,255,.8);font-size:13px;text-decoration:none;display:flex;align-items:center;gap:6px;padding:10px 16px;background:rgba(255,255,255,.15);border-radius:12px;border:1px solid rgba(255,255,255,.2);transition:all .2s;backdrop-filter:blur(4px);" onmouseover="this.style.background='rgba(255,255,255,.25)'" onmouseout="this.style.background='rgba(255,255,255,.15)'">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <div class="ph-av"><?php echo $initials; ?></div>
            <div>
                <div class="ph-name"><?php echo htmlspecialchars($cust['full_name']); ?></div>
                <div style="font-size:12.5px;color:rgba(255,255,255,.7);margin-top:4px;font-weight:600;">
                    ID: CUST-<?php echo str_pad($cust['id'],4,'0',STR_PAD_LEFT); ?>
                </div>
                <div class="ph-tags">
                    <span class="ph-tag"><i class="fa-solid fa-circle" style="font-size:7px;<?php echo $cust['status']==='Active'?'color:#4ade80;':'color:#f87171;';?>"></i> <?php echo $cust['status']; ?></span>
                    <?php if($cust['customer_type']==='metered'): ?>
                        <span class="ph-tag"><i class="fa-solid fa-gauge-high"></i> Metered &bull; <?php echo htmlspecialchars($cust['meter_number']); ?></span>
                    <?php else: ?>
                        <span class="ph-tag"><i class="fa-solid fa-tag"></i> Fixed Rate &bull; <?php echo $currency.number_format($cust['fixed_price'],2); ?>/mo</span>
                    <?php endif; ?>
                    <span class="ph-tag"><i class="fa-solid fa-calendar-days"></i> Since <?php echo date('M Y',strtotime($cust['registration_date'])); ?></span>
                </div>
            </div>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <a href="invoices.php?action=create" class="btn btn-outline btn-sm" style="background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.25);color:#fff;backdrop-filter:blur(4px);">
                <i class="fa-solid fa-file-invoice-dollar"></i> New Invoice
            </a>
            <a href="payments.php?action=record" class="btn btn-outline btn-sm" style="background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.25);color:#fff;backdrop-filter:blur(4px);">
                <i class="fa-solid fa-money-bill-wave"></i> Record Payment
            </a>
            <a href="customers.php?action=edit&id=<?php echo $cust['id']; ?>" class="btn btn-outline btn-sm" style="background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.25);color:#fff;backdrop-filter:blur(4px);">
                <i class="fa-solid fa-pen-to-square"></i> Edit
            </a>
        </div>
    </div>
</div>

<!-- STAT CHIPS -->
<div class="stat-chips">
    <div class="chip">
        <div class="chip-icon" style="background:rgba(22,86,184,.12);color:var(--blue);">
            <i class="fa-solid fa-file-invoice fa-lg"></i>
        </div>
        <div>
            <div class="chip-label">Total Invoices</div>
            <div class="chip-val"><?php echo number_format($inv_stats['ti']); ?></div>
            <div class="chip-sub">Billed: <?php echo $currency.number_format($inv_stats['tb'],2); ?></div>
        </div>
    </div>
    <div class="chip">
        <div class="chip-icon" style="background:rgba(10,171,138,.12);color:var(--teal);">
            <i class="fa-solid fa-money-bill-wave fa-lg"></i>
        </div>
        <div>
            <div class="chip-label">Total Payments</div>
            <div class="chip-val"><?php echo number_format($pay_stats['total_payments']); ?></div>
            <div class="chip-sub">Collected: <?php echo $currency.number_format($pay_stats['total_paid'],2); ?></div>
        </div>
    </div>
    <div class="chip" style="<?php echo $cust['balance']>0?'border-left:4px solid var(--red);':''; ?>">
        <div class="chip-icon" style="background:<?php echo $cust['balance']>0?'rgba(220,38,38,.12)':'rgba(18,164,82,.12)'; ?>;color:<?php echo $cust['balance']>0?'var(--red)':'var(--green)'; ?>;">
            <i class="fa-solid fa-scale-balanced fa-lg"></i>
        </div>
        <div>
            <div class="chip-label">Outstanding</div>
            <div class="chip-val" style="color:<?php echo $cust['balance']>0?'var(--red)':'var(--green)'; ?>;">
                <?php echo $currency.number_format($cust['balance'],2); ?>
            </div>
            <div class="chip-sub"><?php echo $cust['balance']>0?'Payment pending':'Account clear'; ?></div>
        </div>
    </div>
</div>

<!-- PROFILE GRID -->
<div class="profile-grid">

    <!-- LEFT: Info panels -->
    <div>
        <div class="panel" style="margin-bottom:20px;">
            <div class="panel-head">
                <div>
                    <div class="panel-title"><i class="fa-solid fa-address-book" style="margin-right:8px;color:var(--sky);"></i>Contact Info</div>
                </div>
            </div>
            <div class="info-rows">
                <div class="info-row">
                    <div class="ir-icon" style="background:rgba(22,86,184,.12);color:var(--blue);"><i class="fa-solid fa-phone"></i></div>
                    <div><div class="ir-label">Phone</div><div class="ir-val"><?php echo htmlspecialchars($cust['phone_number']); ?></div></div>
                </div>
                <div class="info-row">
                    <div class="ir-icon" style="background:rgba(220,38,38,.12);color:var(--red);"><i class="fa-solid fa-location-dot"></i></div>
                    <div><div class="ir-label">Address</div><div class="ir-val"><?php echo htmlspecialchars($cust['address']); ?></div></div>
                </div>
                <div class="info-row">
                    <div class="ir-icon" style="background:rgba(79,70,229,.12);color:var(--indigo);"><i class="fa-solid fa-calendar-plus"></i></div>
                    <div><div class="ir-label">Registered</div><div class="ir-val"><?php echo date('d M Y',strtotime($cust['registration_date'])); ?></div></div>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div><div class="panel-title"><i class="fa-solid fa-gauge-high" style="margin-right:8px;color:var(--teal);"></i>Service Details</div></div>
            </div>
            <div class="info-rows">
                <?php if($cust['customer_type']==='metered'): ?>
                    <div class="info-row">
                        <div class="ir-icon" style="background:rgba(217,119,6,.12);color:var(--amber);"><i class="fa-solid fa-gauge"></i></div>
                        <div><div class="ir-label">Meter Number</div><div class="ir-val"><?php echo htmlspecialchars($cust['meter_number']); ?></div></div>
                    </div>
                    <div class="info-row">
                        <div class="ir-icon" style="background:rgba(10,171,138,.12);color:var(--teal);"><i class="fa-solid fa-droplet"></i></div>
                        <div><div class="ir-label">Last Reading</div><div class="ir-val"><?php echo number_format($cust['prev_reading'],2); ?> m³</div></div>
                    </div>
                <?php else: ?>
                    <div class="info-row">
                        <div class="ir-icon" style="background:rgba(10,171,138,.12);color:var(--teal);"><i class="fa-solid fa-tag"></i></div>
                        <div>
                            <div class="ir-label">Monthly Fixed Price</div>
                            <div class="ir-val" style="font-size:1.3rem;color:var(--blue);"><?php echo $currency.number_format($cust['fixed_price'],2); ?></div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- RIGHT: Activity tables -->
    <div>
        <div class="panel" style="margin-bottom:20px;">
            <div class="panel-head">
                <div><div class="panel-title"><i class="fa-solid fa-receipt" style="margin-right:8px;color:var(--sky);"></i>Recent Invoices</div></div>
                <a href="invoices.php?search=<?php echo urlencode($cust['full_name']); ?>" class="btn btn-outline btn-sm">View all →</a>
            </div>
            <?php if(empty($recent_inv)): ?>
                <div class="empty-s"><i class="fa-solid fa-file-invoice fa-2x" style="display:block;margin-bottom:10px;opacity:.25;"></i>No invoices yet</div>
            <?php else: ?>
            <div style="overflow-x:auto; padding: 0 4px 4px;">
                <table class="stbl">
                    <thead><tr><th>Invoice #</th><th>Date</th><th>Amount</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach($recent_inv as $inv): ?>
                    <tr>
                        <td style="font-weight:700;color:var(--blue);"><?php echo htmlspecialchars($inv['invoice_number']); ?></td>
                        <td style="font-size:12.5px;color:var(--sub);font-weight:500;"><?php echo date('d M Y',strtotime($inv['created_at'])); ?></td>
                        <td style="font-family:'DM Mono',monospace;font-weight:800;"><?php echo $currency.number_format($inv['total_amount'],2); ?></td>
                        <td>
                            <?php if($inv['status']==='Paid'): ?>
                                <span class="badge b-paid"><i class="fa-solid fa-circle-check"></i> Paid</span>
                            <?php elseif($inv['status']==='Partial'): ?>
                                <span class="badge b-partial"><i class="fa-solid fa-circle-half-stroke"></i> Partial</span>
                            <?php else: ?>
                                <span class="badge b-pending"><i class="fa-solid fa-clock"></i> Pending</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div><div class="panel-title"><i class="fa-solid fa-hand-holding-dollar" style="margin-right:8px;color:var(--teal);"></i>Recent Payments</div></div>
                <a href="payments.php?search=<?php echo urlencode($cust['full_name']); ?>" class="btn btn-outline btn-sm">View all →</a>
            </div>
            <?php if(empty($recent_pay)): ?>
                <div class="empty-s"><i class="fa-solid fa-money-bill-wave fa-2x" style="display:block;margin-bottom:10px;opacity:.25;"></i>No payments yet</div>
            <?php else: ?>
            <div style="overflow-x:auto; padding: 0 4px 4px;">
                <table class="stbl">
                    <thead><tr><th>Receipt #</th><th>Date</th><th>Method</th><th>Amount</th></tr></thead>
                    <tbody>
                    <?php foreach($recent_pay as $pay):
                        $ml = strtolower($pay['method']);
                        $mc = (strpos($ml,'mobile')!==false||strpos($ml,'money')!==false)?'b-mobile':(strpos($ml,'cash')!==false?'b-cash':'b-method');
                    ?>
                    <tr>
                        <td style="font-weight:700;color:var(--teal);">#<?php echo $pay['id']; ?></td>
                        <td style="font-size:12.5px;color:var(--sub);font-weight:500;"><?php echo date('d M Y',strtotime($pay['payment_date'])); ?></td>
                        <td><span class="badge <?php echo $mc; ?>"><?php echo htmlspecialchars($pay['method']); ?></span></td>
                        <td class="cell-bal-ok">+<?php echo $currency.number_format($pay['amount'],2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

</div><!-- /profile-grid -->

<?php
/* ══════════════════════════════════════════
   LIST VIEW
══════════════════════════════════════════ */
else:
    $search              = $_GET['search'] ?? '';
    $customer_type_filter= $_GET['customer_type'] ?? '';
    $search_query        = "%$search%";
    $limit  = 10;
    $page   = max(1,(int)($_GET['page']??1));
    $offset = ($page-1)*$limit;

    try {
        $wh=[]; $pr=[];
        if($search!==''){
            $wh[]="(full_name LIKE ? OR phone_number LIKE ? OR meter_number = ?)";
            $pr[]=$search_query; $pr[]=$search_query; $pr[]=$search;
        }
        if($customer_type_filter!==''){
            $wh[]="customer_type=?"; $pr[]=$customer_type_filter;
        }
        $wsql = count($wh)>0 ? "WHERE ".implode(" AND ",$wh) : "";

        $cnt = $pdo->prepare("SELECT COUNT(*) FROM customers $wsql");
        $cnt->execute($pr); $total_rows=$cnt->fetchColumn();

        $lst = $pdo->prepare("SELECT * FROM customers $wsql ORDER BY id DESC LIMIT $limit OFFSET $offset");
        $lst->execute($pr); $customers=$lst->fetchAll();

        $total_pages = ceil($total_rows/$limit);
    } catch(PDOException $e){ die("Error: ".$e->getMessage()); }
    $av_colors=['#1656b8','#0aab8a','#4f46e5','#d97706','#dc2626','#0891b2'];
?>

<div class="pg-topbar">
    <div>
        <div class="pg-eyebrow">Water Billing System</div>
        <div class="pg-title">Customers</div>
        <div class="pg-sub">Manage consumers, status, and track meter balances.</div>
    </div>
    <a href="customers.php?action=add" class="btn btn-primary">
        <i class="fa-solid fa-user-plus"></i> Add Customer
    </a>
</div>

<!-- Search panel -->
<div class="panel" style="margin-bottom:22px;animation-delay:.04s;">
    <form action="customers.php" method="GET">
        <input type="hidden" name="action" value="list">
        <div class="search-row">
            <div class="search-wrap" style="flex:2 1 260px;">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="search" class="inp" style="padding-left:42px;"
                       value="<?php echo htmlspecialchars($search); ?>"
                       placeholder="Search by name, phone, or meter number…">
            </div>
            <select name="customer_type" class="sel">
                <option value="">All Customer Types</option>
                <option value="metered"    <?php echo $customer_type_filter==='metered'    ?'selected':''; ?>>Metered</option>
                <option value="non_metered"<?php echo $customer_type_filter==='non_metered'?'selected':''; ?>>Non-Metered</option>
            </select>
            <button type="submit" class="btn btn-primary" style="padding:12px 24px;">
                <i class="fa-solid fa-filter"></i> Filter
            </button>
            <?php if($search||$customer_type_filter): ?>
            <a href="customers.php" class="btn btn-outline" style="padding:12px 18px;">
                <i class="fa-solid fa-xmark"></i> Clear
            </a>
            <?php endif; ?>
        </div>
    </form>
    <?php if($total_rows>0): ?>
    <div style="padding:0 22px 16px;font-size:12.5px;color:var(--muted);font-weight:600;">
        Showing <?php echo min($offset+1,$total_rows); ?>–<?php echo min($offset+$limit,$total_rows); ?> of <?php echo number_format($total_rows); ?> customer<?php echo $total_rows!=1?'s':''; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Table panel -->
<div class="panel" style="animation-delay:.08s;">
    <div style="overflow-x:auto; padding: 0 4px 4px;">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Customer ID</th>
                    <th>Customer</th>
                    <th>Meter / Type</th>
                    <th>Balance</th>
                    <th>Status</th>
                    <th>Registered</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if(empty($customers)): ?>
                <tr><td colspan="7"><div style="text-align:center;padding:45px 20px;color:var(--muted);font-size:13.5px;">
                    <i class="fa-solid fa-users-slash fa-2x" style="display:block;margin-bottom:12px;opacity:.25;"></i>
                    No customers found<?php echo $search?" matching \"".htmlspecialchars($search)."\"":""; ?>.
                </div></td></tr>
            <?php else: ?>
                <?php foreach($customers as $c):
                    $fid   = 'CUST-'.str_pad($c['id'],4,'0',STR_PAD_LEFT);
                    $color = $av_colors[$c['id']%count($av_colors)];
                    $init  = strtoupper(substr($c['full_name'],0,1));
                    $due   = $c['balance']>0;
                ?>
                <tr>
                    <td class="cell-id"><?php echo $fid; ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:12px;">
                            <div class="mav" style="background:linear-gradient(135deg, <?php echo $color; ?>, <?php echo $color; ?>dd);"><?php echo $init; ?></div>
                            <div>
                                <div class="cell-name"><?php echo htmlspecialchars($c['full_name']); ?></div>
                                <div class="cell-sub"><i class="fa-solid fa-phone" style="margin-right:4px;"></i><?php echo htmlspecialchars($c['phone_number']); ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <?php if($c['customer_type']==='metered'): ?>
                            <span class="badge b-metered"><i class="fa-solid fa-gauge"></i> <?php echo htmlspecialchars($c['meter_number']??'—'); ?></span>
                        <?php else: ?>
                            <span class="badge b-fixed"><i class="fa-solid fa-tag"></i> Non-Metered</span>
                            <div style="font-size:12px;font-weight:800;color:var(--blue);margin-top:5px;">
                                Fixed: <?php echo htmlspecialchars($sys_settings['currency']??'$').number_format($c['fixed_price'],2); ?>/mo
                            </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="<?php echo $due?'cell-bal-due':'cell-bal-ok'; ?>">
                            <?php echo ($due?'':'').htmlspecialchars($sys_settings['currency']??'$').number_format($c['balance'],2); ?>
                        </span>
                    </td>
                    <td>
                        <?php if($c['status']==='Active'): ?>
                            <span class="badge b-active"><i class="fa-solid fa-circle" style="font-size:7px;"></i> Active</span>
                        <?php else: ?>
                            <span class="badge b-inactive"><i class="fa-solid fa-circle" style="font-size:7px;"></i> Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td class="cell-date"><?php echo date('d M Y',strtotime($c['registration_date'])); ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;justify-content:flex-end;">
                            <a href="customers.php?action=view&id=<?php echo $c['id']; ?>" class="ibtn ibtn-view" title="View Profile">
                                <i class="fa-solid fa-eye"></i>
                            </a>
                            <a href="customers.php?action=edit&id=<?php echo $c['id']; ?>" class="ibtn ibtn-edit" title="Edit">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </a>
                            <?php if($_SESSION['role']==='Admin'||$_SESSION['role']==='Manager'): ?>
                            <a href="customers.php?action=delete&id=<?php echo $c['id']; ?>"
                               class="ibtn ibtn-del" title="Delete"
                               onclick="return confirm('Delete this customer? This cannot be undone.');">
                                <i class="fa-solid fa-trash-can"></i>
                            </a>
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

<!-- Pagination -->
<?php if($total_pages>1): ?>
<ul class="pag">
    <li class="<?php echo $page<=1?'disabled':''; ?>">
        <a href="customers.php?search=<?php echo urlencode($search); ?>&customer_type=<?php echo urlencode($customer_type_filter); ?>&page=<?php echo $page-1; ?>">
            <i class="fa-solid fa-chevron-left"></i>
        </a>
    </li>
    <?php for($i=1;$i<=$total_pages;$i++): ?>
    <li class="<?php echo $page==$i?'active':''; ?>">
        <a href="customers.php?search=<?php echo urlencode($search); ?>&customer_type=<?php echo urlencode($customer_type_filter); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
    </li>
    <?php endfor; ?>
    <li class="<?php echo $page>=$total_pages?'disabled':''; ?>">
        <a href="customers.php?search=<?php echo urlencode($search); ?>&customer_type=<?php echo urlencode($customer_type_filter); ?>&page=<?php echo $page+1; ?>">
            <i class="fa-solid fa-chevron-right"></i>
        </a>
    </li>
</ul>
<?php endif; ?>

<?php endif; ?>
</div><!-- /cust-page -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>