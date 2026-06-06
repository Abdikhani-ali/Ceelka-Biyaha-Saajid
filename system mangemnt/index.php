<?php
// index.php
require_once __DIR__ . '/includes/header.php';

try {
    $total_cust       = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
    $active_cust      = $pdo->query("SELECT COUNT(*) FROM customers WHERE status = 'Active'")->fetchColumn();
    $metered_cust     = $pdo->query("SELECT COUNT(*) FROM customers WHERE customer_type = 'metered'")->fetchColumn();
    $non_metered_cust = $pdo->query("SELECT COUNT(*) FROM customers WHERE customer_type = 'non_metered'")->fetchColumn();
    $total_revenue    = $pdo->query("SELECT SUM(amount_paid) FROM payments")->fetchColumn() ?: 0.00;
    $total_outstanding= $pdo->query("SELECT SUM(balance) FROM customers")->fetchColumn() ?: 0.00;

    $recent_invoices_stmt = $pdo->query("
        SELECT i.*, c.full_name, c.meter_number, c.customer_type, c.fixed_price
        FROM invoices i JOIN customers c ON i.customer_id = c.id
        ORDER BY i.id DESC LIMIT 5
    ");
    $recent_invoices = $recent_invoices_stmt->fetchAll();

    $recent_payments_stmt = $pdo->query("
        SELECT p.*, c.full_name, c.customer_type, i.invoice_number
        FROM payments p JOIN customers c ON p.customer_id = c.id
        JOIN invoices i ON p.invoice_id = i.id
        ORDER BY p.id DESC LIMIT 5
    ");
    $recent_payments = $recent_payments_stmt->fetchAll();

    $chart_data = [];
    for ($i = 5; $i >= 0; $i--) {
        $month_start = date('Y-m-01 00:00:00', strtotime("-$i months"));
        $month_end   = date('Y-m-t 23:59:59',  strtotime("-$i months"));
        $month_label = date('M Y',              strtotime("-$i months"));
        $bill_stmt   = $pdo->prepare("SELECT SUM(total_amount) FROM invoices WHERE created_at BETWEEN ? AND ?");
        $bill_stmt->execute([$month_start, $month_end]);
        $billed      = $bill_stmt->fetchColumn() ?: 0;
        $pay_stmt    = $pdo->prepare("SELECT SUM(amount_paid) FROM payments WHERE payment_date BETWEEN ? AND ?");
        $pay_stmt->execute([$month_start, $month_end]);
        $paid        = $pay_stmt->fetchColumn() ?: 0;
        $chart_data[] = ['label'=>$month_label,'billed'=>(float)$billed,'paid'=>(float)$paid];
    }
} catch (PDOException $e) {
    die("Dashboard Query Error: " . $e->getMessage());
}

$currency = htmlspecialchars($sys_settings['currency'] ?? '$');
?>

<link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800;900&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
/* ═══════════════════════════════════════════
   TOKENS & VARIABLES
═══════════════════════════════════════════ */
:root {
    --navy:       #0a1f44;
    --blue:       #1656b8;
    --sky:        #2e8de8;
    --teal:       #0aab8a;
    --green:      #12a452;
    --amber:      #e09a0a;
    --red:        #e0352b;
    --indigo:     #4f46e5;
    --white:      #ffffff;
    --surface:    #eef2f7;
    --card:       rgba(255, 255, 255, 0.75);
    --border:     rgba(255, 255, 255, 0.8);
    --text:       #0a1f44;
    --sub:        #5a6a8a;
    --muted:      #8a9ab8;
    
    /* 3D Depth Shadows */
    --sh-xs:      0 2px 4px rgba(10,31,68,.04);
    --sh-sm:      0 8px 16px rgba(10,31,68,.06);
    --sh-md:      0 15px 30px rgba(10,31,68,.10);
    --sh-lg:      0 25px 50px rgba(10,31,68,.15);
    --sh-xl:      0 35px 70px rgba(10,31,68,.20);
    
    --r-sm:       12px;
    --r-md:       18px;
    --r-lg:       24px;
    --r-xl:       32px;
    --sidebar-w:  260px;
}

*,*::before,*::after { box-sizing:border-box; margin:0; padding:0; }

body {
    font-family: 'Sora', sans-serif;
    background: var(--surface);
    color: var(--text);
    font-size: 14px;
    min-height: 100vh;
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
        radial-gradient(circle at 15% 20%, rgba(22, 86, 184, 0.15) 0%, transparent 40%),
        radial-gradient(circle at 85% 80%, rgba(10, 171, 138, 0.15) 0%, transparent 40%),
        radial-gradient(circle at 50% 50%, rgba(79, 70, 229, 0.08) 0%, transparent 60%);
    z-index: -2;
    animation: bgFloat 20s ease-in-out infinite alternate;
}

@keyframes bgFloat {
    0% { transform: scale(1) translate(0, 0); }
    100% { transform: scale(1.1) translate(-20px, 20px); }
}

/* 3D Perspective Grid */
body::after {
    content: '';
    position: fixed;
    inset: 0;
    background-image:
        linear-gradient(rgba(10,31,68,0.04) 1px, transparent 1px),
        linear-gradient(90deg, rgba(10,31,68,0.04) 1px, transparent 1px);
    background-size: 50px 50px;
    z-index: -1;
    transform: perspective(500px) rotateX(60deg) translateY(-30%) scale(2.5);
    transform-origin: center top;
    opacity: 0.6;
    mask-image: linear-gradient(to bottom, transparent 0%, black 40%, black 60%, transparent 100%);
    pointer-events: none;
}

/* Floating Orbs */
.orb {
    position: fixed;
    border-radius: 50%;
    filter: blur(100px);
    opacity: 0.35;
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
   DASHBOARD WRAPPER
═══════════════════════════════════════════ */
.dash-wrap {
    position: relative;
    padding: 30px 30px 50px;
    min-height: 100vh;
    overflow: hidden;
}

.dash-wrap::before {
    content: '';
    position: fixed;
    top: 50%;
    left: calc(50% + var(--sidebar-w) / 2);
    transform: translate(-50%, -50%) perspective(1000px) rotateX(25deg);
    width: 600px;
    height: 600px;
    background: url('assets/images/logo.png') center/contain no-repeat;
    opacity: 0.02;
    pointer-events: none;
    z-index: 0;
    filter: saturate(0) drop-shadow(0 20px 40px rgba(0,0,0,0.1));
}

.dash-wrap > * { position: relative; z-index: 1; }

/* ═══════════════════════════════════════════
   TOPBAR (Glassmorphism 3D)
═══════════════════════════════════════════ */
.dash-topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 32px;
    background: rgba(255, 255, 255, 0.65);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border: 1px solid var(--border);
    border-radius: var(--r-xl);
    padding: 20px 28px;
    box-shadow:
        0 15px 35px rgba(10,31,68,0.08),
        inset 0 -3px 8px rgba(10,31,68,0.04),
        inset 0 3px 8px rgba(255,255,255,0.9);
    animation: slideDown .6s cubic-bezier(.23,1,.32,1) both;
    transform-style: preserve-3d;
}

.topbar-left .eyebrow {
    font-size: 11px; font-weight: 800; letter-spacing: 3px;
    text-transform: uppercase; color: var(--sky);
    margin-bottom: 6px;
    text-shadow: 0 2px 4px rgba(46,141,232,0.2);
}

.topbar-left h1 {
    font-size: 1.9rem; font-weight: 900;
    color: var(--navy); line-height: 1.1;
    letter-spacing: -.6px;
    text-shadow:
        0 2px 0 rgba(22,86,184,0.15),
        0 5px 15px rgba(22,86,184,0.1);
    transform: translateZ(20px);
}
.topbar-left h1 span { 
    background: linear-gradient(135deg, var(--blue), var(--sky));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    filter: drop-shadow(0 4px 8px rgba(22,86,184,0.3));
}
.topbar-left p { font-size: 13px; color: var(--sub); margin-top: 4px; font-weight: 500; }

.topbar-actions { display:flex; gap:14px; flex-wrap:wrap; }

/* 3D Pushable Buttons */
.btn-top {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 12px 24px; border-radius: 16px;
    font-family: 'Sora', sans-serif; font-size: 13.5px; font-weight: 700;
    border: none; cursor: pointer; text-decoration: none;
    transition: all 0.15s cubic-bezier(0.4, 0, 0.2, 1);
    letter-spacing: .2px;
    position: relative;
    transform: translateZ(15px);
}
.btn-navy {
    background: linear-gradient(135deg, var(--navy), var(--blue));
    color: #fff;
    box-shadow:
        0 8px 0 rgba(10,31,68,0.4),
        0 12px 20px rgba(22,86,184,0.3);
}
.btn-teal {
    background: linear-gradient(135deg, var(--teal), #0891b2);
    color: #fff;
    box-shadow:
        0 8px 0 rgba(10,171,138,0.4),
        0 12px 20px rgba(10,171,138,0.3);
}

.btn-top:hover {
    transform: translateY(-3px) translateZ(15px);
    filter: brightness(1.1);
}
.btn-navy:hover {
    box-shadow:
        0 11px 0 rgba(10,31,68,0.4),
        0 16px 25px rgba(22,86,184,0.4);
}
.btn-teal:hover {
    box-shadow:
        0 11px 0 rgba(10,171,138,0.4),
        0 16px 25px rgba(10,171,138,0.4);
}

.btn-top:active {
    transform: translateY(5px) translateZ(15px);
}
.btn-navy:active {
    box-shadow:
        0 3px 0 rgba(10,31,68,0.4),
        0 5px 10px rgba(22,86,184,0.3);
}
.btn-teal:active {
    box-shadow:
        0 3px 0 rgba(10,171,138,0.4),
        0 5px 10px rgba(10,171,138,0.3);
}

/* ═══════════════════════════════════════════
   STAT GRID (Neumorphic 3D Cards)
═══════════════════════════════════════════ */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(6,1fr);
    gap: 20px;
    margin-bottom: 28px;
}
@media(max-width:1300px){ .stats-grid{ grid-template-columns:repeat(3,1fr); } }
@media(max-width:820px){  .stats-grid{ grid-template-columns:repeat(2,1fr); } }
@media(max-width:480px){  .stats-grid{ grid-template-columns:1fr; } }

.scard {
    background: linear-gradient(145deg, #ffffff, #f0f4f9);
    border: 1px solid rgba(255,255,255,0.9);
    border-radius: var(--r-lg);
    padding: 24px 20px 20px;
    position: relative; overflow: visible;
    box-shadow:
        15px 15px 30px rgba(10, 31, 68, 0.10),
        -15px -15px 30px rgba(255, 255, 255, 0.95),
        inset 0 -5px 10px rgba(10, 31, 68, 0.05),
        inset 0 5px 10px rgba(255, 255, 255, 0.9);
    transition: transform 0.3s cubic-bezier(0.2, 0.8, 0.2, 1), box-shadow 0.3s;
    animation: riseUp .6s cubic-bezier(.23,1,.32,1) both;
    cursor: default;
    transform-style: preserve-3d;
}

/* Glowing Gradient Border on Hover */
.scard::before {
    content: '';
    position: absolute;
    inset: 0;
    border-radius: var(--r-lg);
    padding: 2px;
    background: linear-gradient(135deg, var(--sc-icolor), transparent, var(--sc-icolor));
    -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
    -webkit-mask-composite: xor;
    mask-composite: exclude;
    opacity: 0;
    transition: opacity 0.4s;
    pointer-events: none;
    z-index: 2;
}
.scard:hover::before { opacity: 1; }

.scard:hover {
    box-shadow:
        25px 25px 50px rgba(10, 31, 68, 0.15),
        -25px -25px 50px rgba(255, 255, 255, 1),
        inset 0 -8px 15px rgba(10, 31, 68, 0.08),
        inset 0 8px 15px rgba(255, 255, 255, 1);
}

.scard::after {
    content:'';
    position: absolute; right: -15px; bottom: -20px;
    font-size: 80px; line-height:1;
    color: var(--sc-ghost);
    pointer-events: none;
    opacity: .04;
    transform: translateZ(-40px) scale(1.3);
}

.scard-icon {
    width: 52px; height: 52px; border-radius: 16px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.25rem;
    background: var(--sc-ibg);
    color: var(--sc-icolor);
    margin-bottom: 18px;
    box-shadow:
        0 12px 24px rgba(0,0,0,0.12),
        inset 0 -4px 8px rgba(0,0,0,0.08),
        inset 0 4px 8px rgba(255,255,255,0.5);
    transition: transform 0.4s cubic-bezier(0.2, 0.8, 0.2, 1);
    transform: translateZ(45px);
}
.scard:hover .scard-icon { 
    transform: translateZ(70px) rotate(12deg) scale(1.15); 
}

.scard-label {
    font-size: 10.5px; font-weight: 800;
    letter-spacing: 2px; text-transform: uppercase;
    color: var(--muted); margin-bottom: 6px;
    transform: translateZ(15px);
}
.scard-value {
    font-size: 1.9rem; font-weight: 900;
    color: var(--navy); line-height: 1; margin-bottom: 10px;
    letter-spacing: -.6px;
    text-shadow: 0 3px 6px rgba(10,31,68,0.08);
    transform: translateZ(25px);
}
.scard-delta {
    display: inline-flex; align-items: center; gap: 5px;
    font-size: 11.5px; font-weight: 700;
    padding: 4px 12px; border-radius: 20px;
    transform: translateZ(10px);
    box-shadow: 0 4px 10px rgba(0,0,0,0.05);
}
.delta-up   { background:rgba(18,164,82,.12); color:var(--green); }
.delta-dn   { background:rgba(224,53,43,.12);  color:var(--red); }
.delta-neu  { background:rgba(90,106,138,.12); color:var(--sub); }

.scard:nth-child(1){animation-delay:.05s}
.scard:nth-child(2){animation-delay:.10s}
.scard:nth-child(3){animation-delay:.15s}
.scard:nth-child(4){animation-delay:.20s}
.scard:nth-child(5){animation-delay:.25s}
.scard:nth-child(6){animation-delay:.30s}

/* ═══════════════════════════════════════════
   PANELS (Glassmorphism 3D)
═══════════════════════════════════════════ */
.panels-row {
    display: grid;
    gap: 24px;
    margin-bottom: 26px;
}
.panels-row.two-col { grid-template-columns: 1fr 1fr; }
.panels-row.one-col { grid-template-columns: 1fr; }
@media(max-width:1060px){ .panels-row.two-col{ grid-template-columns:1fr; } }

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
    display: flex; flex-direction: column;
    animation: riseUp .7s cubic-bezier(.23,1,.32,1) .15s both;
    position: relative;
    transform-style: preserve-3d;
    transition: transform 0.4s, box-shadow 0.4s;
}

/* Panel Glowing Border */
.panel::before {
    content: '';
    position: absolute;
    inset: 0;
    border-radius: var(--r-xl);
    padding: 1.5px;
    background: linear-gradient(135deg, rgba(46,141,232,0.6), transparent, rgba(10,171,138,0.6));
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
    padding: 22px 26px 20px;
    border-bottom: 1px solid rgba(10,31,68,0.06);
    display: flex; align-items: center; justify-content: space-between; gap: 14px;
    background: rgba(255,255,255,0.5);
    border-radius: var(--r-xl) var(--r-xl) 0 0;
    transform: translateZ(10px);
}
.ph-left { display:flex; flex-direction:column; gap:3px; }
.panel-title {
    font-size: 15px; font-weight: 800; color: var(--navy);
    letter-spacing: -.2px;
    text-shadow: 0 2px 4px rgba(255,255,255,0.8);
}
.panel-sub { font-size: 12px; color: var(--muted); font-weight: 500; }

.badge-live {
    display: inline-flex; align-items: center; gap: 6px;
    font-size: 11.5px; font-weight: 700;
    padding: 6px 14px; border-radius: 20px;
    background: rgba(46,141,232,.12); color: var(--sky);
    box-shadow: 0 4px 10px rgba(46,141,232,0.15);
}
.badge-live i { font-size: 8px; animation: pulse 2s infinite; }
@keyframes pulse { 0%,100%{opacity:1; transform:scale(1)}50%{opacity:.4; transform:scale(0.8)} }

.btn-all {
    font-size: 12px; font-weight: 700;
    color: var(--blue); text-decoration: none;
    padding: 8px 16px; border-radius: 10px;
    border: 1.5px solid rgba(22,86,184,.25);
    transition: all .25s;
    white-space: nowrap;
    background: rgba(255,255,255,0.5);
}
.btn-all:hover {
    background: var(--blue); color: #fff;
    border-color: var(--blue);
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(22,86,184,0.3);
}

/* Chart 3D Holographic Frame */
.chart-area {
    background: linear-gradient(145deg, rgba(240,244,249,0.6), rgba(255,255,255,0.9));
    border-radius: 24px;
    box-shadow:
        inset 6px 6px 15px rgba(10,31,68,0.06),
        inset -6px -6px 15px rgba(255,255,255,0.9);
    padding: 24px;
    margin: 0 22px 24px;
    transform: translateZ(5px);
    position: relative;
}
.chart-legend {
    display: flex; gap: 20px; flex-wrap: wrap;
    padding: 0 26px 16px;
}
.leg-item {
    display: flex; align-items: center; gap: 8px;
    font-size: 12.5px; font-weight: 600; color: var(--sub);
}
.leg-dot {
    width: 12px; height: 12px; border-radius: 50%;
    flex-shrink: 0;
    box-shadow: 0 3px 8px rgba(0,0,0,0.15);
}

/* ═══════════════════════════════════════════
   TABLE (3D Rows)
═══════════════════════════════════════════ */
.tbl { width:100%; border-collapse:separate; border-spacing: 0; }
.tbl thead th {
    padding: 14px 20px;
    font-size: 10.5px; font-weight: 800;
    letter-spacing: 1.8px; text-transform: uppercase;
    color: var(--muted);
    background: rgba(10,31,68,.03);
    border-bottom: 1px solid rgba(10,31,68,0.06);
    white-space: nowrap;
    box-shadow: inset 0 -2px 4px rgba(10,31,68,0.03);
}
.tbl thead th:first-child { border-radius: var(--r-md) 0 0 0; }
.tbl thead th:last-child  { border-radius: 0 var(--r-md) 0 0; }

.tbl tbody td {
    padding: 16px 20px;
    font-size: 13.5px;
    border-bottom: 1px solid rgba(10,31,68,0.04);
    vertical-align: middle;
    transition: all 0.3s;
}
.tbl tbody tr:last-child td { border-bottom: none; }

.tbl tbody tr {
    transition: all 0.35s cubic-bezier(0.2, 0.8, 0.2, 1);
    transform-style: preserve-3d;
    position: relative;
}
.tbl tbody tr:hover {
    background: rgba(46,141,232,0.04);
    transform: translateX(10px) scale(1.01);
    box-shadow: -10px 0 25px rgba(46,141,232,0.08);
}
.tbl tbody tr:hover td:first-child { border-radius: 14px 0 0 14px; }
.tbl tbody tr:hover td:last-child  { border-radius: 0 14px 14px 0; }

/* Avatar 3D */
.av {
    width: 40px; height: 40px; border-radius: 12px;
    display: inline-flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: 14px; color: #fff;
    flex-shrink: 0;
    box-shadow:
        0 10px 20px rgba(0,0,0,0.15),
        inset 0 -4px 8px rgba(0,0,0,0.15),
        inset 0 4px 8px rgba(255,255,255,0.3);
    transform: translateZ(20px);
    transition: transform 0.4s cubic-bezier(0.2, 0.8, 0.2, 1);
}
.tbl tbody tr:hover .av {
    transform: translateZ(35px) rotate(-8deg) scale(1.15);
}

.nc { display:flex; align-items:center; gap:12px; }
.nn { font-weight: 700; color: var(--navy); font-size:14px; line-height:1.2; }
.ns { font-size: 11.5px; color: var(--muted); font-weight: 500; }

.lnk { font-weight: 700; text-decoration: none; transition: all 0.2s; }
.lnk:hover { text-decoration: underline; transform: translateX(2px); display: inline-block; }
.lnk-blue  { color: var(--blue); }
.lnk-teal  { color: var(--teal); }
.ds { font-size: 11.5px; color: var(--muted); margin-top: 2px; font-weight: 500; }

/* Badges */
.badge {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 5px 12px; border-radius: 20px;
    font-size: 11.5px; font-weight: 700; white-space: nowrap;
    box-shadow: 0 4px 10px rgba(0,0,0,0.05);
    transition: transform 0.2s;
}
.tbl tbody tr:hover .badge { transform: scale(1.05); }

.b-paid    { background:rgba(18,164,82,.12);  color:var(--green); }
.b-pending { background:rgba(224,154,10,.14); color:var(--amber); }
.b-partial { background:rgba(79,70,229,.12);  color:var(--indigo);}
.b-metered { background:rgba(46,141,232,.12); color:var(--sky);   }
.b-fixed   { background:rgba(224,154,10,.12); color:var(--amber); }
.b-cash    { background:rgba(18,164,82,.12);  color:var(--green); }
.b-mobile  { background:rgba(22,86,184,.12);  color:var(--blue);  }
.b-method  { background:rgba(90,106,138,.12); color:var(--sub);   }

.amount-pos{ font-weight:800; color:var(--green); font-family:'DM Mono',monospace; font-size:13.5px; text-shadow: 0 2px 4px rgba(18,164,82,0.1); }
.amount-n  { font-weight:800; color:var(--navy);  font-family:'DM Mono',monospace; font-size:13.5px; }

.empty { text-align:center; padding:40px 20px; color:var(--muted); font-size:13.5px; }

/* ═══════════════════════════════════════════
   KEYFRAMES
═══════════════════════════════════════════ */
@keyframes riseUp {
    from { opacity:0; transform:translateY(30px) perspective(1000px) rotateX(10deg); }
    to   { opacity:1; transform:translateY(0) perspective(1000px) rotateX(0); }
}
@keyframes slideDown {
    from { opacity:0; transform:translateY(-20px) perspective(1000px) rotateX(-10deg); }
    to   { opacity:1; transform:translateY(0) perspective(1000px) rotateX(0); }
}

/* ═══════════════════════════════════════════
   SCROLLBAR
═══════════════════════════════════════════ */
::-webkit-scrollbar { width:8px; height:8px; }
::-webkit-scrollbar-track { background:transparent; }
::-webkit-scrollbar-thumb { 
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
        document.querySelectorAll('.scard, .panel').forEach(card => {
            card.addEventListener('mousemove', (e) => {
                const rect = card.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                const centerX = rect.width / 2;
                const centerY = rect.height / 2;

                // Max rotation 6 degrees
                const rotateX = ((y - centerY) / centerY) * -6; 
                const rotateY = ((x - centerX) / centerX) * 6;

                card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale3d(1.015, 1.015, 1.015)`;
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

<!-- ══════════ DASHBOARD CONTENT ══════════ -->
<div class="dash-wrap">

    <!-- TOPBAR -->
    <div class="dash-topbar">
        <div class="topbar-left">
            <div class="eyebrow">Ceelka Biyaha Saajid</div>
            <h1>Dashboard <span>Overview</span></h1>
            <p>Welcome back — here's what's happening with your system today.</p>
        </div>
        <div class="topbar-actions">
            <a href="customers.php?action=add" class="btn-top btn-navy">
                <i class="fa-solid fa-user-plus"></i> New Customer
            </a>
            <a href="invoices.php?action=create" class="btn-top btn-teal">
                <i class="fa-solid fa-file-invoice-dollar"></i> Create Invoice
            </a>
        </div>
    </div>

    <!-- STAT CARDS -->
    <div class="stats-grid">

        <div class="scard" style="--sc-grad:linear-gradient(90deg,#1656b8,#2e8de8);--sc-ibg:rgba(22,86,184,.12);--sc-icolor:var(--blue);--sc-ghost:#1656b8;">
            <div class="scard-icon"><i class="fa-solid fa-users"></i></div>
            <div class="scard-label">Total Customers</div>
            <div class="scard-value"><?php echo number_format($total_cust); ?></div>
            <span class="scard-delta delta-up"><i class="fa-solid fa-arrow-trend-up"></i> +12% month</span>
        </div>

        <div class="scard" style="--sc-grad:linear-gradient(90deg,#0aab8a,#0891b2);--sc-ibg:rgba(10,171,138,.12);--sc-icolor:var(--teal);--sc-ghost:#0aab8a;">
            <div class="scard-icon"><i class="fa-solid fa-gauge-high"></i></div>
            <div class="scard-label">Metered</div>
            <div class="scard-value"><?php echo number_format($metered_cust); ?></div>
            <span class="scard-delta delta-neu"><i class="fa-solid fa-minus"></i> Active meters</span>
        </div>

        <div class="scard" style="--sc-grad:linear-gradient(90deg,#e09a0a,#f59e0b);--sc-ibg:rgba(224,154,10,.12);--sc-icolor:var(--amber);--sc-ghost:#e09a0a;">
            <div class="scard-icon"><i class="fa-solid fa-building"></i></div>
            <div class="scard-label">Non-Metered</div>
            <div class="scard-value"><?php echo number_format($non_metered_cust); ?></div>
            <span class="scard-delta delta-neu"><i class="fa-solid fa-minus"></i> Fixed rate</span>
        </div>

        <div class="scard" style="--sc-grad:linear-gradient(90deg,#12a452,#0aab8a);--sc-ibg:rgba(18,164,82,.12);--sc-icolor:var(--green);--sc-ghost:#12a452;">
            <div class="scard-icon"><i class="fa-solid fa-user-check"></i></div>
            <div class="scard-label">Active</div>
            <div class="scard-value"><?php echo number_format($active_cust); ?></div>
            <span class="scard-delta delta-up"><i class="fa-solid fa-check"></i> All good</span>
        </div>

        <div class="scard" style="--sc-grad:linear-gradient(90deg,#0aab8a,#1656b8);--sc-ibg:rgba(10,171,138,.12);--sc-icolor:var(--teal);--sc-ghost:#0aab8a;">
            <div class="scard-icon"><i class="fa-solid fa-money-bill-trend-up"></i></div>
            <div class="scard-label">Total Revenue</div>
            <div class="scard-value"><?php echo $currency . number_format($total_revenue,2); ?></div>
            <span class="scard-delta delta-up"><i class="fa-solid fa-arrow-trend-up"></i> +8.5%</span>
        </div>

        <div class="scard" style="--sc-grad:linear-gradient(90deg,#e0352b,#f97316);--sc-ibg:rgba(224,53,43,.12);--sc-icolor:var(--red);--sc-ghost:#e0352b;">
            <div class="scard-icon"><i class="fa-solid fa-file-invoice-dollar"></i></div>
            <div class="scard-label">Outstanding</div>
            <div class="scard-value"><?php echo $currency . number_format($total_outstanding,2); ?></div>
            <span class="scard-delta delta-dn"><i class="fa-solid fa-exclamation"></i> Needs attention</span>
        </div>

    </div>

    <!-- CHART PANEL -->
    <div class="panels-row one-col" style="margin-bottom:26px;">
        <div class="panel">
            <div class="panel-head">
                <div class="ph-left">
                    <div class="panel-title">Financial Overview</div>
                    <div class="panel-sub">Billed vs Collected — last 6 months</div>
                </div>
                <span class="badge-live"><i class="fa-solid fa-circle"></i> Live Data</span>
            </div>
            <div class="chart-legend">
                <div class="leg-item"><span class="leg-dot" style="background:linear-gradient(135deg, #1656b8, #2e8de8);"></span> Billed</div>
                <div class="leg-item"><span class="leg-dot" style="background:linear-gradient(135deg, #0aab8a, #0891b2);"></span> Collected</div>
            </div>
            <div class="chart-area">
                <canvas id="revenueChart" style="max-height:320px;"></canvas>
            </div>
        </div>
    </div>

    <!-- TABLES ROW -->
    <div class="panels-row two-col">

        <!-- Recent Invoices -->
        <div class="panel">
            <div class="panel-head">
                <div class="ph-left">
                    <div class="panel-title">Recent Invoices</div>
                    <div class="panel-sub">Latest 5 billing records</div>
                </div>
                <a href="invoices.php" class="btn-all">View all →</a>
            </div>
            <div style="overflow-x:auto; padding: 0 4px 4px;">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Customer</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if(empty($recent_invoices)): ?>
                        <tr><td colspan="5"><div class="empty"><i class="fa-regular fa-folder-open fa-2x" style="display:block;margin-bottom:10px;"></i>No invoices yet</div></td></tr>
                    <?php else: ?>
                        <?php
                        $avc = ['#1656b8','#0aab8a','#4f46e5','#e09a0a','#e0352b','#0891b2'];
                        foreach($recent_invoices as $inv):
                            $init  = strtoupper(substr($inv['full_name'],0,1));
                            $color = $avc[$inv['id'] % count($avc)];
                        ?>
                        <tr>
                            <td>
                                <a href="invoices.php?action=view&id=<?php echo $inv['id']; ?>" class="lnk lnk-blue"><?php echo htmlspecialchars($inv['invoice_number']); ?></a>
                                <div class="ds"><i class="fa-regular fa-calendar" style="margin-right:4px;"></i><?php echo date('d M Y',strtotime($inv['created_at'])); ?></div>
                            </td>
                            <td>
                                <div class="nc">
                                    <div class="av" style="background:linear-gradient(135deg, <?php echo $color; ?>, <?php echo $color; ?>dd);"><?php echo $init; ?></div>
                                    <div>
                                        <div class="nn"><?php echo htmlspecialchars($inv['full_name']); ?></div>
                                        <div class="ns">
                                            <?php if($inv['customer_type']==='metered'): ?>
                                                <i class="fa-solid fa-gauge-high"></i> <?php echo htmlspecialchars($inv['meter_number']); ?>
                                            <?php else: ?><i class="fa-solid fa-building"></i> Fixed<?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if($inv['customer_type']==='metered'): ?>
                                    <span class="badge b-metered">Metered</span>
                                <?php else: ?>
                                    <span class="badge b-fixed">Non-Metered</span>
                                <?php endif; ?>
                            </td>
                            <td class="amount-n"><?php echo $currency.number_format($inv['total_amount'],2); ?></td>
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
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Payments -->
        <div class="panel">
            <div class="panel-head">
                <div class="ph-left">
                    <div class="panel-title">Recent Payments</div>
                    <div class="panel-sub">Latest 5 collected payments</div>
                </div>
                <a href="payments.php" class="btn-all">View all →</a>
            </div>
            <div style="overflow-x:auto; padding: 0 4px 4px;">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Receipt</th>
                            <th>Customer</th>
                            <th>Paid</th>
                            <th>Method</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if(empty($recent_payments)): ?>
                        <tr><td colspan="4"><div class="empty"><i class="fa-regular fa-folder-open fa-2x" style="display:block;margin-bottom:10px;"></i>No payments yet</div></td></tr>
                    <?php else: ?>
                        <?php foreach($recent_payments as $pay):
                            $init  = strtoupper(substr($pay['full_name'],0,1));
                            $color = $avc[$pay['id'] % count($avc)];
                            $ml    = strtolower($pay['payment_method']);
                            $mc    = (strpos($ml,'mobile')!==false||strpos($ml,'money')!==false) ? 'b-mobile' : (strpos($ml,'cash')!==false ? 'b-cash' : 'b-method');
                        ?>
                        <tr>
                            <td>
                                <a href="payments.php?action=receipt&id=<?php echo $pay['id']; ?>" class="lnk lnk-teal"><?php echo htmlspecialchars($pay['payment_number']); ?></a>
                                <div class="ds"><i class="fa-regular fa-calendar" style="margin-right:4px;"></i><?php echo date('d M Y',strtotime($pay['payment_date'])); ?></div>
                            </td>
                            <td>
                                <div class="nc">
                                    <div class="av" style="background:linear-gradient(135deg, <?php echo $color; ?>, <?php echo $color; ?>dd);"><?php echo $init; ?></div>
                                    <div>
                                        <div class="nn"><?php echo htmlspecialchars($pay['full_name']); ?></div>
                                        <div class="ns">Inv: <?php echo htmlspecialchars($pay['invoice_number']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="amount-pos">+<?php echo $currency.number_format($pay['amount_paid'],2); ?></td>
                            <td><span class="badge <?php echo $mc; ?>"><?php echo htmlspecialchars($pay['payment_method']); ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div><!-- /panels-row -->
</div><!-- /dash-wrap -->

<!-- CHART SCRIPT -->
<script>
document.addEventListener('DOMContentLoaded',function(){
    const ctx    = document.getElementById('revenueChart').getContext('2d');
    const labels = <?php echo json_encode(array_column($chart_data,'label')); ?>;
    const billed = <?php echo json_encode(array_column($chart_data,'billed')); ?>;
    const paid   = <?php echo json_encode(array_column($chart_data,'paid')); ?>;
    const cur    = '<?php echo $currency; ?>';

    /* 3D-like gradient fills */
    const gBlue = ctx.createLinearGradient(0,0,0,350);
    gBlue.addColorStop(0,'rgba(22,86,184,0.95)');
    gBlue.addColorStop(0.7,'rgba(46,141,232,0.8)');
    gBlue.addColorStop(1,'rgba(46,141,232,0.4)');

    const gTeal = ctx.createLinearGradient(0,0,0,350);
    gTeal.addColorStop(0,'rgba(10,171,138,0.95)');
    gTeal.addColorStop(0.7,'rgba(8,145,178,0.8)');
    gTeal.addColorStop(1,'rgba(8,145,178,0.4)');

    new Chart(ctx,{
        type:'bar',
        data:{
            labels,
            datasets:[
                { 
                    label:'Billed',    
                    data:billed, 
                    backgroundColor:gBlue, 
                    borderRadius:12, 
                    borderSkipped:false,
                    boxShadow: '0 10px 20px rgba(22,86,184,0.3)' // Note: Chart.js doesn't natively support box-shadow on bars without plugins, but gradient gives depth
                },
                { 
                    label:'Collected', 
                    data:paid,   
                    backgroundColor:gTeal, 
                    borderRadius:12, 
                    borderSkipped:false 
                }
            ]
        },
        options:{
            responsive:true, maintainAspectRatio:false,
            plugins:{
                legend:{ display:false },
                tooltip:{
                    backgroundColor:'rgba(10, 31, 68, 0.9)',
                    titleFont:{ family:'Sora',size:13,weight:'800' },
                    bodyFont:{ family:'Sora',size:14,weight:'600' },
                    padding:14, cornerRadius:14,
                    displayColors: false,
                    callbacks:{ 
                        label: c=>' '+c.dataset.label+': '+cur+c.parsed.y.toLocaleString(undefined,{minimumFractionDigits:2}),
                        title: () => ''
                    }
                }
            },
            scales:{
                x:{
                    grid:{ display:false },
                    border:{ display:false },
                    ticks:{ font:{ family:'Sora',size:13,weight:'700' }, color:'#8a9ab8' }
                },
                y:{
                    beginAtZero:true,
                    grid:{ color:'rgba(10,31,68,0.06)', drawBorder:false },
                    border:{ display:false },
                    ticks:{
                        font:{ family:'Sora',size:13,weight:'700' }, color:'#8a9ab8',
                        callback: v=>cur+v.toLocaleString()
                    }
                }
            },
            animation:{ duration:1200, easing:'easeOutQuart' }
        }
    });
});
</script>
 
<?php require_once __DIR__ . '/includes/footer.php'; ?>