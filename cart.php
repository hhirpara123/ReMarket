<?php
// cart.php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();
$user_id = getCurrentUserId();

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $product_id = (int)$_POST['product_id'];
        $quantity = (int)($_POST['quantity'] ?? 1);
        if ($quantity <= 0) $quantity = 1;
        
        // check stock
        $stmt = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $stock = $stmt->fetchColumn();
        
        if ($stock >= $quantity) {
            // Check if already in cart
            $stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$user_id, $product_id]);
            $cart_item = $stmt->fetch();
            
            if ($cart_item) {
                $new_qty = $cart_item['quantity'] + $quantity;
                if ($new_qty <= $stock) {
                    $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?")->execute([$new_qty, $cart_item['id']]);
                } else {
                    $_SESSION['flash_error'] = "Cannot add more than available stock.";
                }
            } else {
                $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)")->execute([$user_id, $product_id, $quantity]);
            }
            $_SESSION['flash_success'] = "Added to cart!";
        } else {
            $_SESSION['flash_error'] = "Not enough stock available.";
        }
        header('Location: /ReMarket/cart.php');
        exit;
    }
    
    if ($action === 'remove') {
        $cart_id = (int)$_POST['cart_id'];
        $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?")->execute([$cart_id, $user_id]);
        $_SESSION['flash_success'] = "Item removed.";
        header('Location: /ReMarket/cart.php');
        exit;
    }
    
    if ($action === 'update') {
        $cart_id = (int)$_POST['cart_id'];
        $quantity = (int)$_POST['quantity'];
        
        // validation
        if ($quantity > 0) {
            $pdo->prepare("UPDATE cart c JOIN products p ON c.product_id = p.id SET c.quantity = ? WHERE c.id = ? AND c.user_id = ? AND p.stock >= ?")->execute([$quantity, $cart_id, $user_id, $quantity]);
        }
        header('Location: /ReMarket/cart.php');
        exit;
    }
}

// Fetch Cart items
$stmt = $pdo->prepare("SELECT c.id as cart_id, c.quantity, p.id as product_id, p.name, p.price, p.image_url, p.stock FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();

$total = 0;

require_once __DIR__ . '/includes/header.php';
?>

<div class="row">
    <div class="col-lg-8 mb-4">
        <h3 class="fw-bold mb-4">Your Shopping Cart</h3>
        
        <?php if (count($cart_items) > 0): ?>
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        <?php foreach ($cart_items as $item): 
                            $item_total = $item['price'] * $item['quantity'];
                            $total += $item_total;
                        ?>
                            <li class="list-group-item p-4">
                                <div class="row align-items-center">
                                    <div class="col-md-2 col-3">
                                        <?php if ($item['image_url']): ?>
                                            <img src="/ReMarket/uploads/<?php echo htmlspecialchars($item['image_url']); ?>" class="img-fluid rounded-3 object-fit-cover" alt="<?php echo htmlspecialchars($item['name']); ?>" style="height:80px; width:100%;">
                                        <?php else: ?>
                                            <div class="bg-light d-flex align-items-center justify-content-center text-muted rounded-3" style="height:80px; width:100%;">
                                                <i class="bi bi-image fs-4"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-4 col-9 mb-3 mb-md-0">
                                        <a href="/ReMarket/product.php?id=<?php echo $item['product_id']; ?>" class="text-dark text-decoration-none fw-bold d-block mb-1 text-truncate">
                                            <?php echo htmlspecialchars($item['name']); ?>
                                        </a>
                                        <span class="text-muted small"><?php echo formatPrice($item['price']); ?> each</span>
                                    </div>
                                    <div class="col-md-3 col-6 text-md-center">
                                        <form action="/ReMarket/cart.php" method="POST" class="d-flex align-items-center gap-2">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                            <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $item['stock']; ?>" class="form-control form-control-sm text-center" style="width: 70px;">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary" title="Update"><i class="bi bi-arrow-clockwise"></i></button>
                                        </form>
                                    </div>
                                    <div class="col-md-2 col-4 text-end fw-bold text-primary">
                                        <?php echo formatPrice($item_total); ?>
                                    </div>
                                    <div class="col-md-1 col-2 text-end">
                                        <form action="/ReMarket/cart.php" method="POST">
                                            <input type="hidden" name="action" value="remove">
                                            <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-light text-danger rounded-circle"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php else: ?>
            <div class="text-center py-5 bg-light rounded-4 border-0">
                <i class="bi bi-cart-x text-muted mb-3 d-block" style="font-size: 4rem;"></i>
                <h4 class="fw-bold">Your cart is empty</h4>
                <p class="text-muted">Looks like you haven't added anything to your cart yet.</p>
                <a href="/ReMarket/products.php" class="btn btn-primary rounded-pill mt-3 px-4">Start Shopping</a>
            </div>
        <?php endif; ?>
    </div>
    
    <?php if (count($cart_items) > 0): ?>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 sticky-top" style="top: 80px;">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-4">Order Summary</h5>
                <div class="d-flex justify-content-between mb-3">
                    <span class="text-muted">Subtotal</span>
                    <span class="fw-bold"><?php echo formatPrice($total); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-3">
                    <span class="text-muted">Shipping</span>
                    <span class="fw-bold text-success">Free</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between mb-4 fs-4 border-top pt-3">
                    <span class="fw-bold">Total</span>
                    <span class="fw-bold text-primary"><?php echo formatPrice($total); ?></span>
                </div>
                
                <a href="/ReMarket/checkout.php" class="btn btn-primary btn-lg w-100 rounded-pill fw-bold shadow-sm">Proceed to Checkout</a>
                
                <div class="text-center mt-3">
                    <small class="text-muted"><i class="bi bi-shield-check me-1"></i> Secure Checkout</small>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
