<?php
// admin/products.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Handle Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = (int)$_POST['id'];
    $user_id = getCurrentUserId();
    
    // Check ownership before deleting
    $stmt = $pdo->prepare("SELECT seller_id FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $prod = $stmt->fetch();
    if ($prod && (isAdmin() || $prod['seller_id'] == $user_id)) {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['flash_success'] = "Product deleted successfully.";
    } else {
        $_SESSION['flash_error'] = "Unauthorized to delete this product.";
    }
    header('Location: /ReMarket/admin/products.php');
    exit;
}

$user_id = getCurrentUserId();
$is_admin = isAdmin();

$query = "SELECT p.*, u.name as seller_name FROM products p JOIN users u ON p.seller_id = u.id";
if (!$is_admin) {
    $query .= " WHERE p.seller_id = $user_id";
}
$query .= " ORDER BY p.created_at DESC";
$products = $pdo->query($query)->fetchAll();

require_once __DIR__ . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold m-0"><i class="bi bi-box-seam text-primary me-2"></i>Manage Products</h3>
    <a href="/ReMarket/sell.php" class="btn btn-primary rounded-pill"><i class="bi bi-plus-lg me-1"></i> Add Product</a>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle m-0">
                <thead class="table-light text-muted small text-uppercase">
                    <tr>
                        <th class="ps-4">Product</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Seller</th>
                        <th>Condition</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody class="border-top-0">
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center">
                                    <?php if ($p['image_url']): ?>
                                        <img src="/ReMarket/uploads/<?php echo htmlspecialchars($p['image_url']); ?>" class="rounded-3 object-fit-cover me-3" style="width: 48px; height: 48px;">
                                    <?php else: ?>
                                        <div class="bg-light rounded-3 d-flex align-items-center justify-content-center text-muted me-3" style="width: 48px; height: 48px;">
                                            <i class="bi bi-image"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <a href="/ReMarket/product.php?id=<?php echo $p['id']; ?>" class="text-dark fw-semibold text-decoration-none d-block text-truncate" style="max-width: 250px;" target="_blank">
                                            <?php echo htmlspecialchars($p['name']); ?>
                                        </a>
                                        <small class="text-muted">ID: <?php echo $p['id']; ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge bg-light text-dark"><i class="bi bi-tag-fill me-1"></i><?php echo htmlspecialchars($p['category']); ?></span></td>
                            <td class="fw-bold text-primary"><?php echo formatPrice($p['price']); ?></td>
                            <td>
                                <?php if ($p['stock'] > 0): ?>
                                    <span class="badge bg-success rounded-pill px-2"><?php echo $p['stock']; ?></span>
                                <?php else: ?>
                                    <span class="badge bg-danger rounded-pill px-2">Out</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($p['seller_name']); ?></td>
                            <td><?php echo getConditionBadge($p['condition_status']); ?></td>
                            <td class="text-end pe-4">
                                <form action="" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this product?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle" title="Delete"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($products)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">No products found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
