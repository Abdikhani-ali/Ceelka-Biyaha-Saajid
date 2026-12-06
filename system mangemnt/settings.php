<?php
// settings.php
require_once __DIR__ . '/includes/header.php';

// Restricted to Admins and Managers
check_roles(['Admin', 'Manager']);

// Process updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company_name = trim($_POST['company_name']);
    $address = trim($_POST['address']);
    $phone_number = trim($_POST['phone_number']);
    $currency = trim($_POST['currency']);
    $water_price_per_unit = (float)$_POST['water_price_per_unit'];
    $invoice_prefix = trim($_POST['invoice_prefix']);
    $due_days = (int)$_POST['due_days'];

    if (empty($company_name) || empty($currency) || $water_price_per_unit <= 0 || $due_days <= 0) {
        $_SESSION['error'] = "Company name, currency, water unit price (>0), and due days (>0) are required.";
    } else {
        try {
            $pdo->beginTransaction();

            // Handle logo upload if provided
            $logo_path = $sys_settings['company_logo'] ?? null;
            if (isset($_FILES['company_logo']) && $_FILES['company_logo']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['company_logo']['tmp_name'];
                $fileName = $_FILES['company_logo']['name'];
                $fileSize = $_FILES['company_logo']['size'];
                $fileType = $_FILES['company_logo']['type'];
                
                $fileNameCmps = explode(".", $fileName);
                $fileExtension = strtolower(end($fileNameCmps));

                // Allowed extensions
                $allowedfileExtensions = ['jpg', 'gif', 'png', 'jpeg', 'webp'];
                if (in_array($fileExtension, $allowedfileExtensions)) {
                    $uploadFileDir = __DIR__ . '/assets/uploads/';
                    if (!is_dir($uploadFileDir)) {
                        mkdir($uploadFileDir, 0777, true);
                    }
                    $newFileName = 'logo_' . time() . '.' . $fileExtension;
                    $dest_path = $uploadFileDir . $newFileName;

                    if (move_uploaded_file($fileTmpPath, $dest_path)) {
                        // Delete old logo if exists
                        if ($logo_path && file_exists(__DIR__ . '/' . $logo_path)) {
                            unlink(__DIR__ . '/' . $logo_path);
                        }
                        $logo_path = 'assets/uploads/' . $newFileName;
                    } else {
                        throw new Exception("Error moving uploaded logo file.");
                    }
                } else {
                    throw new Exception("Invalid logo file format. Allowed: JPG, PNG, GIF, WEBP.");
                }
            }

            // Update settings row
            $stmt = $pdo->prepare("
                UPDATE settings 
                SET company_name = ?, company_logo = ?, address = ?, phone_number = ?, currency = ?, water_price_per_unit = ?, invoice_prefix = ?, due_days = ? 
                WHERE id = 1
            ");
            $stmt->execute([
                $company_name,
                $logo_path,
                $address,
                $phone_number,
                $currency,
                $water_price_per_unit,
                $invoice_prefix,
                $due_days
            ]);

            $pdo->commit();
            $_SESSION['success'] = "System settings updated successfully!";
            
            // Reload page to refresh header settings
            header("Location: settings.php");
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Settings update error: " . $e->getMessage();
        }
    }
}

$currency = htmlspecialchars($sys_settings['currency'] ?? '$');
$logo = !empty($sys_settings['company_logo']) ? $sys_settings['company_logo'] : null;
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
.set-page {
    padding: 30px 30px 50px;
    min-height: 100vh;
    position: relative;
    overflow: hidden;
}
.set-page::before {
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
.set-page > * { position: relative; z-index: 1; }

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

.form-grid-4 { display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:22px; }
@media(max-width:900px){ .form-grid-4{ grid-template-columns:1fr 1fr; } }
@media(max-width:560px){ .form-grid-4{ grid-template-columns:1fr; } }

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
.fhint{ font-size:11.5px; color:var(--muted); margin-top:6px; font-weight: 500; }

.form-footer {
    display:flex; justify-content:flex-end; gap:12px;
    padding: 26px 0 0; margin-top:26px;
    border-top: 1px solid rgba(10,31,68,0.06);
}

/* ═══════════════════════════════════════════
   FILE INPUT & LOGO (3D Neumorphic)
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
    padding: 28px;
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

.logo-preview-box {
    width: 140px;
    height: 140px;
    border: 1.5px solid var(--border);
    border-radius: var(--r-lg);
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(145deg, rgba(240,244,249,0.6), rgba(255,255,255,0.9));
    overflow: hidden;
    box-shadow: 
        inset 5px 5px 12px rgba(10,31,68,0.05), 
        inset -5px -5px 12px rgba(255,255,255,0.9),
        0 8px 20px rgba(10,31,68,0.04);
}
.logo-preview-box img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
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
                if(e.target.closest('input, select, button, a, textarea, label')) return;
                
                const rect = card.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                const centerX = rect.width / 2;
                const centerY = rect.height / 2;

                const rotateX = ((y - centerY) / centerY) * -2; 
                const rotateY = ((x - centerX) / centerX) * 2;

                card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale3d(1.002, 1.002, 1.002)`;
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

<div class="set-page">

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
        <div class="pg-eyebrow">System</div>
        <div class="pg-title">System Settings</div>
        <div class="pg-sub">Configure company details, billing parameters, and global preferences.</div>
    </div>
</div>

<form action="settings.php" method="POST" enctype="multipart/form-data">
    
    <!-- Section 1: Company Profile -->
    <div class="panel" style="margin-bottom:24px; animation-delay:.05s;">
        <div class="panel-head">
            <div>
                <div class="panel-title"><i class="fa-solid fa-building" style="margin-right:8px;color:var(--sky);"></i>Company Profile</div>
                <div class="panel-sub">Basic information about your company.</div>
            </div>
        </div>
        <div style="padding:32px 30px 10px;">
            <div class="form-grid">
                <div>
                    <label class="flabel">Company Name <span style="color:var(--red);">*</span></label>
                    <input type="text" name="company_name" id="company_name" class="finput" value="<?php echo htmlspecialchars($sys_settings['company_name'] ?? ''); ?>" required placeholder="Enter company name">
                </div>
                <div>
                    <label class="flabel">Phone Number</label>
                    <input type="text" name="phone_number" id="phone_number" class="finput" value="<?php echo htmlspecialchars($sys_settings['phone_number'] ?? ''); ?>" placeholder="e.g. +252 61 XXXXXXX">
                </div>
                <div class="span2">
                    <label class="flabel">Office Address</label>
                    <textarea name="address" id="address" rows="2" class="finput" style="resize:vertical;" placeholder="Enter full company address"><?php echo htmlspecialchars($sys_settings['address'] ?? ''); ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 2: Billing & Invoicing -->
    <div class="panel" style="margin-bottom:24px; animation-delay:.1s;">
        <div class="panel-head">
            <div>
                <div class="panel-title"><i class="fa-solid fa-file-invoice-dollar" style="margin-right:8px;color:var(--teal);"></i>Billing & Invoicing</div>
                <div class="panel-sub">Configure currency, pricing, and invoice generation rules.</div>
            </div>
        </div>
        <div style="padding:32px 30px 10px;">
            <div class="form-grid-4">
                <div>
                    <label class="flabel">Currency Symbol <span style="color:var(--red);">*</span></label>
                    <input type="text" name="currency" id="currency" class="finput" value="<?php echo htmlspecialchars($sys_settings['currency'] ?? '$'); ?>" required placeholder="$, €, Sh.So.">
                </div>
                <div>
                    <label class="flabel">Water Price / Unit (m³) <span style="color:var(--red);">*</span></label>
                    <input type="number" step="0.01" name="water_price_per_unit" id="water_price_per_unit" class="finput" value="<?php echo htmlspecialchars($sys_settings['water_price_per_unit'] ?? '1.50'); ?>" required>
                </div>
                <div>
                    <label class="flabel">Invoice Prefix</label>
                    <input type="text" name="invoice_prefix" id="invoice_prefix" class="finput" value="<?php echo htmlspecialchars($sys_settings['invoice_prefix'] ?? 'INV'); ?>" placeholder="INV">
                </div>
                <div>
                    <label class="flabel">Grace Period (Days)</label>
                    <input type="number" name="due_days" id="due_days" class="finput" value="<?php echo htmlspecialchars($sys_settings['due_days'] ?? '15'); ?>" min="1">
                </div>
            </div>
        </div>
    </div>

    <!-- Section 3: Branding / Logo -->
    <div class="panel" style="margin-bottom:24px; animation-delay:.15s;">
        <div class="panel-head">
            <div>
                <div class="panel-title"><i class="fa-solid fa-palette" style="margin-right:8px;color:var(--indigo);"></i>Branding & Logo</div>
                <div class="panel-sub">Upload your company logo to be used on invoices and receipts.</div>
            </div>
        </div>
        <div style="padding:32px 30px 10px;">
            <div class="form-grid">
                <div class="span2">
                    <label class="flabel">Update Company Logo</label>
                    <div class="file-input-wrapper">
                        <div class="file-input-display">
                            <i class="fa-solid fa-cloud-arrow-up" style="margin-right:8px;"></i>
                            <span id="file-name-display">Click to upload new logo</span>
                            <input type="file" name="company_logo" id="company_logo" accept=".jpg,.jpeg,.png,.gif,.webp">
                        </div>
                        <div class="fhint">Allowed: JPG, PNG, GIF, WEBP. Recommended: Square format with transparent background.</div>
                    </div>
                </div>
                <div>
                    <label class="flabel">Current Logo</label>
                    <div class="logo-preview-box">
                        <?php if ($logo && file_exists(__DIR__ . '/' . $logo)): ?>
                            <img src="<?php echo $logo; ?>" alt="Company Logo" id="logo-preview">
                        <?php else: ?>
                            <i class="fa-solid fa-image" style="font-size:2.5rem; color:var(--muted);" id="logo-placeholder"></i>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Save Button -->
    <div class="panel" style="animation-delay:.2s;">
        <div style="padding:26px 30px; display:flex; justify-content:flex-end;">
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> Save System Settings
            </button>
        </div>
    </div>
</form>

</div><!-- /set-page -->

<!-- JS for file input display & live preview -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('company_logo');
    const fileNameDisplay = document.getElementById('file-name-display');
    const logoPreview = document.getElementById('logo-preview');
    const logoPlaceholder = document.getElementById('logo-placeholder');
    
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                // Update text
                fileNameDisplay.textContent = this.files[0].name;
                fileNameDisplay.style.color = 'var(--navy)';
                fileNameDisplay.style.fontWeight = '700';
                
                // Live preview
                const reader = new FileReader();
                reader.onload = function(e) {
                    if (logoPreview) {
                        logoPreview.src = e.target.result;
                    } else if (logoPlaceholder) {
                        // Replace placeholder with img
                        const img = document.createElement('img');
                        img.id = 'logo-preview';
                        img.src = e.target.result;
                        logoPlaceholder.parentNode.replaceChild(img, logoPlaceholder);
                    }
                }
                reader.readAsDataURL(this.files[0]);
            } else {
                fileNameDisplay.textContent = 'Click to upload new logo';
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