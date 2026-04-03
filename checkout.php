<?php
// checkout.php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();
$user_id = getCurrentUserId();

// Fetch Cart for display and processing
$stmt = $pdo->prepare("SELECT c.product_id, c.quantity, p.name, p.price, p.image_url FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();

if (empty($cart_items)) {
    $_SESSION['flash_error'] = "Your cart is empty.";
    header('Location: /ReMarket/index.php');
    exit;
}

$calculated_total = 0;
foreach ($cart_items as $item) {
    $calculated_total += $item['price'] * $item['quantity'];
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shipping_address = trim($_POST['shipping_address'] ?? '');
    $billing_address = trim($_POST['billing_address'] ?? '');
    if (isset($_POST['same_as_shipping'])) {
        $billing_address = $shipping_address;
    }
    $payment_method = $_POST['payment_method'] ?? 'cod';
    
    if (empty($shipping_address) || empty($billing_address) || empty($payment_method)) {
        $error = "Please fill in all required shipping and payment information.";
    } else {
        $pdo->beginTransaction();
        try {
            // 1. Create Order
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_price, status, shipping_address, billing_address, payment_method) VALUES (?, ?, 'pending', ?, ?, ?)");
            $stmt->execute([$user_id, $calculated_total, $shipping_address, $billing_address, $payment_method]);
            $order_id = $pdo->lastInsertId();
            
            // 2. Insert Order Items & decrease product stock
            $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, (SELECT price FROM products WHERE id = ?))");
            $stmtStock = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
            
            foreach ($cart_items as $item) {
                $pid = $item['product_id'];
                $qty = $item['quantity'];
                
                $stmtItem->execute([$order_id, $pid, $qty, $pid]);
                
                $stmtStock->execute([$qty, $pid, $qty]);
                if ($stmtStock->rowCount() === 0) {
                    throw new Exception("Item '{$item['name']}' stock is insufficient.");
                }
            }
            
            // 3. Clear Cart
            $stmtDel = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmtDel->execute([$user_id]);
            
            $pdo->commit();
            
            $_SESSION['flash_success'] = "Order placed successfully!";
            header("Location: /ReMarket/order_success.php?id={$order_id}");
            exit;
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Checkout failed: " . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row mb-5">
    <div class="col-12 text-center py-4 bg-light rounded-4 mb-5">
        <h2 class="fw-bold m-0"><i class="bi bi-shield-lock me-2 text-success"></i>Secure Checkout</h2>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger rounded-4 py-3"><i class="bi bi-exclamation-circle-fill me-2"></i><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<form action="/ReMarket/checkout.php" method="POST">
    <div class="row g-5">
        <!-- Billing & Shipping Details -->
        <div class="col-lg-7">
            <h4 class="fw-bold mb-4">1. Shipping Information</h4>
            <div class="card border-0 shadow-sm rounded-4 mb-5">
                <div class="card-body p-4 p-md-5">
                    <div class="mb-4">
                        <label class="form-label fw-bold">Full Delivery Address <span class="text-danger">*</span></label>
                        <textarea class="form-control form-control-lg bg-light" name="shipping_address" rows="3" required placeholder="123 University Ave, Apt 4B, City, State, ZIP..."><?php echo htmlspecialchars($_POST['shipping_address'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="same_as_shipping" name="same_as_shipping" checked>
                        <label class="form-check-label text-muted" for="same_as_shipping">
                            Billing address is the same as shipping address
                        </label>
                    </div>
                    <div id="billing_address_group" class="d-none">
                        <label class="form-label fw-bold">Billing Address <span class="text-danger">*</span></label>
                        <textarea class="form-control form-control-lg bg-light" name="billing_address" rows="3" placeholder="Billing Address..."><?php echo htmlspecialchars($_POST['billing_address'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>
            
            <h4 class="fw-bold mb-4">2. Payment Method</h4>
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4 p-md-5">
                    
                    <div class="form-check p-3 border rounded-3 mb-3 bg-light">
                        <div class="d-flex align-items-center">
                            <input class="form-check-input ms-2 me-3 fs-5" type="radio" name="payment_method" id="pay_card" value="card_mock" checked>
                            <label class="form-check-label flex-grow-1" for="pay_card">
                                <span class="fw-bold d-block">Credit / Debit Card (Mock)</span>
                                <span class="text-muted small">Standard university project test payment</span>
                            </label>
                            <i class="bi bi-credit-card fs-2 text-primary"></i>
                        </div>
                        <div class="mt-3 ps-5 pe-3 w-100" id="card_details_mock">
                            <input type="text" class="form-control mb-2" placeholder="Card Number (Any)" required>
                            <div class="row g-2">
                                <div class="col-6"><input type="text" class="form-control" placeholder="MM/YY" required></div>
                                <div class="col-6"><input type="text" class="form-control" placeholder="CVC" required></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-check p-3 border rounded-3 bg-light">
                        <div class="d-flex align-items-center">
                            <input class="form-check-input ms-2 me-3 fs-5" type="radio" name="payment_method" id="pay_cod" value="cod">
                            <label class="form-check-label flex-grow-1" for="pay_cod">
                                <span class="fw-bold d-block">Cash on Delivery (COD)</span>
                                <span class="text-muted small">Pay when the item arrives</span>
                            </label>
                            <i class="bi bi-cash-stack fs-2 text-success"></i>
                        </div>
                    </div>
                    
                </div>
            </div>
        </div>
        
        <!-- Order Summary -->
        <div class="col-lg-5">
            <h4 class="fw-bold mb-4">3. Order Summary</h4>
            <div class="card border-0 shadow-sm rounded-4 bg-light p-4 sticky-top" style="top: 80px;">
                <h5 class="fw-bold mb-4">Cart Items (<?php echo count($cart_items); ?>)</h5>
                
                <div class="d-flex flex-column gap-3 mb-4 max-h-300 overflow-auto pe-2">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="d-flex align-items-center bg-white p-2 rounded-3 border">
                            <?php if ($item['image_url']): ?>
                                <img src="/ReMarket/uploads/<?php echo htmlspecialchars($item['image_url']); ?>" class="rounded-2 object-fit-cover me-3" style="width: 50px; height: 50px;">
                            <?php else: ?>
                                <div class="bg-light rounded-2 d-flex align-items-center justify-content-center text-muted me-3" style="width: 50px; height: 50px;">
                                    <i class="bi bi-image"></i>
                                </div>
                            <?php endif; ?>
                            <div class="flex-grow-1 min-w-0">
                                <h6 class="m-0 text-truncate fw-semibold" style="font-size: 0.9rem;"><?php echo htmlspecialchars($item['name']); ?></h6>
                                <span class="text-muted small">Qty: <?php echo $item['quantity']; ?></span>
                            </div>
                            <div class="fw-bold text-primary ms-3">
                                <?php echo formatPrice($item['price'] * $item['quantity']); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <hr class="border-secondary opacity-25">
                
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Subtotal</span>
                    <span class="fw-semibold"><?php echo formatPrice($calculated_total); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-3">
                    <span class="text-muted">Shipping</span>
                    <span class="text-success fw-semibold">Free</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <span class="fs-5 fw-bold text-dark">Total</span>
                    <span class="fs-4 fw-bold text-primary"><?php echo formatPrice($calculated_total); ?></span>
                </div>
                
                <div class="alert alert-info py-2 small border-0 mb-4 rounded-3 d-flex align-items-center">
                    <i class="bi bi-info-circle-fill fs-5 me-2 text-info"></i>
                    <div>By clicking place order, seller stock inventory will be automatically reduced.</div>
                </div>
                
                <button type="submit" class="btn btn-dark btn-lg w-100 rounded-pill fw-bold fs-5 shadow-sm">
                    Place Order Now
                </button>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const sameShippingCheckbox = document.getElementById("same_as_shipping");
    const billingGroup = document.getElementById("billing_address_group");
    const billingInput = document.querySelector("textarea[name='billing_address']");
    
    sameShippingCheckbox.addEventListener("change", function() {
        if (this.checked) {
            billingGroup.classList.add("d-none");
            billingInput.removeAttribute("required");
        } else {
            billingGroup.classList.remove("d-none");
            billingInput.setAttribute("required", "required");
        }
    });

    const radioCard = document.getElementById("pay_card");
    const radioCod = document.getElementById("pay_cod");
    const cardDetails = document.getElementById("card_details_mock");
    const cardInputs = cardDetails.querySelectorAll("input");

    function updatePaymentUI() {
        if (radioCard.checked) {
            cardDetails.style.display = "block";
            cardInputs.forEach(input => input.setAttribute("required", "required"));
        } else {
            cardDetails.style.display = "none";
            cardInputs.forEach(input => input.removeAttribute("required"));
        }
    }

    radioCard.addEventListener("change", updatePaymentUI);
    radioCod.addEventListener("change", updatePaymentUI);
    updatePaymentUI();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
