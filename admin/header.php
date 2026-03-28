<?php
// admin/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/auth.php';

requireSeller();

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - ReMarket</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f4f6f9; }
        .sidebar { min-height: 100vh; background-color: #212529; }
        .sidebar a { color: #adb5bd; text-decoration: none; padding: 12px 20px; display: block; border-radius: 5px; margin-bottom: 5px; transition: 0.2s; }
        .sidebar a:hover, .sidebar a.active { background-color: #343a40; color: #fff; }
    </style>
</head>
<body>
<div class="d-flex">
    <!-- Sidebar -->
    <div class="sidebar py-4 px-3" style="width: 250px;">
        <h4 class="text-white text-center fw-bold mb-4">
            <i class="bi bi-shield-lock-fill text-primary"></i> Admin Panel
        </h4>
        <div class="mt-4">
            <a href="/ecom/admin/dashboard.php" class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
            <a href="/ecom/admin/products.php" class="<?php echo $current_page == 'products.php' ? 'active' : ''; ?>"><i class="bi bi-box-seam me-2"></i> Products</a>
            <a href="/ecom/admin/orders.php" class="<?php echo $current_page == 'orders.php' ? 'active' : ''; ?>"><i class="bi bi-cart-check me-2"></i> Orders</a>
            <?php if (isAdmin()): ?>
            <a href="/ecom/admin/users.php" class="<?php echo $current_page == 'users.php' ? 'active' : ''; ?>"><i class="bi bi-people me-2"></i> Users</a>
            <?php endif; ?>
            <hr class="border-secondary">
            <a href="/ecom/index.php"><i class="bi bi-house-door me-2"></i> Back to Store</a>
            <a href="/ecom/logout.php" class="text-danger"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="flex-grow-1">
        <nav class="navbar navbar-light bg-white shadow-sm px-4 py-3 mb-4">
            <span class="navbar-brand mb-0 h1 fw-bold">Admin Dashboard</span>
            <div class="d-flex align-items-center">
                <span class="me-3 fw-semibold">Hello, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                <i class="bi bi-person-circle fs-3 text-secondary"></i>
            </div>
        </nav>
        
        <main class="container-fluid px-4 pb-5">
            <?php
            if (isset($_SESSION['flash_success'])) {
                echo '<div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">' . 
                     htmlspecialchars($_SESSION['flash_success']) . 
                     '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
                unset($_SESSION['flash_success']);
            }
            if (isset($_SESSION['flash_error'])) {
                echo '<div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">' . 
                     htmlspecialchars($_SESSION['flash_error']) . 
                     '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
                unset($_SESSION['flash_error']);
            }
            ?>
