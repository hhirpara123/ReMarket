<?php
// user_orders.php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();
$user_id = getCurrentUserId();

// Fetch Orders
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h3 class="fw-bold mb-4">My Orders</h3>
        
        <?php if (count($orders) > 0): ?>
            <div class="list-group">
                <?php foreach ($orders as $order): ?>
                <div class="list-group-item p-4 mb-3 border-0 shadow-sm rounded-4">
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
                        <div>
                            <span class="badge bg-light text-dark mb-1 d-inline-block">Order #<?php echo $order['id']; ?></span>
                            <div class="text-muted small">Placed on <?php echo date('M d, Y h:i A', strtotime($order['order_date'])); ?></div>
                        </div>
                        <div class="text-end">
                            <span class="fs-5 fw-bold text-primary d-block"><?php echo formatPrice($order['total_price']); ?></span>
                            <?php echo getStatusBadge($order['status']); ?>
                        </div>
                    </div>
                    
                    <?php
                    // Fetch items for this order
                    $stmtItems = $pdo->prepare("SELECT oi.quantity, oi.price, p.name, p.image_url, p.id as p_id FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
                    $stmtItems->execute([$order['id']]);
                    $items = $stmtItems->fetchAll();
                    ?>
                    
                    <div class="row g-3">
                        <?php foreach($items as $item): ?>
                        <div class="col-md-6 col-lg-4 d-flex align-items-center">
                            <?php if ($item['image_url']): ?>
                                <img src="/ReMarket/uploads/<?php echo htmlspecialchars($item['image_url']); ?>" class="rounded-3 object-fit-cover me-3" style="width: 50px; height: 50px;">
                            <?php else: ?>
                                <div class="bg-light rounded-3 d-flex align-items-center justify-content-center text-muted me-3" style="width: 50px; height: 50px;">
                                    <i class="bi bi-image"></i>
                                </div>
                            <?php endif; ?>
                            <div>
                                <a href="/ReMarket/product.php?id=<?php echo $item['p_id']; ?>" class="text-dark text-decoration-none fw-semibold d-block text-truncate" style="max-width: 200px;">
                                    <?php echo htmlspecialchars($item['name'] ?? 'Product Removed'); ?>
                                </a>
                                <div class="text-muted small">Qty: <?php echo $item['quantity']; ?> &times; <?php echo formatPrice($item['price']); ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-5 bg-light rounded-4">
                <i class="bi bi-box fs-1 text-muted d-block mb-3"></i>
                <h5>No orders found</h5>
                <p class="text-muted">You haven't placed any orders yet.</p>
                <a href="/ReMarket/products.php" class="btn btn-primary rounded-pill">Browse Products</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
