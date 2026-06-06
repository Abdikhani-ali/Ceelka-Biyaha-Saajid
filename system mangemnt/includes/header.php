<?php
// includes/header.php
ob_start();
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/alerts.php';

// Force login check
check_login();

// Fetch System Settings
$settings_stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
$sys_settings = $settings_stmt->fetch();

// Current page name for active state
$current_page = basename($_SERVER['PHP_SELF']);

// User details from session
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['full_name'];
$user_role = $_SESSION['role'];
$user_avatar = !empty($_SESSION['profile_picture']) ? $_SESSION['profile_picture'] : 'assets/images/default-avatar.png';

// Fallback if default avatar file doesn't exist
if (!file_exists(dirname(__DIR__) . '/' . $user_avatar)) {
    $user_avatar = 'https://ui-avatars.com/api/?name=' . urlencode($user_name) . '&background=0f52ba&color=fff&size=100';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($sys_settings['company_name'] ?? 'Ceelka Biyaha Saajid'); ?> - Billing System</title>
    
    <!-- Google Fonts (Inter) -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- FontAwesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/style.css" rel="stylesheet" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous">
    <!-- Fallback to default Bootstrap if specific integrity doesn't load -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Custom Style CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>

<div id="wrapper">
    <!-- Sidebar -->
    <nav id="sidebar">
        <div class="brand">
            <i class="fa-solid fa-droplet"></i>
            <span><?php echo htmlspecialchars($sys_settings['company_name'] ?? 'Biyaha Saajid'); ?></span>
        </div>
        
        <div class="sidebar-nav">
            <span class="nav-group-title">Core</span>
            <a href="index.php" class="nav-link <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-chart-line"></i> Dashboard
            </a>
            
            <span class="nav-group-title">Management</span>
            <a href="customers.php" class="nav-link <?php echo ($current_page == 'customers.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-users"></i> Customers
            </a>
            <a href="invoices.php" class="nav-link <?php echo ($current_page == 'invoices.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-file-invoice-dollar"></i> Invoices
            </a>
            <a href="payments.php" class="nav-link <?php echo ($current_page == 'payments.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-credit-card"></i> Payments
            </a>
            <a href="reports.php" class="nav-link <?php echo ($current_page == 'reports.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-file-contract"></i> Reports
            </a>
            
            <span class="nav-group-title">Administration</span>
            <?php if ($user_role === 'Admin'): ?>
            <a href="users.php" class="nav-link <?php echo ($current_page == 'users.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-user-gear"></i> Users
            </a>
            <?php endif; ?>
            
            <a href="settings.php" class="nav-link <?php echo ($current_page == 'settings.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-sliders"></i> Settings
            </a>
            
            <a href="profile.php" class="nav-link <?php echo ($current_page == 'profile.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-circle-user"></i> Profile
            </a>
        </div>
        
        <div class="sidebar-footer">
            <img src="<?php echo $user_avatar; ?>" alt="Avatar">
            <div class="user-info">
                <div class="user-name"><?php echo htmlspecialchars($user_name); ?></div>
                <div class="user-role"><?php echo htmlspecialchars($user_role); ?></div>
            </div>
            <a href="logout.php" class="text-danger ms-auto" title="Logout">
                <i class="fa-solid fa-right-from-bracket fs-5"></i>
            </a>
        </div>
    </nav>
    
    <!-- Content Wrapper -->
    <div id="content-wrapper">
        <!-- Top Navbar -->
        <header class="top-navbar no-print">
            <button type="button" id="sidebarCollapse" class="toggle-btn">
                <i class="fa-solid fa-bars"></i>
            </button>
            <div class="d-flex align-items-center gap-3">
                <span class="text-muted d-none d-md-inline">Role: <strong><?php echo htmlspecialchars($user_role); ?></strong></span>
                <span class="vertical-divider"></span>
                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle text-dark" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <img src="<?php echo $user_avatar; ?>" alt="Avatar" width="32" height="32" class="rounded-circle me-2" style="object-fit: cover;">
                        <span class="d-none d-sm-inline fw-semibold"><?php echo htmlspecialchars($user_name); ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2" aria-labelledby="userDropdown">
                        <li><a class="dropdown-menu-item dropdown-item" href="profile.php"><i class="fa-solid fa-user me-2 text-muted"></i> My Profile</a></li>
                        <li><a class="dropdown-menu-item dropdown-item" href="settings.php"><i class="fa-solid fa-sliders me-2 text-muted"></i> Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-menu-item dropdown-item text-danger" href="logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</a></li>
                    </ul>
                </div>
            </div>
        </header>
        
        <!-- Main Content Area -->
        <main class="main-content">
            <div class="container-fluid">
                <!-- Alerts are displayed inside the content -->
                <?php display_alerts(); ?>
