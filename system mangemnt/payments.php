<?php
// payments.php
require_once __DIR__ . '/includes/header.php';

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle Payment Recording
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'record') {
    $invoice_id = (int)$_POST['invoice_id'];
    $amount_paid = (float)$_POST['amount_paid'];
    $payment_method = $_POST['payment_method'] ?? 'Cash';
    $notes = trim($_POST['notes']);

    if ($invoice_id <= 0 || $amount_paid <= 0) {
        $_SESSION['error'] = "Invalid invoice selected or payment amount must be greater than zero.";
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Fetch invoice and customer details
            $inv_stmt = $pdo->prepare("SELECT total_amount, customer_id, status FROM invoices WHERE id = ?");
            $inv_stmt->execute([$invoice_id]);
            $invoice = $inv_stmt->fetch();

            if (!$invoice) {
                throw new Exception("Invoice not found.");
            }

            $customer_id = $invoice['customer_id'];
            $total_due = $invoice['total_amount'];

            // Calculate total paid so far for this invoice
            $paid_stmt = $pdo->prepare("SELECT SUM(amount_paid) FROM payments WHERE invoice_id = ?");
            $paid_stmt->execute([$invoice_id]);
            $already_paid = (float)$paid_stmt->fetchColumn() ?: 0.00;

            $new_total_paid = $already_paid + $amount_paid;
            $remaining = $total_due - $new_total_paid;

            // Determine status
            $new_status = 'Pending';
            if ($new_total_paid >= $total_due) {
                $new_status = 'Paid';
            } elseif ($new_total_paid > 0) {
                $new_status = 'Partial';
            }

            // 2. Generate payment transaction number (e.g. PAY-2026-0001)
            $year = date('Y');
            $num_stmt = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE payment_number LIKE ?");
            $num_stmt->execute(["PAY-$year-%"]);
            $seq = $num_stmt->fetchColumn() + 1;
            $payment_number = "PAY-$year-" . str_pad($seq, 4, '0', STR_PAD_LEFT);

            // 3. Record Payment
            $pay_stmt = $pdo->prepare("
                INSERT INTO payments (payment_number, invoice_id, customer_id, amount_paid, payment_method, notes, previous_balance, remaining_balance) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            // Previous balance for payment refers to the due amount before this transaction
            $current_due = $total_due - $already_paid;
            $pay_stmt->execute([
                $payment_number,
                $invoice_id,
                $customer_id,
                $amount_paid,
                $payment_method,
                $notes,
                $current_due,
                $remaining
            ]);
            $payment_id = $pdo->lastInsertId();

            // 4. Update Invoice Status
            $up_inv = $pdo->prepare("UPDATE invoices SET status = ? WHERE id = ?");
            $up_inv->execute([$new_status, $invoice_id]);

            // 5. Update Customer Balance
            $up_cust = $pdo->prepare("UPDATE customers SET balance = balance - ? WHERE id = ?");
            $up_cust->execute([$amount_paid, $customer_id]);

            $pdo->commit();
            $_SESSION['success'] = "Payment of " . number_format($amount_paid, 2) . " recorded successfully!";
            header("Location: payments.php?action=receipt&id=" . $payment_id);
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Transaction error: " . $e->getMessage();
        }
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
.pay-page {
    padding: 30px 30px 50px;
    min-height: 100vh;
    position: relative;
    overflow: hidden;
}
.pay-page::before {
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
.pay-page > * { position: relative; z-index: 1; }

.record-grid { display:grid; grid-template-columns:1fr 380px; gap:24px; }
@media(max-width:1000px){ .record-grid{ grid-template-columns:1fr; } }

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
.inp {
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
.inp:focus {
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
.form-grid .span3 { grid-column: span 3; }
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
.finput.disabled { opacity:.8; cursor:not-allowed; background: rgba(240,244,249,0.3); font-weight: 700; }

.form-footer {
    display:flex; justify-content:flex-end; gap:12px;
    padding: 26px 0 0; margin-top:26px;
    border-top: 1px solid rgba(10,31,68,0.06);
}

/* ═══════════════════════════════════════════
   RECEIPT CARD 3D
═══════════════════════════════════════════ */
#receipt-card {
    background: linear-gradient(145deg, rgba(255,255,255,0.95), rgba(240,244,249,0.85)) !important;
    box-shadow: 
        0 30px 60px rgba(10, 31, 68, 0.15),
        0 10px 20px rgba(10, 31, 68, 0.05),
        inset 0 -4px 12px rgba(10, 31, 68, 0.05),
        inset 0 4px 12px rgba(255, 255, 255, 1) !important;
    transform-style: preserve-3d;
}

.receipt-divider {
    height: 2px;
    background: linear-gradient(90deg, transparent, rgba(10,31,68,0.15), transparent);
    margin: 24px 0;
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

@media print {
    .no-print { display: none !important; }
    .pay-page { padding: 0; background: #fff; }
    .pay-page::before, body::before, body::after, .orb { display: none !important; }
    .panel, #receipt-card { border: none; box-shadow: none !important; backdrop-filter: none; background: #fff !important; max-width: 100%; }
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
        document.querySelectorAll('.panel, #receipt-card').forEach(card => {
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

<div class="pay-page">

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

<?php if ($action === 'record'):
    // Fetch all unpaid or partially paid invoices for the dropdown
    $invoices = $pdo->query("
        SELECT i.id, i.invoice_number, c.full_name, c.meter_number 
        FROM invoices i 
        JOIN customers c ON i.customer_id = c.id 
        WHERE i.status != 'Paid' 
        ORDER BY i.id DESC
    ")->fetchAll();
?>

<div class="pg-topbar no-print">
    <div>
        <div class="pg-eyebrow">Payments</div>
        <div class="pg-title">Record Payment</div>
        <div class="pg-sub">Process payment for outstanding customer invoices.</div>
    </div>
    <a href="payments.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Back to List</a>
</div>

<div class="record-grid">
    <div class="panel" style="animation-delay:.05s;">
        <div class="panel-head">
            <div>
                <div class="panel-title"><i class="fa-solid fa-money-bill-wave" style="margin-right:8px;color:var(--teal);"></i>Payment Details</div>
                <div class="panel-sub">Fill in the details below to record a new payment</div>
            </div>
        </div>
        <div style="padding:32px 30px 10px;">
            <form action="payments.php?action=record" method="POST">
                <div class="form-grid">
                    <div class="span2">
                        <label class="flabel">Select Pending Invoice <span style="color:var(--red);">*</span></label>
                        <select name="invoice_id" id="invoice_select" class="fselect" required>
                            <option value="">-- Choose Invoice --</option>
                            <?php foreach ($invoices as $inv): ?>
                                <option value="<?php echo $inv['id']; ?>">
                                    <?php echo htmlspecialchars($inv['invoice_number']) . " - " . htmlspecialchars($inv['full_name']) . " (" . htmlspecialchars($inv['meter_number']) . ")"; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div id="invoice_info_section" style="display:none; margin-top:24px;">
                    <div style="padding:24px; background: linear-gradient(145deg, rgba(240,244,249,0.6), rgba(255,255,255,0.9)); border:1.5px solid var(--border); border-radius:var(--r-lg); box-shadow: inset 5px 5px 12px rgba(10,31,68,0.05), inset -5px -5px 12px rgba(255,255,255,0.9), 0 8px 20px rgba(10,31,68,0.04);">
                        <div style="font-size:13.5px; font-weight:800; color:var(--navy); margin-bottom:16px;"><i class="fa-solid fa-circle-info" style="margin-right:8px;color:var(--muted);"></i>Invoice Details</div>
                        <div class="form-grid-3">
                            <div>
                                <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:var(--muted); margin-bottom:6px; letter-spacing:1px;">Customer Name</div>
                                <div style="font-size:14px; font-weight:700; color:var(--navy);" id="info_cust_name">-</div>
                            </div>
                            <div>
                                <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:var(--muted); margin-bottom:6px; letter-spacing:1px;">Invoice Status</div>
                                <span id="info_status" class="badge b-pending">-</span>
                            </div>
                            <div>
                                <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:var(--muted); margin-bottom:6px; letter-spacing:1px;">Previous Balance</div>
                                <div style="font-size:14px; font-weight:700; color:var(--navy);"><?php echo htmlspecialchars($sys_settings['currency'] ?? '$'); ?><span id="info_prev_bal">0.00</span></div>
                            </div>
                            <div>
                                <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:var(--muted); margin-bottom:6px; letter-spacing:1px;">Current Bill</div>
                                <div style="font-size:14px; font-weight:700; color:var(--navy);"><?php echo htmlspecialchars($sys_settings['currency'] ?? '$'); ?><span id="info_curr_bill">0.00</span></div>
                            </div>
                            <div class="span3" style="margin-top:14px; padding-top:14px; border-top:1.5px solid rgba(10,31,68,0.06);">
                                <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:var(--muted); margin-bottom:6px; letter-spacing:1px;">Total Due Amount</div>
                                <div style="font-size:1.5rem; font-weight:900; color:var(--red); text-shadow: 0 2px 4px rgba(220,38,38,0.1);"><?php echo htmlspecialchars($sys_settings['currency'] ?? '$'); ?><span id="info_total_due">0.00</span></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-grid" style="margin-top:24px;">
                    <div>
                        <label class="flabel">Amount Paid <span style="color:var(--red);">*</span></label>
                        <div style="position:relative;">
                            <span style="position:absolute; left:16px; top:50%; transform:translateY(-50%); color:var(--muted); font-weight:800; z-index:2;"><?php echo htmlspecialchars($sys_settings['currency'] ?? '$'); ?></span>
                            <input type="number" step="0.01" name="amount_paid" id="amount_paid" class="finput" style="padding-left:40px;" required placeholder="0.00" min="0.01">
                        </div>
                    </div>
                    <div>
                        <label class="flabel">Payment Method</label>
                        <select name="payment_method" id="payment_method" class="fselect">
                            <option value="Cash">Cash</option>
                            <option value="EVC Plus">EVC Plus (Mobile Money)</option>
                            <option value="Zaad">Zaad (Mobile Money)</option>
                            <option value="eDahab">eDahab (Mobile Money)</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                        </select>
                    </div>
                    <div class="span2">
                        <label class="flabel">Transaction Notes / Reference ID</label>
                        <textarea name="notes" id="notes" rows="2" class="finput" placeholder="Optional notes (e.g. mobile money transaction reference ID)" style="resize:vertical;"></textarea>
                    </div>
                </div>

                <div class="form-footer">
                    <a href="payments.php" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-teal">
                        <i class="fa-solid fa-check"></i> Record Transaction
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="panel summary-panel" style="animation-delay:.1s; height:fit-content; position:sticky; top:30px;">
        <div class="panel-head">
            <div><div class="panel-title"><i class="fa-solid fa-calculator" style="margin-right:8px;color:var(--sky);"></i>Payment Summary</div></div>
        </div>
        <div style="padding:24px 26px;">
            <div style="margin-bottom:20px;">
                <label class="flabel">Current Due</label>
                <input type="text" id="total_amount_due" class="finput disabled" readonly value="0.00" style="color:var(--navy);">
            </div>
            <div style="margin-bottom:20px;">
                <label class="flabel">Remaining Balance</label>
                <input type="text" id="remaining_balance" class="finput disabled" readonly value="0.00" style="color:var(--red);">
            </div>
            <div style="padding:18px; background: linear-gradient(145deg, rgba(22,86,184,0.06), rgba(46,141,232,0.02)); border:1.5px solid rgba(22,86,184,.15); border-radius:var(--r-lg); box-shadow: inset 4px 4px 10px rgba(22,86,184,0.04), inset -4px -4px 10px rgba(255,255,255,0.8);">
                <div style="display:flex; align-items:center; gap:10px; margin-bottom:8px;">
                    <i class="fa-solid fa-circle-info" style="color:var(--blue); font-size:15px;"></i>
                    <span style="font-size:12.5px; font-weight:800; color:var(--navy);">Status Preview</span>
                </div>
                <p style="margin:0; font-size:13px; color:var(--sub); font-weight:500;" id="payment_status_text">
                    Select an invoice to see the resulting status.
                </p>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const invoiceSelect = document.getElementById('invoice_select');
    const amountPaidInput = document.getElementById('amount_paid');
    
    if (invoiceSelect) {
        invoiceSelect.addEventListener('change', function() {
            const invoiceId = this.value;
            const infoSection = document.getElementById('invoice_info_section');
            
            if (!invoiceId) {
                infoSection.style.display = 'none';
                document.getElementById('total_amount_due').value = "0.00";
                document.getElementById('remaining_balance').value = "0.00";
                return;
            }

            fetch(`ajax/get_invoice.php?id=${invoiceId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        alert(data.error);
                        this.value = '';
                        infoSection.style.display = 'none';
                    } else {
                        document.getElementById('info_cust_name').textContent = data.customer_name;
                        document.getElementById('info_prev_bal').textContent = parseFloat(data.previous_balance).toFixed(2);
                        document.getElementById('info_curr_bill').textContent = parseFloat(data.current_amount).toFixed(2);
                        document.getElementById('info_total_due').textContent = parseFloat(data.total_amount).toFixed(2);
                        
                        const remainingDue = parseFloat(data.remaining_due);
                        document.getElementById('total_amount_due').value = remainingDue.toFixed(2);
                        amountPaidInput.value = remainingDue.toFixed(2);
                        
                        const statusBadge = document.getElementById('info_status');
                        statusBadge.textContent = data.status;
                        if (data.status === 'Partial') {
                            statusBadge.className = 'badge b-partial';
                        } else {
                            statusBadge.className = 'badge b-pending';
                        }

                        const event = new Event('input');
                        amountPaidInput.dispatchEvent(event);
                        
                        infoSection.style.display = 'block';
                    }
                })
                .catch(err => {
                    console.error('AJAX Error:', err);
                    alert('Could not fetch invoice details.');
                });
        });
    }

    if (amountPaidInput) {
        amountPaidInput.addEventListener('input', function() {
            const due = parseFloat(document.getElementById('total_amount_due').value) || 0;
            const paid = parseFloat(this.value) || 0;
            const remaining = due - paid;
            
            const remInput = document.getElementById('remaining_balance');
            remInput.value = remaining.toFixed(2);
            remInput.style.color = remaining > 0 ? 'var(--red)' : 'var(--green)';
            
            const statusText = document.getElementById('payment_status_text');
            if (paid >= due && due > 0) {
                statusText.innerHTML = "This payment will <strong>fully clear</strong> the invoice balance.";
                statusText.parentElement.style.background = "linear-gradient(145deg, rgba(18,164,82,0.08), rgba(18,164,82,0.02))";
                statusText.parentElement.style.borderColor = "rgba(18,164,82,.2)";
                statusText.style.color = "var(--green)";
            } else if (paid > 0) {
                statusText.innerHTML = "This will result in a <strong>Partial</strong> payment status.";
                statusText.parentElement.style.background = "linear-gradient(145deg, rgba(217,119,6,0.08), rgba(217,119,6,0.02))";
                statusText.parentElement.style.borderColor = "rgba(217,119,6,.2)";
                statusText.style.color = "var(--amber)";
            } else {
                statusText.textContent = "Enter an amount to see the status.";
                statusText.parentElement.style.background = "linear-gradient(145deg, rgba(22,86,184,0.06), rgba(46,141,232,0.02))";
                statusText.parentElement.style.borderColor = "rgba(22,86,184,.15)";
                statusText.style.color = "var(--sub)";
            }
        });
    }
});
</script>

<?php elseif ($action === 'receipt' && $id > 0): 
    // Fetch Payment details for printing receipt
    try {
        $stmt = $pdo->prepare("
            SELECT p.*, c.full_name, c.phone_number, c.meter_number, c.address, i.invoice_number 
            FROM payments p 
            JOIN customers c ON p.customer_id = c.id 
            JOIN invoices i ON p.invoice_id = i.id 
            WHERE p.id = ?
        ");
        $stmt->execute([$id]);
        $pay = $stmt->fetch();

        if (!$pay) {
            $_SESSION['error'] = "Payment record not found.";
            header("Location: payments.php");
            exit;
        }
    } catch (PDOException $e) {
        die("Error loading payment details: " . $e->getMessage());
    }

    $currency = htmlspecialchars($sys_settings['currency'] ?? '$');
?>

<div class="pg-topbar no-print">
    <div>
        <div class="pg-eyebrow">Payments</div>
        <div class="pg-title">Payment Receipt</div>
        <div class="pg-sub">Print or download payment confirmation slip.</div>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <button type="button" class="btn btn-outline" onclick="window.print();">
            <i class="fa-solid fa-print"></i> Print
        </button>
        <button type="button" class="btn btn-primary" onclick="downloadPDF('receipt-card', '<?php echo $pay['payment_number']; ?>')">
            <i class="fa-solid fa-file-pdf"></i> Download PDF
        </button>
        <a href="payments.php" class="btn btn-outline">Back</a>
    </div>
</div>

<div class="panel" id="receipt-card" style="max-width:650px; margin:0 auto; padding:40px; animation-delay:.05s;">
    <div style="text-align:center; border-bottom:2px dashed rgba(10,31,68,0.15); padding-bottom:24px; margin-bottom:28px;">
        <div style="width:80px; height:80px; margin:0 auto 16px; background: linear-gradient(145deg, rgba(18,164,82,0.1), rgba(18,164,82,0.2)); border-radius:50%; display:flex; align-items:center; justify-content:center; box-shadow: 0 10px 25px rgba(18,164,82,0.2), inset 0 -4px 8px rgba(0,0,0,0.05), inset 0 4px 8px rgba(255,255,255,0.8); transform: translateZ(20px);">
            <i class="fa-solid fa-circle-check" style="font-size:2.5rem; color:var(--green); filter: drop-shadow(0 4px 8px rgba(18,164,82,0.3));"></i>
        </div>
        <h3 style="font-size:1.6rem; font-weight:900; color:var(--navy); margin-bottom:6px; letter-spacing:-.3px; text-shadow: 0 2px 4px rgba(10,31,68,0.05);"><?php echo htmlspecialchars($sys_settings['company_name']); ?></h3>
        <p style="font-size:13px; color:var(--muted); margin:0; font-weight:600; letter-spacing:1px; text-transform:uppercase;">Official Payment Receipt</p>
    </div>
    
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:24px;">
        <div>
            <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:var(--muted); margin-bottom:6px; letter-spacing:1px;">Receipt Number:</div>
            <div style="font-size:15px; font-weight:800; color:var(--navy);"><?php echo htmlspecialchars($pay['payment_number']); ?></div>
        </div>
        <div>
            <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:var(--muted); margin-bottom:6px; letter-spacing:1px;">Invoice Number:</div>
            <div style="font-size:15px; font-weight:800; color:var(--blue);"><?php echo htmlspecialchars($pay['invoice_number']); ?></div>
        </div>
        <div>
            <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:var(--muted); margin-bottom:6px; letter-spacing:1px;">Date & Time:</div>
            <div style="font-size:14px; font-weight:600; color:var(--text);"><?php echo date('d M Y h:i A', strtotime($pay['payment_date'])); ?></div>
        </div>
        <div>
            <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:var(--muted); margin-bottom:6px; letter-spacing:1px;">Payment Method:</div>
            <div style="font-size:14px; font-weight:600; color:var(--text);"><?php echo htmlspecialchars($pay['payment_method']); ?></div>
        </div>
    </div>

    <div class="receipt-divider"></div>

    <div style="margin-bottom:24px;">
        <h6 style="font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:1.5px; color:var(--muted); margin-bottom:12px;">Customer Information</h6>
        <div style="font-size:1.25rem; font-weight:900; color:var(--navy); letter-spacing:-.2px;"><?php echo htmlspecialchars($pay['full_name']); ?></div>
        <div style="font-size:13px; color:var(--sub); margin-top:4px; font-weight:500;"><i class="fa-solid fa-phone" style="margin-right:6px; color:var(--blue);"></i> <?php echo htmlspecialchars($pay['phone_number']); ?></div>
        <div style="font-size:13px; color:var(--sub); margin-top:4px; font-weight:500;"><i class="fa-solid fa-gauge" style="margin-right:6px; color:var(--teal);"></i> Meter: <?php echo htmlspecialchars($pay['meter_number']); ?></div>
    </div>

    <div class="receipt-divider"></div>

    <div style="margin-bottom:24px; padding:24px; background: linear-gradient(145deg, rgba(240,244,249,0.6), rgba(255,255,255,0.9)); border-radius:var(--r-lg); box-shadow: inset 5px 5px 12px rgba(10,31,68,0.05), inset -5px -5px 12px rgba(255,255,255,0.9), 0 8px 20px rgba(10,31,68,0.04);">
        <div style="display:flex; justify-content:space-between; margin-bottom:14px; font-size:14px;">
            <span style="color:var(--sub); font-weight:600;">Outstanding Balance:</span>
            <span style="font-weight:700; color:var(--navy);"><?php echo $currency . number_format($pay['previous_balance'], 2); ?></span>
        </div>
        <div style="display:flex; justify-content:space-between; margin-bottom:14px; font-size:1.4rem; font-weight:900; border-top:2px solid rgba(10,31,68,0.08); padding-top:16px; margin-top:18px;">
            <span style="color:var(--navy);">Amount Paid:</span>
            <span style="color:var(--green); text-shadow: 0 2px 4px rgba(18,164,82,0.1);"><?php echo $currency . number_format($pay['amount_paid'], 2); ?></span>
        </div>
        <div style="display:flex; justify-content:space-between; margin-top:12px; font-size:14px;">
            <span style="color:var(--sub); font-weight:600;">Remaining Balance:</span>
            <span style="font-weight:800; color:var(--red); text-shadow: 0 2px 4px rgba(220,38,38,0.1);"><?php echo $currency . number_format($pay['remaining_balance'], 2); ?></span>
        </div>
    </div>

    <?php if (!empty($pay['notes'])): ?>
        <div style="margin-bottom:24px; padding:16px; background:rgba(22,86,184,.04); border:1px solid rgba(22,86,184,.1); border-radius:var(--r-md);">
            <small style="color:var(--sub); font-weight:600;"><strong style="color:var(--navy);">Notes:</strong> <?php echo htmlspecialchars($pay['notes']); ?></small>
        </div>
    <?php endif; ?>

    <div style="text-align:center; margin-top:32px; padding-top:24px; border-top:1.5px dashed rgba(10,31,68,0.1);">
        <p style="color:var(--muted); font-size:13px; margin:0; font-weight:600;">Thank you for your payment!</p>
        <div style="font-weight:900; color:var(--navy); margin-top:6px; font-size:15px; letter-spacing:-.2px;"><?php echo htmlspecialchars($sys_settings['company_name']); ?></div>
    </div>
</div>

<?php else: // LIST VIEW
    // Filters
    $search = $_GET['search'] ?? '';
    $search_query = "%$search%";

    // Pagination
    $limit = 10;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    if ($page < 1) $page = 1;
    $offset = ($page - 1) * $limit;

    try {
        $sql = "
            FROM payments p 
            JOIN customers c ON p.customer_id = c.id 
            JOIN invoices i ON p.invoice_id = i.id 
            WHERE (p.payment_number LIKE :search_pay OR c.full_name LIKE :search_cust OR i.invoice_number LIKE :search_inv)
        ";

        // Count
        $count_stmt = $pdo->prepare("SELECT COUNT(*) $sql");
        $count_stmt->bindValue(':search_pay', $search_query, PDO::PARAM_STR);
        $count_stmt->bindValue(':search_cust', $search_query, PDO::PARAM_STR);
        $count_stmt->bindValue(':search_inv', $search_query, PDO::PARAM_STR);
        $count_stmt->execute();
        $total_rows = $count_stmt->fetchColumn();

        // Select
        $select_sql = "
            SELECT p.*, c.full_name, c.meter_number, c.id as customer_id, i.invoice_number 
            $sql 
            ORDER BY p.id DESC 
            LIMIT :limit OFFSET :offset
        ";
        $list_stmt = $pdo->prepare($select_sql);
        $list_stmt->bindValue(':search_pay', $search_query, PDO::PARAM_STR);
        $list_stmt->bindValue(':search_cust', $search_query, PDO::PARAM_STR);
        $list_stmt->bindValue(':search_inv', $search_query, PDO::PARAM_STR);
        $list_stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $list_stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $list_stmt->execute();
        $payments = $list_stmt->fetchAll();

        $total_pages = ceil($total_rows / $limit);
    } catch (PDOException $e) {
        die("Error loading payments: " . $e->getMessage());
    }

    $currency = htmlspecialchars($sys_settings['currency'] ?? '$');
    $av_colors=['#1656b8','#0aab8a','#4f46e5','#d97706','#dc2626','#0891b2'];
?>

<div class="pg-topbar no-print">
    <div>
        <div class="pg-eyebrow">Water Billing System</div>
        <div class="pg-title">Payments</div>
        <div class="pg-sub">Record collections, track balances, and issue transaction receipts.</div>
    </div>
    <a href="payments.php?action=record" class="btn btn-teal">
        <i class="fa-solid fa-plus"></i> Receive Payment
    </a>
</div>

<div class="panel no-print" style="margin-bottom:22px;animation-delay:.04s;">
    <form action="payments.php" method="GET">
        <input type="hidden" name="action" value="list">
        <div class="search-row">
            <div class="search-wrap" style="flex:2 1 260px;">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="search" class="inp" style="padding-left:42px;"
                       value="<?php echo htmlspecialchars($search); ?>"
                       placeholder="Search by receipt #, invoice #, customer name...">
            </div>
            <button type="submit" class="btn btn-primary" style="padding:12px 24px;">
                <i class="fa-solid fa-filter"></i> Filter
            </button>
            <?php if($search): ?>
            <a href="payments.php" class="btn btn-outline" style="padding:12px 18px;">
                <i class="fa-solid fa-xmark"></i> Clear
            </a>
            <?php endif; ?>
        </div>
    </form>
    <?php if($total_rows>0): ?>
    <div style="padding:0 22px 16px;font-size:12.5px;color:var(--muted);font-weight:600;">
        Showing <?php echo min($offset+1,$total_rows); ?>–<?php echo min($offset+$limit,$total_rows); ?> of <?php echo number_format($total_rows); ?> payment<?php echo $total_rows!=1?'s':''; ?>
    </div>
    <?php endif; ?>
</div>

<div class="panel" style="animation-delay:.08s;">
    <div style="overflow-x:auto; padding: 0 4px 4px;">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Receipt Number</th>
                    <th>Invoice Number</th>
                    <th>Customer</th>
                    <th>Amount Paid</th>
                    <th>Method</th>
                    <th>Remaining Balance</th>
                    <th>Date Paid</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if(empty($payments)): ?>
                <tr><td colspan="8"><div style="text-align:center;padding:45px 20px;color:var(--muted);font-size:13.5px;">
                    <i class="fa-solid fa-receipt fa-2x" style="display:block;margin-bottom:12px;opacity:.25;"></i>
                    No payments found<?php echo $search?" matching \"".htmlspecialchars($search)."\"":""; ?>.
                </div></td></tr>
            <?php else: ?>
                <?php foreach($payments as $p):
                    $color = $av_colors[$p['customer_id']%count($av_colors)];
                    $init  = strtoupper(substr($p['full_name'],0,1));
                    $rem_due = $p['remaining_balance'] > 0;
                ?>
                <tr>
                    <td>
                        <a href="payments.php?action=receipt&id=<?php echo $p['id']; ?>" style="font-weight:700; color:var(--teal); text-decoration:none;">
                            <?php echo htmlspecialchars($p['payment_number']); ?>
                        </a>
                    </td>
                    <td style="font-weight:700; color:var(--blue);"><?php echo htmlspecialchars($p['invoice_number']); ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:12px;">
                            <div class="mav" style="background:linear-gradient(135deg, <?php echo $color; ?>, <?php echo $color; ?>dd);"><?php echo $init; ?></div>
                            <div>
                                <div class="cell-name"><?php echo htmlspecialchars($p['full_name']); ?></div>
                                <div class="cell-sub"><i class="fa-solid fa-gauge" style="margin-right:4px;"></i><?php echo htmlspecialchars($p['meter_number']); ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="cell-bal-ok">+<?php echo $currency . number_format($p['amount_paid'], 2); ?></span>
                    </td>
                    <td>
                        <?php
                            $ml = strtolower($p['payment_method']);
                            $mc = (strpos($ml,'mobile')!==false||strpos($ml,'money')!==false||strpos($ml,'evc')!==false||strpos($ml,'zaad')!==false||strpos($ml,'edahab')!==false)?'b-mobile':(strpos($ml,'cash')!==false?'b-cash':'b-method');
                        ?>
                        <span class="badge <?php echo $mc; ?>"><?php echo htmlspecialchars($p['payment_method']); ?></span>
                    </td>
                    <td>
                        <span class="<?php echo $rem_due?'cell-bal-due':'cell-bal-ok'; ?>">
                            <?php echo $currency . number_format($p['remaining_balance'], 2); ?>
                        </span>
                    </td>
                    <td class="cell-date"><?php echo date('d M Y', strtotime($p['payment_date'])); ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;justify-content:flex-end;">
                            <a href="payments.php?action=receipt&id=<?php echo $p['id']; ?>" class="ibtn ibtn-view" title="View Receipt">
                                <i class="fa-solid fa-receipt"></i>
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

<?php if($total_pages>1): ?>
<ul class="pag">
    <li class="<?php echo $page<=1?'disabled':''; ?>">
        <a href="payments.php?search=<?php echo urlencode($search); ?>&page=<?php echo $page-1; ?>">
            <i class="fa-solid fa-chevron-left"></i>
        </a>
    </li>
    <?php for($i=1;$i<=$total_pages;$i++): ?>
    <li class="<?php echo $page==$i?'active':''; ?>">
        <a href="payments.php?search=<?php echo urlencode($search); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
    </li>
    <?php endfor; ?>
    <li class="<?php echo $page>=$total_pages?'disabled':''; ?>">
        <a href="payments.php?search=<?php echo urlencode($search); ?>&page=<?php echo $page+1; ?>">
            <i class="fa-solid fa-chevron-right"></i>
        </a>
    </li>
</ul>
<?php endif; ?>

<?php endif; ?>
</div><!-- /pay-page -->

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