<?php
// invoices.php
require_once __DIR__ . '/includes/header.php';

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle Invoice Generation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'create') {
    $customer_id = (int)$_POST['customer_id'];
    $customer_type = $_POST['customer_type'] ?? 'metered'; 
    $due_date = $_POST['due_date'] ?? date('Y-m-d', strtotime('+' . ($sys_settings['due_days'] ?? 15) . ' days'));
    
    // Initialize variables
    $previous_reading = 0;
    $current_reading = 0;
    $consumption = 0;
    $unit_price = 0;
    $current_amount = 0;
    $item_desc = "";

    try {
        // Fetch customer details again to ensure security/consistency
        $cust_stmt = $pdo->prepare("SELECT customer_type, prev_reading, fixed_price FROM customers WHERE id = ?");
        $cust_stmt->execute([$customer_id]);
        $customer_data = $cust_stmt->fetch();

        if (!$customer_data) {
            throw new Exception("Customer not found.");
        }

        // LOGIC BRANCH BASED ON TYPE
        if ($customer_data['customer_type'] === 'metered') {
            // --- METERED LOGIC ---
            $current_reading_input = (float)($_POST['current_reading'] ?? 0);
            $previous_reading_db = (float)$customer_data['prev_reading'];
            $unit_price = (float)$_POST['unit_price'];
            
            if ($current_reading_input < $previous_reading_db) {
                throw new Exception("Current reading cannot be less than previous reading ($previous_reading_db).");
            }

            $previous_reading = $previous_reading_db;
            $current_reading = $current_reading_input;
            $consumption = $current_reading - $previous_reading;
            $current_amount = $consumption * $unit_price;
            $item_desc = "Water Consumption Charge (Meter: $previous_reading to $current_reading m³)";

        } else {
            // --- NON-METERED LOGIC ---
            $current_amount = (float)$customer_data['fixed_price'];
            $unit_price = $current_amount; 
            $consumption = 1; 
            $item_desc = "Fixed Monthly Water Service Charge";
        }

        $previous_balance = (float)$_POST['previous_balance'];
        $total_amount = $current_amount + $previous_balance;

        // Fetch previous month's details for non-metered to display on the new invoice
        $prev_month_charge = 0;
        $prev_month_paid = 0;
        $prev_month_balance = $previous_balance;

        if ($customer_data['customer_type'] !== 'metered') {
            $last_inv_stmt = $pdo->prepare("SELECT current_amount, paid_amount FROM invoices WHERE customer_id = ? ORDER BY created_at DESC LIMIT 1");
            $last_inv_stmt->execute([$customer_id]);
            $last_inv = $last_inv_stmt->fetch();
            if ($last_inv) {
                $prev_month_charge = (float)$last_inv['current_amount'];
                $prev_month_paid = (float)$last_inv['paid_amount'];
            }
        }

        $pdo->beginTransaction();

        // 1. Generate sequential invoice number
        $year = date('Y');
        $prefix = $sys_settings['invoice_prefix'] ?? 'INV';
        $num_stmt = $pdo->prepare("SELECT COUNT(*) FROM invoices WHERE invoice_number LIKE ?");
        $num_stmt->execute(["$prefix-$year-%"]);
        $seq = $num_stmt->fetchColumn() + 1;
        $invoice_number = "$prefix-$year-" . str_pad($seq, 4, '0', STR_PAD_LEFT);

        // 2. Insert Invoice
        $stmt = $pdo->prepare("
            INSERT INTO invoices (invoice_number, customer_id, previous_reading, current_reading, consumption, unit_price, previous_balance, current_amount, total_amount, due_date, status, paid_amount, prev_month_charge, prev_month_paid, prev_month_balance) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', 0, ?, ?, ?)
        ");
        $stmt->execute([
            $invoice_number,
            $customer_id,
            $previous_reading,
            $current_reading,
            $consumption,
            $unit_price,
            $previous_balance,
            $current_amount,
            $total_amount,
            $due_date,
            $prev_month_charge,
            $prev_month_paid,
            $prev_month_balance
        ]);
        $invoice_id = $pdo->lastInsertId();

        // 3. Insert Invoice Item
        $item_stmt = $pdo->prepare("
            INSERT INTO invoice_items (invoice_id, item_description, quantity, unit_price, total_amount) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $item_stmt->execute([
            $invoice_id,
            $item_desc,
            $consumption,
            $unit_price,
            $current_amount
        ]);

        // 4. Update Customer
        if ($customer_data['customer_type'] === 'metered') {
            $cust_update = $pdo->prepare("UPDATE customers SET prev_reading = ?, balance = balance + ? WHERE id = ?");
            $cust_update->execute([$current_reading, $current_amount, $customer_id]);
        } else {
            $cust_update = $pdo->prepare("UPDATE customers SET balance = balance + ? WHERE id = ?");
            $cust_update->execute([$current_amount, $customer_id]);
        }

        $pdo->commit();
        $_SESSION['success'] = "Invoice $invoice_number generated successfully!";
        header("Location: invoices.php?action=view&id=" . $invoice_id);
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $_SESSION['error'] = "Error generating invoice: " . $e->getMessage();
        header("Location: invoices.php?action=create");
        exit;
    }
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
   INFO ROWS
═══════════════════════════════════════════ */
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

/* ═══════════════════════════════════════════
   INVOICE SPECIFIC
═══════════════════════════════════════════ */
.d-none { display: none !important; }
.inv-create-grid { display: grid; grid-template-columns: 1fr 320px; gap: 24px; margin-top: 24px; }
@media(max-width:900px){ .inv-create-grid { grid-template-columns: 1fr !important; } }

.inv-view-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 32px; }
@media(max-width:680px){ 
    .inv-view-grid { grid-template-columns: 1fr !important; } 
    .inv-view-grid > div:last-child { text-align: left !important; }
}

/* 3D Invoice Totals Box */
.inv-totals-box {
    background: linear-gradient(145deg, rgba(240,244,249,0.6), rgba(255,255,255,0.9));
    border-radius: var(--r-lg);
    box-shadow: 
        inset 6px 6px 15px rgba(10,31,68,0.06), 
        inset -6px -6px 15px rgba(255,255,255,0.9),
        0 10px 25px rgba(10,31,68,0.05);
    padding: 24px;
    width: 100%;
    max-width: 400px;
}

/* 3D Customer Info Preview Box */
.inv-preview-box {
    padding: 20px 24px; 
    background: linear-gradient(145deg, rgba(240,244,249,0.6), rgba(255,255,255,0.9)); 
    border: 1.5px solid var(--border); 
    border-radius: var(--r-lg); 
    display: flex; 
    gap: 24px; 
    flex-wrap: wrap;
    box-shadow: 
        inset 5px 5px 12px rgba(10,31,68,0.05), 
        inset -5px -5px 12px rgba(255,255,255,0.9),
        0 8px 20px rgba(10,31,68,0.04);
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

/* Print styles */
@media print {
    .no-print { display: none !important; }
    .cust-page { padding: 0; background: #fff; }
    .panel { border: none; box-shadow: none; backdrop-filter: none; background: #fff; }
    body::before, body::after, .orb { display: none !important; }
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
        <span><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></span>
    </div>
<?php endif; ?>

<?php if ($action === 'create'):
    $customers = $pdo->query("SELECT id, full_name, meter_number, customer_type, fixed_price FROM customers WHERE status = 'Active' ORDER BY full_name ASC")->fetchAll();
    $water_price = $sys_settings['water_price_per_unit'] ?? 1.50;
    $due_date_default = date('Y-m-d', strtotime('+' . ($sys_settings['due_days'] ?? 15) . ' days'));
?>

<div class="pg-topbar no-print">
    <div>
        <div class="pg-eyebrow">Water Billing System</div>
        <div class="pg-title">Create Invoice</div>
        <div class="pg-sub">Record billing for Metered or Non-Metered customers.</div>
    </div>
    <a href="invoices.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Back to List</a>
</div>

<div class="inv-create-grid">
    <div class="panel" style="animation-delay:.05s;">
        <div class="panel-head">
            <div>
                <div class="panel-title"><i class="fa-solid fa-file-invoice" style="margin-right:8px;color:var(--sky);"></i>Invoice Details</div>
                <div class="panel-sub">Fill in the details to generate a new invoice.</div>
            </div>
        </div>
        <div style="padding:32px 30px 10px;">
            <form action="invoices.php?action=create" method="POST" novalidate>
                <div class="form-grid">
                    <div>
                        <label class="flabel">Select Customer <span style="color:var(--red);">*</span></label>
                        <select name="customer_id" id="customer_select" class="fselect" required>
                            <option value="">-- Choose Customer --</option>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?php echo $c['id']; ?>" 
                                    data-type="<?php echo $c['customer_type']; ?>"
                                    data-fixed="<?php echo $c['fixed_price']; ?>">
                                    <?php echo htmlspecialchars($c['full_name']); ?> 
                                    <?php if($c['customer_type'] == 'metered'): ?>
                                        (<?php echo htmlspecialchars($c['meter_number']); ?>)
                                    <?php else: ?>
                                        (Fixed: <?php echo htmlspecialchars($sys_settings['currency'] ?? '$') . number_format($c['fixed_price'], 2); ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="flabel">Due Date</label>
                        <input type="date" name="due_date" id="due_date" class="finput" value="<?php echo $due_date_default; ?>" required>
                    </div>
                </div>

                <!-- Customer Info Preview -->
                <div class="d-none" id="customer_info_section" style="margin-top:24px;">
                    <div class="inv-preview-box">
                        <div style="flex:1; min-width:150px;">
                            <div class="ir-label">Customer Name</div>
                            <div style="font-weight:700; color:var(--navy); margin-top:4px; font-size:14px;" id="info_name">-</div>
                        </div>
                        <div style="flex:1; min-width:150px;">
                            <div class="ir-label">Account Type</div>
                            <div style="margin-top:6px;"><span id="info_type_badge" class="badge b-method">-</span></div>
                        </div>
                        <div style="flex:1; min-width:150px;">
                            <div class="ir-label">Outstanding Balance</div>
                            <div style="font-weight:800; color:var(--red); margin-top:4px; font-size:15px;"><?php echo htmlspecialchars($sys_settings['currency'] ?? '$'); ?><span id="info_balance">0.00</span></div>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="previous_balance" id="previous_balance" value="0.00">
                <input type="hidden" name="customer_type" id="customer_type_hidden" value="">

                <!-- Metered Fields -->
                <div id="metered_fields" class="d-none" style="margin-top:24px;">
                    <div style="font-size:13.5px; font-weight:800; color:var(--navy); margin-bottom:14px; padding-bottom:10px; border-bottom:1px solid rgba(10,31,68,0.06);">
                        <i class="fa-solid fa-gauge-high" style="margin-right:6px; color:var(--teal);"></i> Meter Reading Details
                    </div>
                    <div class="form-grid-3">
                        <div>
                            <label class="flabel">Previous Reading (m³)</label>
                            <input type="number" step="0.01" name="previous_reading" id="previous_reading" class="finput disabled" readonly value="0.00">
                        </div>
                        <div>
                            <label class="flabel">Current Reading (m³) <span style="color:var(--red);">*</span></label>
                            <input type="number" step="0.01" name="current_reading" id="current_reading" class="finput" placeholder="Enter new reading">
                        </div>
                        <div>
                            <label class="flabel">Unit Price (<?php echo htmlspecialchars($sys_settings['currency'] ?? '$'); ?>)</label>
                            <input type="number" step="0.01" name="unit_price" id="unit_price" class="finput disabled" readonly value="<?php echo $water_price; ?>">
                        </div>
                    </div>
                </div>

                <!-- Non-Metered Fields -->
                <div id="non_metered_fields" class="d-none" style="margin-top:24px;">
                    <div style="font-size:13.5px; font-weight:800; color:var(--navy); margin-bottom:14px; padding-bottom:10px; border-bottom:1px solid rgba(10,31,68,0.06);">
                        <i class="fa-solid fa-tag" style="margin-right:6px; color:var(--amber);"></i> Fixed Billing Details
                    </div>
                    <div class="form-grid">
                        <div>
                            <label class="flabel">Fixed Monthly Price</label>
                            <div style="position:relative;">
                                <span style="position:absolute; left:16px; top:50%; transform:translateY(-50%); color:var(--muted); font-weight:700;"><?php echo htmlspecialchars($sys_settings['currency'] ?? '$'); ?></span>
                                <input type="text" id="fixed_price_display" class="finput disabled" style="padding-left:34px; font-weight:700;" readonly value="0.00">
                            </div>
                            <div class="fhint">This amount is automatically applied to the invoice.</div>
                        </div>
                    </div>
                </div>

                <!-- Totals Section -->
                <div style="margin-top:28px; padding-top:24px; border-top:1px solid rgba(10,31,68,0.06);">
                    <div class="form-grid-3">
                        <div>
                            <label class="flabel">Quantity / Consumption</label>
                            <input type="text" id="consumption" class="finput disabled" style="font-weight:700;" readonly value="0.00">
                        </div>
                        <div>
                            <label class="flabel">Current Bill Amount</label>
                            <input type="text" id="current_amount" class="finput disabled" style="font-weight:700; color:var(--blue);" readonly value="0.00">
                        </div>
                        <div>
                            <label class="flabel">Total Amount Due</label>
                            <input type="text" id="total_amount" class="finput disabled" style="font-weight:700; color:var(--red);" readonly value="0.00">
                            <div class="fhint">(Current Bill + Carrying Balance)</div>
                        </div>
                    </div>
                </div>

                <div class="form-footer">
                    <a href="invoices.php" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-check"></i> Generate Invoice
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Helper Side Panel -->
    <div class="panel" style="animation-delay:.1s; height:fit-content;">
        <div class="panel-head">
            <div class="panel-title"><i class="fa-solid fa-circle-info" style="margin-right:8px;color:var(--sky);"></i>Billing Summary</div>
        </div>
        <div style="padding:24px;">
            <div style="padding:18px; background: linear-gradient(145deg, rgba(22,86,184,0.06), rgba(46,141,232,0.02)); border:1px solid rgba(22,86,184,.15); border-radius:var(--r-lg); margin-bottom:20px; box-shadow: inset 4px 4px 10px rgba(22,86,184,0.04), inset -4px -4px 10px rgba(255,255,255,0.8);">
                <div style="display:flex; align-items:center; gap:10px; margin-bottom:8px;">
                    <i class="fa-solid fa-circle-info" style="color:var(--blue); font-size:16px;"></i>
                    <span style="font-weight:800; color:var(--navy); font-size:13.5px;">Instructions</span>
                </div>
                <p style="margin:0; color:var(--sub); font-size:12.5px; line-height:1.6;">
                    Select a customer to load their profile. For metered customers, enter the current meter reading. The system will automatically calculate consumption and totals.
                </p>
            </div>
            
            <div>
                <div class="ir-label">System Unit Price</div>
                <div style="font-size:1.6rem; font-weight:900; color:var(--navy); margin-top:6px; text-shadow: 0 3px 6px rgba(10,31,68,0.08);"><?php echo htmlspecialchars($sys_settings['currency'] ?? '$'); ?><?php echo number_format($water_price, 2); ?></div>
                <div class="fhint">Per cubic meter (m³)</div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const customerSelect = document.getElementById('customer_select');
    const meteredFields = document.getElementById('metered_fields');
    const nonMeteredFields = document.getElementById('non_metered_fields');
    
    if (customerSelect) {
        customerSelect.addEventListener('change', function() {
            const customerId = this.value;
            const selectedOption = this.options[this.selectedIndex];
            const infoSection = document.getElementById('customer_info_section');
            
            document.getElementById('current_reading').value = '';
            document.getElementById('consumption').value = '0.00';
            document.getElementById('current_amount').value = '0.00';
            document.getElementById('total_amount').value = '0.00';

            if (!customerId) {
                infoSection.classList.add('d-none');
                meteredFields.classList.add('d-none');
                nonMeteredFields.classList.add('d-none');
                return;
            }

            const custType = selectedOption.getAttribute('data-type');
            const fixedPrice = parseFloat(selectedOption.getAttribute('data-fixed')) || 0;

            const typeBadge = document.getElementById('info_type_badge');
            if(custType === 'metered') {
                typeBadge.className = 'badge b-metered';
                typeBadge.innerHTML = '<i class="fa-solid fa-gauge"></i> Metered';
                meteredFields.classList.remove('d-none');
                nonMeteredFields.classList.add('d-none');
                document.getElementById('customer_type_hidden').value = 'metered';
            } else {
                typeBadge.className = 'badge b-fixed';
                typeBadge.innerHTML = '<i class="fa-solid fa-tag"></i> Non-Metered';
                meteredFields.classList.add('d-none');
                nonMeteredFields.classList.remove('d-none');
                document.getElementById('customer_type_hidden').value = 'non_metered';
                
                document.getElementById('fixed_price_display').value = fixedPrice.toFixed(2);
                document.getElementById('consumption').value = "1.00 (Service)";
            }

            fetch(`ajax/get_customer.php?id=${customerId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        alert(data.error);
                        this.value = '';
                        infoSection.classList.add('d-none');
                    } else {
                        document.getElementById('info_name').textContent = data.full_name;
                        document.getElementById('info_balance').textContent = parseFloat(data.balance).toFixed(2);
                        document.getElementById('previous_balance').value = parseFloat(data.balance).toFixed(2);
                        
                        if (custType === 'metered') {
                            document.getElementById('previous_reading').value = parseFloat(data.prev_reading).toFixed(2);
                        }
                        
                        infoSection.classList.remove('d-none');
                        calculateTotals();
                    }
                })
                .catch(err => {
                    console.error('AJAX Error:', err);
                    infoSection.classList.remove('d-none');
                });
        });
    }

    const currentReadingInput = document.getElementById('current_reading');
    if(currentReadingInput) {
        currentReadingInput.addEventListener('input', calculateTotals);
    }

    function calculateTotals() {
        const custType = document.getElementById('customer_type_hidden').value;
        let currentAmount = 0;

        if (custType === 'metered') {
            const prev = parseFloat(document.getElementById('previous_reading').value) || 0;
            const curr = parseFloat(document.getElementById('current_reading').value) || 0;
            const price = parseFloat(document.getElementById('unit_price').value) || 0;

            if (curr >= prev) {
                const consumption = curr - prev;
                document.getElementById('consumption').value = consumption.toFixed(2);
                currentAmount = consumption * price;
            } else {
                document.getElementById('consumption').value = "Invalid";
                currentAmount = 0;
            }
        } else {
            const fixed = parseFloat(document.getElementById('fixed_price_display').value) || 0;
            currentAmount = fixed;
        }

        const prevBalance = parseFloat(document.getElementById('previous_balance').value) || 0;
        const total = currentAmount + prevBalance;

        document.getElementById('current_amount').value = currentAmount.toFixed(2);
        document.getElementById('total_amount').value = total.toFixed(2);
    }
});
</script>

<?php elseif ($action === 'view' && $id > 0): 
    try {
        $stmt = $pdo->prepare("
            SELECT i.*, c.full_name, c.phone_number, c.address, c.meter_number, c.customer_type
            FROM invoices i 
            JOIN customers c ON i.customer_id = c.id 
            WHERE i.id = ?
        ");
        $stmt->execute([$id]);
        $inv = $stmt->fetch();
        
        if (!$inv) {
            $_SESSION['error'] = "Invoice not found.";
            header("Location: invoices.php");
            exit;
        }

        $items_stmt = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ?");
        $items_stmt->execute([$id]);
        $items = $items_stmt->fetchAll();

    } catch (PDOException $e) {
        die("Error loading invoice: " . $e->getMessage());
    }

    $currency = htmlspecialchars($sys_settings['currency'] ?? '$');
?>

<div class="pg-topbar no-print">
    <div>
        <div class="pg-eyebrow">Water Billing System</div>
        <div class="pg-title">Invoice Details</div>
        <div class="pg-sub">View, print, or download invoice.</div>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <button type="button" class="btn btn-outline btn-sm" onclick="window.print();">
            <i class="fa-solid fa-print"></i> Print
        </button>
        <button type="button" class="btn btn-teal btn-sm" onclick="downloadPDF('invoice-card', '<?php echo $inv['invoice_number']; ?>')">
            <i class="fa-solid fa-file-pdf"></i> Download PDF
        </button>
        <a href="invoices.php" class="btn btn-outline btn-sm">Back</a>
    </div>
</div>

<div class="panel" id="invoice-card" style="animation-delay:.05s;">
    <div style="padding:36px;">
        <!-- Header -->
        <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:24px; border-bottom:2px solid rgba(10,31,68,0.06); padding-bottom:28px; margin-bottom:36px;">
            <div>
                <div style="display:flex; align-items:center; gap:12px; margin-bottom:10px;">
                    <i class="fa-solid fa-droplet" style="font-size:26px; color:var(--blue); filter: drop-shadow(0 4px 8px rgba(22,86,184,0.3));"></i>
                    <span style="font-size:24px; font-weight:900; color:var(--navy); letter-spacing:-.5px; text-shadow: 0 2px 4px rgba(10,31,68,0.05);"><?php echo htmlspecialchars($sys_settings['company_name']); ?></span>
                </div>
                <div style="font-size:13px; color:var(--sub); line-height:1.7; font-weight:500;">
                    <?php echo htmlspecialchars($sys_settings['address'] ?? 'Mogadishu, Somalia'); ?><br>
                    <?php echo htmlspecialchars($sys_settings['phone_number'] ?? ''); ?>
                </div>
            </div>
            <div style="text-align:right; background: linear-gradient(145deg, rgba(240,244,249,0.6), rgba(255,255,255,0.9)); padding: 16px 24px; border-radius: 16px; box-shadow: inset 4px 4px 10px rgba(10,31,68,0.04), inset -4px -4px 10px rgba(255,255,255,0.9);">
                <div style="font-size:11px; font-weight:800; letter-spacing:2.5px; text-transform:uppercase; color:var(--muted); margin-bottom:6px;">Invoice</div>
                <div style="font-size:1.3rem; font-weight:900; color:var(--navy); margin-bottom:10px; letter-spacing:-.3px;"><?php echo htmlspecialchars($inv['invoice_number']); ?></div>
                <div style="font-size:13px; color:var(--sub); font-weight:500;"><strong>Issued:</strong> <?php echo date('d M Y', strtotime($inv['created_at'])); ?></div>
                <div style="font-size:13px; color:var(--sub); font-weight:500;"><strong>Due:</strong> <?php echo date('d M Y', strtotime($inv['due_date'])); ?></div>
            </div>
        </div>

        <!-- Bill To & Service Info -->
        <div class="inv-view-grid">
            <div>
                <div style="font-size:11px; font-weight:800; letter-spacing:2px; text-transform:uppercase; color:var(--muted); margin-bottom:12px;">Billed To:</div>
                <div style="font-size:1.2rem; font-weight:900; color:var(--navy); margin-bottom:8px; letter-spacing:-.2px;"><?php echo htmlspecialchars($inv['full_name']); ?></div>
                <div style="font-size:13px; color:var(--sub); margin-bottom:4px; font-weight:500;"><i class="fa-solid fa-phone" style="margin-right:6px; color:var(--blue);"></i> <?php echo htmlspecialchars($inv['phone_number']); ?></div>
                <div style="font-size:13px; color:var(--sub); font-weight:500;"><i class="fa-solid fa-location-dot" style="margin-right:6px; color:var(--red);"></i> <?php echo htmlspecialchars($inv['address']); ?></div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:11px; font-weight:800; letter-spacing:2px; text-transform:uppercase; color:var(--muted); margin-bottom:12px;">Service Details:</div>
                <?php if ($inv['customer_type'] === 'metered'): ?>
                    <div style="font-size:13px; color:var(--sub); margin-bottom:4px; font-weight:500;"><strong>Meter:</strong> <?php echo htmlspecialchars($inv['meter_number']); ?></div>
                    <div style="font-size:13px; color:var(--sub); margin-bottom:4px; font-weight:500;"><strong>Prev Reading:</strong> <?php echo number_format($inv['previous_reading'], 2); ?> m³</div>
                    <div style="font-size:13px; color:var(--sub); margin-bottom:4px; font-weight:500;"><strong>Curr Reading:</strong> <?php echo number_format($inv['current_reading'], 2); ?> m³</div>
                    <div style="font-size:13px; color:var(--sub); font-weight:500;"><strong>Consumption:</strong> <strong style="color:var(--navy); font-weight:800;"><?php echo number_format($inv['consumption'], 2); ?> m³</strong></div>
                <?php else: ?>
                    <div style="font-size:13px; color:var(--sub); margin-bottom:4px; font-weight:500;"><strong>Plan:</strong> Fixed Monthly Rate</div>
                    <div style="font-size:13px; color:var(--sub); font-weight:500;"><strong>Period:</strong> Monthly Service</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Items Table -->
        <div style="overflow-x:auto; margin-bottom:28px;">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Service Description</th>
                        <th style="text-align:right;">Qty</th>
                        <th style="text-align:right;">Unit Price</th>
                        <th style="text-align:right;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td style="font-weight:700; color:var(--navy);"><?php echo htmlspecialchars($item['item_description']); ?></td>
                            <td style="text-align:right; color:var(--sub); font-weight:500;"><?php echo number_format($item['quantity'], 2); ?></td>
                            <td style="text-align:right; color:var(--sub); font-weight:500;"><?php echo $currency . number_format($item['unit_price'], 2); ?></td>
                            <td style="text-align:right; font-weight:800; color:var(--navy); font-family:'DM Mono',monospace;"><?php echo $currency . number_format($item['total_amount'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Totals -->
        <div style="display:flex; justify-content:flex-end;">
            <div class="inv-totals-box">
                <?php if ($inv['customer_type'] !== 'metered' && (float)$inv['prev_month_balance'] > 0): ?>
                    <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:var(--muted); margin-bottom:10px; letter-spacing:1px;">Previous Month Breakdown:</div>
                    <div style="display:flex; justify-content:space-between; font-size:13px; color:var(--sub); padding:5px 0 5px 14px; font-weight:500;">
                        <span>- Previous Charge:</span>
                        <span style="color:var(--text); font-weight:700;"><?php echo $currency . number_format($inv['prev_month_charge'], 2); ?></span>
                    </div>
                    <div style="display:flex; justify-content:space-between; font-size:13px; color:var(--sub); padding:5px 0 5px 14px; font-weight:500;">
                        <span>- Amount Paid:</span>
                        <span style="color:var(--green); font-weight:700;">- <?php echo $currency . number_format($inv['prev_month_paid'], 2); ?></span>
                    </div>
                    <div style="display:flex; justify-content:space-between; font-size:13px; color:var(--sub); padding:5px 0 5px 14px; margin-bottom:10px; font-weight:500;">
                        <span>= Remaining Balance:</span>
                        <span style="color:var(--red); font-weight:700;"><?php echo $currency . number_format($inv['prev_month_balance'], 2); ?></span>
                    </div>
                <?php endif; ?>

                <div style="display:flex; justify-content:space-between; font-size:13.5px; color:var(--sub); padding:8px 0; font-weight:500;">
                    <span>Current Charges:</span>
                    <span style="font-weight:800; color:var(--text);"><?php echo $currency . number_format($inv['current_amount'], 2); ?></span>
                </div>
                <div style="display:flex; justify-content:space-between; font-size:13.5px; color:var(--sub); padding:8px 0; font-weight:500;">
                    <span>Previous Balance (Carried Forward):</span>
                    <span style="font-weight:800; color:var(--text);"><?php echo $currency . number_format($inv['previous_balance'], 2); ?></span>
                </div>
                
                <?php if ((float)$inv['paid_amount'] > 0): ?>
                <div style="display:flex; justify-content:space-between; font-size:13.5px; color:var(--sub); padding:8px 0; font-weight:500;">
                    <span>Payments Applied:</span>
                    <span style="font-weight:800; color:var(--green);">- <?php echo $currency . number_format($inv['paid_amount'], 2); ?></span>
                </div>
                <?php endif; ?>

                <div style="display:flex; justify-content:space-between; font-size:16px; border-top:2px solid rgba(10,31,68,0.08); margin-top:12px; padding-top:16px;">
                    <span style="font-weight:900; color:var(--navy);">Total Remaining Due:</span>
                    <span style="font-weight:900; color:var(--red); font-size:1.2rem; font-family:'DM Mono',monospace; text-shadow: 0 2px 4px rgba(220,38,38,0.1);"><?php echo $currency . number_format($inv['total_amount'] - (float)$inv['paid_amount'], 2); ?></span>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:20px; margin-top:36px; padding-top:24px; border-top:1px solid rgba(10,31,68,0.06);">
            <div style="font-size:13px; color:var(--sub); max-width:60%; font-weight:500;">
                <strong style="color:var(--navy); font-weight:800;">Payment Terms:</strong> Please settle your bill before the due date to avoid service interruption.
            </div>
            <div style="display:flex; align-items:center; gap:10px;">
                <span style="font-size:13px; color:var(--sub); font-weight:600;">Status:</span>
                <?php if ($inv['status'] === 'Paid'): ?>
                    <span class="badge b-paid"><i class="fa-solid fa-circle-check"></i> Paid</span>
                <?php elseif ($inv['status'] === 'Partial'): ?>
                    <span class="badge b-partial"><i class="fa-solid fa-circle-half-stroke"></i> Partial</span>
                <?php else: ?>
                    <span class="badge b-pending"><i class="fa-solid fa-clock"></i> Pending</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php else: // LIST VIEW
    $search = $_GET['search'] ?? '';
    $status = $_GET['status'] ?? '';
    $search_query = "%$search%";

    $limit = 10;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    if ($page < 1) $page = 1;
    $offset = ($page - 1) * $limit;

    try {
        $sql = "
            FROM invoices i 
            JOIN customers c ON i.customer_id = c.id 
            WHERE (i.invoice_number LIKE :search_inv OR c.full_name LIKE :search_cust OR c.meter_number = :search_exact)
        ";
        if ($status !== '') {
            $sql .= " AND i.status = :status";
        }

        $count_stmt = $pdo->prepare("SELECT COUNT(*) $sql");
        $count_stmt->bindValue(':search_inv', $search_query, PDO::PARAM_STR);
        $count_stmt->bindValue(':search_cust', $search_query, PDO::PARAM_STR);
        $count_stmt->bindValue(':search_exact', $search, PDO::PARAM_STR);
        if ($status !== '') {
            $count_stmt->bindValue(':status', $status, PDO::PARAM_STR);
        }
        $count_stmt->execute();
        $total_rows = $count_stmt->fetchColumn();

        $select_sql = "
            SELECT i.*, c.full_name, c.meter_number, c.customer_type
            $sql 
            ORDER BY i.id DESC 
            LIMIT :limit OFFSET :offset
        ";
        $list_stmt = $pdo->prepare($select_sql);
        $list_stmt->bindValue(':search_inv', $search_query, PDO::PARAM_STR);
        $list_stmt->bindValue(':search_cust', $search_query, PDO::PARAM_STR);
        $list_stmt->bindValue(':search_exact', $search, PDO::PARAM_STR);
        if ($status !== '') {
            $list_stmt->bindValue(':status', $status, PDO::PARAM_STR);
        }
        $list_stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $list_stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $list_stmt->execute();
        $invoices = $list_stmt->fetchAll();

        $total_pages = ceil($total_rows / $limit);
    } catch (PDOException $e) {
        die("Error loading invoices: " . $e->getMessage());
    }

    $currency = htmlspecialchars($sys_settings['currency'] ?? '$');
?>

<div class="pg-topbar">
    <div>
        <div class="pg-eyebrow">Water Billing System</div>
        <div class="pg-title">Invoices</div>
        <div class="pg-sub">View past bills, monitor pending collections, and print utility receipts.</div>
    </div>
    <a href="invoices.php?action=create" class="btn btn-primary">
        <i class="fa-solid fa-plus"></i> Generate Invoice
    </a>
</div>

<!-- Search panel -->
<div class="panel" style="margin-bottom:22px;animation-delay:.04s;">
    <form action="invoices.php" method="GET">
        <input type="hidden" name="action" value="list">
        <div class="search-row">
            <div class="search-wrap" style="flex:2 1 260px;">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="search" class="inp" style="padding-left:42px;"
                       value="<?php echo htmlspecialchars($search); ?>"
                       placeholder="Invoice #, customer name, meter...">
            </div>
            <select name="status" class="sel">
                <option value="">All Statuses</option>
                <option value="Pending" <?php echo ($status === 'Pending') ? 'selected' : ''; ?>>Pending</option>
                <option value="Partial" <?php echo ($status === 'Partial') ? 'selected' : ''; ?>>Partial</option>
                <option value="Paid" <?php echo ($status === 'Paid') ? 'selected' : ''; ?>>Paid</option>
            </select>
            <button type="submit" class="btn btn-primary" style="padding:12px 24px;">
                <i class="fa-solid fa-filter"></i> Filter
            </button>
            <?php if($search || $status): ?>
            <a href="invoices.php" class="btn btn-outline" style="padding:12px 18px;">
                <i class="fa-solid fa-xmark"></i> Clear
            </a>
            <?php endif; ?>
        </div>
    </form>
    <?php if($total_rows>0): ?>
    <div style="padding:0 22px 16px;font-size:12.5px;color:var(--muted);font-weight:600;">
        Showing <?php echo min($offset+1,$total_rows); ?>–<?php echo min($offset+$limit,$total_rows); ?> of <?php echo number_format($total_rows); ?> invoice<?php echo $total_rows!=1?'s':''; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Table panel -->
<div class="panel" style="animation-delay:.08s;">
    <div style="overflow-x:auto; padding: 0 4px 4px;">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Invoice Number</th>
                    <th>Customer Name</th>
                    <th>Type</th>
                    <th>Details</th>
                    <th>Total Due</th>
                    <th>Status</th>
                    <th>Date Generated</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($invoices)): ?>
                    <tr><td colspan="8"><div style="text-align:center;padding:45px 20px;color:var(--muted);font-size:13.5px;">
                        <i class="fa-solid fa-file-invoice fa-2x" style="display:block;margin-bottom:12px;opacity:.25;"></i>
                        No invoices found<?php echo $search?" matching \"".htmlspecialchars($search)."\"":""; ?>.
                    </div></td></tr>
                <?php else: ?>
                    <?php foreach ($invoices as $i): ?>
                        <tr>
                            <td>
                                <a href="invoices.php?action=view&id=<?php echo $i['id']; ?>" style="font-weight:700; color:var(--blue); text-decoration:none;">
                                    <?php echo htmlspecialchars($i['invoice_number']); ?>
                                </a>
                            </td>
                            <td>
                                <div style="font-weight:700; color:var(--navy); font-size:14px;"><?php echo htmlspecialchars($i['full_name']); ?></div>
                            </td>
                            <td>
                                <?php if ($i['customer_type'] === 'metered'): ?>
                                    <span class="badge b-metered"><i class="fa-solid fa-gauge"></i> Metered</span>
                                <?php else: ?>
                                    <span class="badge b-fixed"><i class="fa-solid fa-tag"></i> Fixed</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:13px; color:var(--sub); font-weight:500;">
                                <?php if ($i['customer_type'] === 'metered'): ?>
                                    Cons: <?php echo number_format($i['consumption'], 1); ?> m³
                                <?php else: ?>
                                    Fixed Rate
                                <?php endif; ?>
                            </td>
                            <td>
                                <span style="font-family:'DM Mono',monospace; font-weight:800; color:var(--red); text-shadow: 0 2px 4px rgba(220,38,38,0.1);">
                                    <?php echo $currency . number_format($i['total_amount'] - (float)$i['paid_amount'], 2); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($i['status'] === 'Paid'): ?>
                                    <span class="badge b-paid"><i class="fa-solid fa-circle-check"></i> Paid</span>
                                <?php elseif ($i['status'] === 'Partial'): ?>
                                    <span class="badge b-partial"><i class="fa-solid fa-circle-half-stroke"></i> Partial</span>
                                <?php else: ?>
                                    <span class="badge b-pending"><i class="fa-solid fa-clock"></i> Pending</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:13px; color:var(--sub); font-weight:500;"><?php echo date('d M Y', strtotime($i['created_at'])); ?></td>
                            <td>
                                <div style="display:flex; align-items:center; gap:8px; justify-content:flex-end;">
                                    <a href="invoices.php?action=view&id=<?php echo $i['id']; ?>" class="ibtn ibtn-view" title="View details">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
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
<?php if ($total_pages > 1): ?>
<ul class="pag">
    <li class="<?php echo ($page <= 1) ? 'disabled' : ''; ?>">
        <a href="invoices.php?search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&page=<?php echo $page - 1; ?>"><i class="fa-solid fa-chevron-left"></i></a>
    </li>
    <?php for ($x = 1; $x <= $total_pages; $x++): ?>
        <li class="<?php echo ($page == $x) ? 'active' : ''; ?>">
            <a href="invoices.php?search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&page=<?php echo $x; ?>"><?php echo $x; ?></a>
        </li>
    <?php endfor; ?>
    <li class="<?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
        <a href="invoices.php?search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&page=<?php echo $page + 1; ?>"><i class="fa-solid fa-chevron-right"></i></a>
    </li>
</ul>
<?php endif; ?>

<?php endif; ?>
</div><!-- /cust-page -->

<script>
// Fallback PDF download if not defined elsewhere
if (typeof downloadPDF === 'undefined') {
    function downloadPDF(elementId, filename) {
        window.print();
    }
}
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>