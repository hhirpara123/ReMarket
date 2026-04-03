<?php
// admin/orders.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Handle Update Status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $id = (int)$_POST['id'];
    $status = $_POST['status'];
    
    $allowed = ['pending', 'completed', 'shipped', 'cancelled'];
    if (in_array($status, $allowed)) {
        require_once __DIR__ . '/../includes/auth.php';
        if (!isAdmin()) {
            $stmt = $pdo->prepare("SELECT 1 FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ? AND p.seller_id = ?");
            $stmt->execute([$id, getCurrentUserId()]);
            if (!$stmt->fetch()) {
                $_SESSION['flash_error'] = "Unauthorized to update this order.";
                header('Location: /ReMarket/admin/orders.php');
                exit;
            }
        }
        
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
        $_SESSION['flash_success'] = "Order status updated successfully.";
    }
    header('Location: /ReMarket/admin/orders.php');
    exit;
}

// Fetch Orders
require_once __DIR__ . '/../includes/auth.php';
$user_id = getCurrentUserId();
$is_admin = isAdmin();

if ($is_admin) {
    $query = "SELECT o.*, u.name as customer_name, u.email as customer_email FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.order_date DESC";
    $orders = $pdo->query($query)->fetchAll();
} else {
    $query = "SELECT DISTINCT o.*, u.name as customer_name, u.email as customer_email 
              FROM orders o 
              JOIN users u ON o.user_id = u.id 
              JOIN order_items oi ON o.id = oi.order_id 
              JOIN products p ON oi.product_id = p.id 
              WHERE p.seller_id = $user_id 
              ORDER BY o.order_date DESC";
    $orders = $pdo->query($query)->fetchAll();
}

require_once __DIR__ . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold m-0"><i class="bi bi-cart-check text-success me-2"></i>Manage Orders</h3>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle m-0">
                <thead class="table-light text-muted small text-uppercase">
                    <tr>
                        <th class="ps-4">Order ID</th>
                        <th>Customer</th>
                        <th>Total</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Update Status</th>
                    </tr>
                </thead>
                <tbody class="border-top-0">
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td class="ps-4 fw-bold text-muted">#<?php echo $o['id']; ?></td>
                            <td>
                                <div class="fw-semibold"><?php echo htmlspecialchars($o['customer_name']); ?></div>
                                <div class="text-muted small"><?php echo htmlspecialchars($o['customer_email']); ?></div>
                            </td>
                            <td class="fw-bold text-primary"><?php echo formatPrice($o['total_price']); ?></td>
                            <td><?php echo date('M d, Y h:i A', strtotime($o['order_date'])); ?></td>
                            <td><?php echo getStatusBadge($o['status']); ?></td>
                            <td class="text-end pe-4">
                                <form action="" method="POST" class="d-inline-flex gap-2">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="id" value="<?php echo $o['id']; ?>">
                                    <select name="status" class="form-select form-select-sm border-0 bg-light" style="width: 130px;">
                                        <option value="pending" <?php echo $o['status']=='pending'?'selected':''; ?>>Pending</option>
                                        <option value="completed" <?php echo $o['status']=='completed'?'selected':''; ?>>Completed</option>
                                        <option value="shipped" <?php echo $o['status']=='shipped'?'selected':''; ?>>Shipped</option>
                                        <option value="cancelled" <?php echo $o['status']=='cancelled'?'selected':''; ?>>Cancelled</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary rounded-pill">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($orders)): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">No orders found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
