<?php
// admin/dashboard.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$user_id = getCurrentUserId();
$is_admin = isAdmin();

// Fetch quick stats
$total_users = 0;
if ($is_admin) {
    $total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
} else {
    // Sellers only care about their own buyers roughly, but let's just show their product count
    $total_users = $pdo->query("SELECT COUNT(DISTINCT user_id) FROM orders o JOIN order_items oi ON o.id = oi.order_id JOIN products p ON oi.product_id = p.id WHERE p.seller_id = $user_id")->fetchColumn();
}

if ($is_admin) {
    $total_products = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
    $total_orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    $total_revenue = $pdo->query("SELECT SUM(total_price) FROM orders WHERE status != 'cancelled'")->fetchColumn();
    $recent_orders = $pdo->query("SELECT o.*, u.name as customer FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.order_date DESC LIMIT 5")->fetchAll();
} else {
    $total_products = $pdo->query("SELECT COUNT(*) FROM products WHERE seller_id = $user_id")->fetchColumn();
    $total_orders = $pdo->query("SELECT COUNT(DISTINCT o.id) FROM orders o JOIN order_items oi ON o.id = oi.order_id JOIN products p ON oi.product_id = p.id WHERE p.seller_id = $user_id")->fetchColumn();
    $total_revenue = $pdo->query("SELECT SUM(oi.price * oi.quantity) FROM order_items oi JOIN orders o ON oi.order_id = o.id JOIN products p ON oi.product_id = p.id WHERE p.seller_id = $user_id AND o.status != 'cancelled'")->fetchColumn();
    $recent_orders = $pdo->query("SELECT DISTINCT o.*, u.name as customer FROM orders o JOIN users u ON o.user_id = u.id JOIN order_items oi ON o.id = oi.order_id JOIN products p ON oi.product_id = p.id WHERE p.seller_id = $user_id ORDER BY o.order_date DESC LIMIT 5")->fetchAll();
}

require_once __DIR__ . '/header.php';
?>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 bg-primary text-white">
            <div class="card-body d-flex align-items-center justify-content-between p-4">
                <div>
                    <h6 class="text-white-50 fw-bold text-uppercase mb-2">Total Revenue</h6>
                    <h2 class="fw-bold m-0"><?php echo formatPrice($total_revenue ?? 0); ?></h2>
                </div>
                <i class="bi bi-currency-dollar" style="font-size: 3rem; opacity: 0.5;"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 bg-success text-white">
            <div class="card-body d-flex align-items-center justify-content-between p-4">
                <div>
                    <h6 class="text-white-50 fw-bold text-uppercase mb-2">Total Orders</h6>
                    <h2 class="fw-bold m-0"><?php echo number_format($total_orders); ?></h2>
                </div>
                <i class="bi bi-cart-check" style="font-size: 3rem; opacity: 0.5;"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 bg-warning text-dark">
            <div class="card-body d-flex align-items-center justify-content-between p-4">
                <div>
                    <h6 class="text-dark-50 fw-bold text-uppercase mb-2" style="opacity: 0.7;">Products</h6>
                    <h2 class="fw-bold m-0"><?php echo number_format($total_products); ?></h2>
                </div>
                <i class="bi bi-box-seam" style="font-size: 3rem; opacity: 0.5;"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 bg-info text-dark">
            <div class="card-body d-flex align-items-center justify-content-between p-4">
                <div>
                    <h6 class="text-dark-50 fw-bold text-uppercase mb-2" style="opacity: 0.7;">Total Users</h6>
                    <h2 class="fw-bold m-0"><?php echo number_format($total_users); ?></h2>
                </div>
                <i class="bi bi-people" style="font-size: 3rem; opacity: 0.5;"></i>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4">
        <h5 class="fw-bold text-dark">Recent Orders</h5>
    </div>
    <div class="card-body px-4 py-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light text-muted small text-uppercase">
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_orders as $order): ?>
                        <tr>
                            <td><span class="fw-bold text-muted">#<?php echo $order['id']; ?></span></td>
                            <td><?php echo htmlspecialchars($order['customer']); ?></td>
                            <td class="fw-bold text-primary"><?php echo formatPrice($order['total_price']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                            <td><?php echo getStatusBadge($order['status']); ?></td>
                            <td class="text-end">
                                <a href="orders.php" class="btn btn-sm btn-outline-primary rounded-pill">Manage</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
