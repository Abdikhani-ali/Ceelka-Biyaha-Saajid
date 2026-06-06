<?php
// reports.php
require_once __DIR__ . '/includes/header.php';

// Fetch settings
$currency = htmlspecialchars($sys_settings['currency'] ?? '$');

try {
    // Log report generation event in reports table
    $log_stmt = $pdo->prepare("INSERT INTO reports (report_type, generated_by) VALUES (?, ?)");
    $log_stmt->execute(['Global Financial & Operational Report Summary', $_SESSION['user_id']]);

    // ------------------------------------
    // 1. FINANCIAL SUMMARY STATS
    // ------------------------------------
    $total_revenue = $pdo->query("SELECT SUM(amount_paid) FROM payments")->fetchColumn() ?: 0.00;
    
    // Sum of customer outstanding balances
    $outstanding_balance = $pdo->query("SELECT SUM(balance) FROM customers")->fetchColumn() ?: 0.00;
    
    // Total invoiced (current bill charges only)
    $total_billed_charges = $pdo->query("SELECT SUM(current_amount) FROM invoices")->fetchColumn() ?: 0.00;
    
    // Total unpaid (Pending or Partial invoice sums)
    $pending_invoices_sum = $pdo->query("SELECT SUM(total_amount) FROM invoices WHERE status = 'Pending'")->fetchColumn() ?: 0.00;
    $partial_invoices_sum = $pdo->query("SELECT SUM(total_amount) FROM invoices WHERE status = 'Partial'")->fetchColumn() ?: 0.00;

    // ------------------------------------
    // 2. CUSTOMERS DIVISION STATS
    // ------------------------------------
    $cust_total = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
    $cust_active = $pdo->query("SELECT COUNT(*) FROM customers WHERE status = 'Active'")->fetchColumn();
    $cust_inactive = $pdo->query("SELECT COUNT(*) FROM customers WHERE status = 'Inactive'")->fetchColumn();

    // ------------------------------------
    // 3. BILLING SUMMARIES (Monthly aggregates)
    // ------------------------------------
    $monthly_billings = $pdo->query("
        SELECT 
            DATE_FORMAT(created_at, '%M %Y') AS month_label, 
            COUNT(*) AS invoice_count, 
            SUM(consumption) AS total_consumption,
            SUM(current_amount) AS billed_amount 
        FROM invoices 
        GROUP BY DATE_FORMAT(created_at, '%Y-%m') 
        ORDER BY MIN(created_at) DESC
    ")->fetchAll();

    // ------------------------------------
    // 4. PAYMENT SUMMARIES
    // ------------------------------------
    // Daily Payments
    $daily_payments = $pdo->query("
        SELECT 
            DATE(payment_date) AS pay_date, 
            COUNT(*) AS transaction_count, 
            SUM(amount_paid) AS total_paid 
        FROM payments 
        GROUP BY DATE(payment_date) 
        ORDER BY pay_date DESC 
        LIMIT 15
    ")->fetchAll();

    // Monthly Payments
    $monthly_payments = $pdo->query("
        SELECT 
            DATE_FORMAT(payment_date, '%M %Y') AS month_label, 
            COUNT(*) AS transaction_count, 
            SUM(amount_paid) AS total_paid 
        FROM payments 
        GROUP BY DATE_FORMAT(payment_date, '%Y-%m') 
        ORDER BY MIN(payment_date) DESC
    ")->fetchAll();

    // Annual Payments
    $annual_payments = $pdo->query("
        SELECT 
            DATE_FORMAT(payment_date, '%Y') AS year_label, 
            COUNT(*) AS transaction_count, 
            SUM(amount_paid) AS total_paid 
        FROM payments 
        GROUP BY DATE_FORMAT(payment_date, '%Y') 
        ORDER BY year_label DESC
    ")->fetchAll();

    // ------------------------------------
    // 5. UNPAID INVOICES DETAILS
    // ------------------------------------
    $unpaid_invoices = $pdo->query("
        SELECT i.*, c.full_name, c.meter_number 
        FROM invoices i 
        JOIN customers c ON i.customer_id = c.id 
        WHERE i.status != 'Paid' 
        ORDER BY i.due_date ASC
    ")->fetchAll();

} catch (PDOException $e) {
    die("Reports Loading Error: " . $e->getMessage());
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
.rep-page {
    padding: 30px 30px 50px;
    min-height: 100vh;
    position: relative;
    overflow: hidden;
}
.rep-page::before {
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
.rep-page > * { position: relative; z-index: 1; }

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

/* ═══════════════════════════════════════════
   TABS (3D Glass)
═══════════════════════════════════════════ */
.report-tabs {
    display: inline-flex; gap: 6px; 
    background: rgba(255, 255, 255, 0.6); 
    backdrop-filter: blur(12px);
    padding: 6px;
    border-radius: 20px; 
    margin-bottom: 28px; 
    border: 1px solid var(--border);
    box-shadow: 0 10px 25px rgba(10,31,68,0.06), inset 0 -3px 6px rgba(10,31,68,0.04), inset 0 3px 6px rgba(255,255,255,0.9);
    animation: slideDown .6s cubic-bezier(.23,1,.32,1) .05s both;
}
.report-tabs button {
    border: none; background: transparent; color: var(--sub); font-weight: 700;
    font-size: 13px; padding: 10px 20px; border-radius: 14px; transition: all .25s;
    display: flex; align-items: center; gap: 8px; cursor: pointer; font-family: 'Sora', sans-serif;
}
.report-tabs button:hover { color: var(--navy); background: rgba(255,255,255,0.5); }
.report-tabs button.active {
    background: linear-gradient(135deg, var(--navy), var(--blue)); 
    color: #fff; 
    box-shadow: 0 8px 15px rgba(22,86,184,0.3), inset 0 -3px 6px rgba(0,0,0,0.2);
}

/* ═══════════════════════════════════════════
   STAT CARDS (3D Neumorphic)
═══════════════════════════════════════════ */
.stat-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 28px; }
@media(max-width:768px) { .stat-grid { grid-template-columns: 1fr; } }

.stat-card {
    background: linear-gradient(145deg, #ffffff, #f0f4f9);
    border: 1px solid rgba(255,255,255,0.9); 
    border-radius: var(--r-lg);
    padding: 26px; 
    box-shadow:
        15px 15px 30px rgba(10, 31, 68, 0.08),
        -15px -15px 30px rgba(255, 255, 255, 0.95),
        inset 0 -5px 10px rgba(10, 31, 68, 0.04),
        inset 0 5px 10px rgba(255, 255, 255, 0.9);
    transition: transform .3s cubic-bezier(0.2, 0.8, 0.2, 1), box-shadow .3s;
    animation: riseUp .6s cubic-bezier(.23,1,.32,1) both;
    transform-style: preserve-3d;
}
.stat-card:hover { 
    transform: translateY(-6px) scale(1.02); 
    box-shadow:
        25px 25px 50px rgba(10, 31, 68, 0.12),
        -25px -25px 50px rgba(255, 255, 255, 1),
        inset 0 -8px 15px rgba(10, 31, 68, 0.06),
        inset 0 8px 15px rgba(255, 255, 255, 1);
}
.stat-icon {
    width: 52px; height: 52px; border-radius: 16px; display: flex;
    align-items: center; justify-content: center; font-size: 1.25rem; margin-bottom: 18px;
    box-shadow: 0 10px 20px rgba(0,0,0,0.1), inset 0 -4px 8px rgba(0,0,0,0.08), inset 0 4px 8px rgba(255,255,255,0.5);
    transform: translateZ(25px);
}
.stat-label { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 1.5px; color: var(--muted); margin-bottom: 6px; transform: translateZ(15px); }
.stat-value { font-size: 1.8rem; font-weight: 900; color: var(--navy); letter-spacing: -.5px; text-shadow: 0 3px 6px rgba(10,31,68,0.08); transform: translateZ(25px); }
.stat-sub { font-size: 12px; color: var(--muted); margin-top: 4px; font-weight: 500; transform: translateZ(10px); }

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
    flex-wrap: wrap;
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
.cell-bal-ok  { font-family:'DM Mono',monospace; font-weight:800; color:var(--green); text-shadow: 0 2px 4px rgba(18,164,82,0.1); }
.cell-bal-due { font-family:'DM Mono',monospace; font-weight:800; color:var(--red); text-shadow: 0 2px 4px rgba(220,38,38,0.1); }
.cell-date { font-size:13px; color:var(--sub); font-weight: 500; }
.cell-mono { font-family:'DM Mono',monospace; font-weight:700; color:var(--blue); font-size:13px; }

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

.b-pending  { background:rgba(217,119,6,.12); color:var(--amber); }
.b-partial  { background:rgba(79,70,229,.12); color:var(--indigo);}

/* ═══════════════════════════════════════════
   GRID HELPERS
═══════════════════════════════════════════ */
.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
@media(max-width:900px) { .grid-2 { grid-template-columns: 1fr; } }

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

/* ═══════════════════════════════════════════
   PRINT STYLES
═══════════════════════════════════════════ */
@media print {
    .no-print { display: none !important; }
    .rep-page { padding: 0; background: #fff; }
    .rep-page::before, body::before, body::after, .orb { display: none !important; }
    .panel, .stat-card { box-shadow: none !important; border: 1px solid #ddd; backdrop-filter: none; background: #fff !important; }
    .tab-pane { display: block !important; page-break-inside: avoid; margin-bottom: 30px; }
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
        document.querySelectorAll('.panel, .stat-card').forEach(card => {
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

<div class="rep-page">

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
    <div class="pg-topbar no-print">
        <div>
            <div class="pg-eyebrow">Analytics</div>
            <div class="pg-title">Reports & Analytics</div>
            <div class="pg-sub">Generate analytical reports, export spreadsheets, and audit finances.</div>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <button type="button" class="btn btn-outline" onclick="window.print();">
                <i class="fa-solid fa-print"></i> Print
            </button>
            <button type="button" class="btn btn-primary" onclick="downloadPDF('reports-content', 'water_billing_report_<?php echo date('Y-m-d'); ?>')">
                <i class="fa-solid fa-file-pdf"></i> Download PDF
            </button>
        </div>
    </div>

    <!-- ── TABS ── -->
    <div class="report-tabs no-print">
        <button class="active" data-target="financial-sec"><i class="fa-solid fa-chart-line"></i> Financial</button>
        <button data-target="customers-sec"><i class="fa-solid fa-users"></i> Customers</button>
        <button data-target="billing-sec"><i class="fa-solid fa-file-invoice"></i> Billing</button>
        <button data-target="payment-sec"><i class="fa-solid fa-credit-card"></i> Payments</button>
    </div>

    <!-- ── CONTENT ── -->
    <div id="reports-content">
        
        <!-- 1. FINANCIAL REPORT SECTION -->
        <div class="tab-pane" id="financial-sec" style="display:block;">
            <div class="stat-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background:rgba(22,86,184,.12); color:var(--blue);">
                        <i class="fa-solid fa-file-invoice-dollar"></i>
                    </div>
                    <div class="stat-label">Total Billed Charges</div>
                    <div class="stat-value"><?php echo $currency . number_format($total_billed_charges, 2); ?></div>
                    <div class="stat-sub">Excluding carried balance</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background:rgba(18,164,82,.12); color:var(--green);">
                        <i class="fa-solid fa-sack-dollar"></i>
                    </div>
                    <div class="stat-label">Total Cash Collected</div>
                    <div class="stat-value"><?php echo $currency . number_format($total_revenue, 2); ?></div>
                    <div class="stat-sub">Total collected revenue</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background:rgba(220,38,38,.12); color:var(--red);">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <div class="stat-label">Outstanding Balances</div>
                    <div class="stat-value"><?php echo $currency . number_format($outstanding_balance, 2); ?></div>
                    <div class="stat-sub">Total carried balances due</div>
                </div>
            </div>

            <div class="panel" style="animation-delay:.1s;">
                <div class="panel-head">
                    <div>
                        <div class="panel-title"><i class="fa-solid fa-file-invoice" style="margin-right:8px;color:var(--sky);"></i>Outstanding Invoices</div>
                        <div class="panel-sub">List of all unpaid or partially paid invoices.</div>
                    </div>
                    <button class="btn btn-outline btn-sm" onclick="exportTableToCSV('outstanding-invoices-tbl', 'outstanding_invoices_report')">
                        <i class="fa-solid fa-download"></i> Export
                    </button>
                </div>
                <div style="overflow-x:auto; padding: 0 4px 4px;">
                    <table class="tbl" id="outstanding-invoices-tbl">
                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Customer</th>
                                <th>Total Due</th>
                                <th>Due Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($unpaid_invoices)): ?>
                                <tr>
                                    <td colspan="5" style="text-align:center; padding:45px 20px; color:var(--muted); font-size:13.5px;">
                                        <i class="fa-solid fa-circle-check fa-2x" style="display:block;margin-bottom:12px;opacity:.25;color:var(--green);"></i>
                                        No unpaid invoices. Great job!
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($unpaid_invoices as $ui): ?>
                                    <tr>
                                        <td class="cell-mono"><?php echo htmlspecialchars($ui['invoice_number']); ?></td>
                                        <td>
                                            <div class="cell-name"><?php echo htmlspecialchars($ui['full_name']); ?></div>
                                            <div class="cell-sub">Meter: <?php echo htmlspecialchars($ui['meter_number']); ?></div>
                                        </td>
                                        <td class="cell-bal-due"><?php echo $currency . number_format($ui['total_amount'], 2); ?></td>
                                        <td class="cell-date"><?php echo date('d M Y', strtotime($ui['due_date'])); ?></td>
                                        <td>
                                            <?php if ($ui['status'] === 'Partial'): ?>
                                                <span class="badge b-partial"><i class="fa-solid fa-circle-half-stroke"></i> Partial</span>
                                            <?php else: ?>
                                                <span class="badge b-pending"><i class="fa-solid fa-clock"></i> Unpaid</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 2. CUSTOMERS REPORT SECTION -->
        <div class="tab-pane" id="customers-sec" style="display:none;">
            <div class="stat-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background:rgba(79,70,229,.12); color:var(--indigo);">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div class="stat-label">Total Customers</div>
                    <div class="stat-value"><?php echo number_format($cust_total); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background:rgba(10,171,138,.12); color:var(--teal);">
                        <i class="fa-solid fa-user-check"></i>
                    </div>
                    <div class="stat-label">Active Profiles</div>
                    <div class="stat-value"><?php echo number_format($cust_active); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background:rgba(220,38,38,.12); color:var(--red);">
                        <i class="fa-solid fa-user-xmark"></i>
                    </div>
                    <div class="stat-label">Inactive Profiles</div>
                    <div class="stat-value"><?php echo number_format($cust_inactive); ?></div>
                </div>
            </div>
        </div>

        <!-- 3. BILLING REPORT SECTION -->
        <div class="tab-pane" id="billing-sec" style="display:none;">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <div class="panel-title"><i class="fa-solid fa-calendar-days" style="margin-right:8px;color:var(--teal);"></i>Monthly Billing Summary</div>
                        <div class="panel-sub">Aggregated billing data grouped by month.</div>
                    </div>
                    <button class="btn btn-outline btn-sm" onclick="exportTableToCSV('monthly-billings-tbl', 'monthly_billing_summary')">
                        <i class="fa-solid fa-download"></i> Export
                    </button>
                </div>
                <div style="overflow-x:auto; padding: 0 4px 4px;">
                    <table class="tbl" id="monthly-billings-tbl">
                        <thead>
                            <tr>
                                <th>Period</th>
                                <th>Invoices</th>
                                <th>Consumption (m³)</th>
                                <th>Total Billed</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($monthly_billings)): ?>
                                <tr>
                                    <td colspan="4" style="text-align:center; padding:45px 20px; color:var(--muted); font-size:13.5px;">
                                        <i class="fa-solid fa-file-invoice fa-2x" style="display:block;margin-bottom:12px;opacity:.25;"></i>
                                        No monthly billings recorded yet.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($monthly_billings as $mb): ?>
                                    <tr>
                                        <td style="font-weight:700; color:var(--navy); font-size:14px;"><?php echo htmlspecialchars($mb['month_label']); ?></td>
                                        <td style="color:var(--sub); font-weight:500;"><?php echo number_format($mb['invoice_count']); ?></td>
                                        <td style="color:var(--sub); font-weight:500;"><?php echo number_format($mb['total_consumption'], 2); ?></td>
                                        <td style="font-family:'DM Mono',monospace; font-weight:800; color:var(--blue); text-shadow: 0 2px 4px rgba(22,86,184,0.1);"><?php echo $currency . number_format($mb['billed_amount'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 4. PAYMENT REPORT SECTION -->
        <div class="tab-pane" id="payment-sec" style="display:none;">
            <div class="panel" style="margin-bottom:24px;">
                <div class="panel-head">
                    <div>
                        <div class="panel-title"><i class="fa-solid fa-calendar-check" style="margin-right:8px;color:var(--green);"></i>Daily Payments (Last 15 Days)</div>
                        <div class="panel-sub">Daily transaction volumes and collected amounts.</div>
                    </div>
                    <button class="btn btn-outline btn-sm" onclick="exportTableToCSV('daily-payments-tbl', 'daily_payments_report')">
                        <i class="fa-solid fa-download"></i> Export
                    </button>
                </div>
                <div style="overflow-x:auto; padding: 0 4px 4px;">
                    <table class="tbl" id="daily-payments-tbl">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Transactions</th>
                                <th>Total Received</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($daily_payments)): ?>
                                <tr>
                                    <td colspan="3" style="text-align:center; padding:45px 20px; color:var(--muted); font-size:13.5px;">
                                        <i class="fa-solid fa-credit-card fa-2x" style="display:block;margin-bottom:12px;opacity:.25;"></i>
                                        No daily payments recorded yet.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($daily_payments as $dp): ?>
                                    <tr>
                                        <td style="font-weight:700; color:var(--navy); font-size:14px;"><?php echo date('d M Y', strtotime($dp['pay_date'])); ?></td>
                                        <td style="color:var(--sub); font-weight:500;"><?php echo number_format($dp['transaction_count']); ?></td>
                                        <td class="cell-bal-ok">+<?php echo $currency . number_format($dp['total_paid'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid-2">
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <div class="panel-title"><i class="fa-solid fa-chart-column" style="margin-right:8px;color:var(--sky);"></i>Monthly Payments</div>
                        </div>
                    </div>
                    <div style="overflow-x:auto; padding: 0 4px 4px;">
                        <table class="tbl">
                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th>Transactions</th>
                                    <th>Total Collected</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($monthly_payments)): ?>
                                    <tr>
                                        <td colspan="3" style="text-align:center; padding:45px 20px; color:var(--muted); font-size:13.5px;">No records.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($monthly_payments as $mp): ?>
                                        <tr>
                                            <td style="font-weight:700; color:var(--navy); font-size:14px;"><?php echo htmlspecialchars($mp['month_label']); ?></td>
                                            <td style="color:var(--sub); font-weight:500;"><?php echo number_format($mp['transaction_count']); ?></td>
                                            <td class="cell-bal-ok">+<?php echo $currency . number_format($mp['total_paid'], 2); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <div class="panel-title"><i class="fa-solid fa-chart-line" style="margin-right:8px;color:var(--indigo);"></i>Annual Payments</div>
                        </div>
                    </div>
                    <div style="overflow-x:auto; padding: 0 4px 4px;">
                        <table class="tbl">
                            <thead>
                                <tr>
                                    <th>Year</th>
                                    <th>Transactions</th>
                                    <th>Total Collected</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($annual_payments)): ?>
                                    <tr>
                                        <td colspan="3" style="text-align:center; padding:45px 20px; color:var(--muted); font-size:13.5px;">No records.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($annual_payments as $ap): ?>
                                        <tr>
                                            <td style="font-weight:700; color:var(--navy); font-size:14px;"><?php echo htmlspecialchars($ap['year_label']); ?></td>
                                            <td style="color:var(--sub); font-weight:500;"><?php echo number_format($ap['transaction_count']); ?></td>
                                            <td class="cell-bal-ok">+<?php echo $currency . number_format($ap['total_paid'], 2); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div><!-- /rep-page -->

<!-- Table-to-CSV Export Helper Script -->
<script>
function exportTableToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;

    let csvContent = "";
    const rows = table.querySelectorAll("tr");

    for (let i = 0; i < rows.length; i++) {
        const row = rows[i];
        const cols = row.querySelectorAll("td, th");
        const rowData = [];

        for (let j = 0; j < cols.length; j++) {
            let text = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, " ");
            text = text.replace(/"/g, '""'); 
            rowData.push('"' + text.trim() + '"');
        }

        csvContent += rowData.join(",") + "\r\n";
    }

    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");
    link.setAttribute("href", url);
    link.setAttribute("download", filename + "_" + new Date().toISOString().slice(0,10) + ".csv");
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// Fallback PDF download if not defined elsewhere
if (typeof downloadPDF === 'undefined') {
    function downloadPDF(elementId, filename) {
        window.print();
    }
}

// Tab switching logic
document.addEventListener('DOMContentLoaded', function() {
    const tabs = document.querySelectorAll('.report-tabs button');
    const panes = document.querySelectorAll('.tab-pane');
    
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            tabs.forEach(t => t.classList.remove('active'));
            panes.forEach(p => p.style.display = 'none');
            
            this.classList.add('active');
            const targetId = this.getAttribute('data-target');
            document.getElementById(targetId).style.display = 'block';
        });
    });
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>