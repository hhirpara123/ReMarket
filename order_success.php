<?php
// order_success.php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = getCurrentUserId();

// Verify ownership
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: /ReMarket/index.php');
    exit;
}

// Fetch Items
$stmtItems = $pdo->prepare("SELECT oi.*, p.name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
$stmtItems->execute([$order_id]);
$items = $stmtItems->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center mb-5">
    <div class="col-lg-8">
        
        <div class="text-center py-5">
            <i class="bi bi-check-circle-fill text-success" style="font-size: 6rem;"></i>
            <h1 class="fw-bold mt-3 mb-2">Order Confirmed!</h1>
            <p class="text-muted fs-5">Thank you for your purchase. Your order has been placed.</p>
        </div>
        
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white position-relative" style="border-top: 5px solid #198754 !important;">
            <!-- Invoice Header -->
            <div class="d-flex flex-column flex-md-row justify-content-between mb-5 border-bottom pb-4">
                <div>
                    <h3 class="fw-bold text-dark mb-1">INVOICE</h3>
                    <p class="text-muted m-0">Order #<strong class="text-dark"><?php echo $order['id']; ?></strong></p>
                </div>
                <div class="text-md-end mt-3 mt-md-0">
                    <p class="text-muted m-0">Date: <strong class="text-dark"><?php echo date('F d, Y h:i A', strtotime($order['order_date'])); ?></strong></p>
                    <p class="text-muted m-0">Status: <?php echo getStatusBadge($order['status']); ?></p>
                </div>
            </div>
            
            <!-- Addresses -->
            <div class="row g-4 mb-5">
                <div class="col-md-6">
                    <h6 class="fw-bold text-uppercase text-muted mb-3"><i class="bi bi-geo-alt me-2"></i>Shipping Address</h6>
                    <div class="p-3 bg-light rounded-3 h-100">
                        <p class="m-0" style="white-space: pre-line; line-height: 1.6;"><?php echo htmlspecialchars($order['shipping_address'] ?? 'Not specified'); ?></p>
                    </div>
                </div>
                <div class="col-md-6">
                    <h6 class="fw-bold text-uppercase text-muted mb-3"><i class="bi bi-credit-card me-2"></i>Payment Details</h6>
                    <div class="p-3 bg-light rounded-3 h-100">
                        <p class="mb-1"><strong>Method:</strong> <?php echo $order['payment_method'] === 'cod' ? 'Cash on Delivery' : 'Credit/Debit Card'; ?></p>
                        <p class="m-0"><strong>Billing Address:</strong><br><?php echo nl2br(htmlspecialchars($order['billing_address'] ?? 'Same as shipping')); ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Items Table -->
            <h6 class="fw-bold text-uppercase text-muted mb-3"><i class="bi bi-box-seam me-2"></i>Order Items</h6>
            <div class="table-responsive mb-4">
                <table class="table table-borderless align-middle">
                    <thead class="border-bottom text-muted small text-uppercase">
                        <tr>
                            <th class="ps-0 py-3">Product Name</th>
                            <th class="py-3 text-center">Qty</th>
                            <th class="py-3 text-end">Price</th>
                            <th class="pe-0 py-3 text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($items as $item): ?>
                        <tr class="border-bottom">
                            <td class="ps-0 py-3 fw-semibold"><?php echo htmlspecialchars($item['name']); ?></td>
                            <td class="py-3 text-center"><?php echo $item['quantity']; ?></td>
                            <td class="py-3 text-end text-muted"><?php echo formatPrice($item['price']); ?></td>
                            <td class="pe-0 py-3 text-end fw-bold text-dark"><?php echo formatPrice($item['price'] * $item['quantity']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Totals -->
            <div class="row justify-content-end">
                <div class="col-md-6 col-lg-5">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span class="fw-semibold text-dark"><?php echo formatPrice($order['total_price']); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-3 border-bottom pb-3">
                        <span class="text-muted">Shipping</span>
                        <span class="fw-semibold text-success">Free</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fs-4 fw-bold text-dark">Total</span>
                        <span class="fs-3 fw-bold text-primary"><?php echo formatPrice($order['total_price']); ?></span>
                    </div>
                </div>
            </div>
            
        </div>
        
        <div class="text-center mt-5">
            <a href="/ReMarket/index.php" class="btn btn-primary btn-lg rounded-pill px-5 shadow-sm">Continue Shopping</a>
            <a href="/ReMarket/user_orders.php" class="btn btn-outline-secondary btn-lg rounded-pill px-5 ms-3">View All Orders</a>
        </div>
        
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
