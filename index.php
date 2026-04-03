<?php
// index.php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// Fetch a few latest products for the homepage
$stmt = $pdo->query("SELECT p.*, u.name as seller_name FROM products p JOIN users u ON p.seller_id = u.id ORDER BY p.created_at DESC LIMIT 8");
$latest_products = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<div class="p-5 mb-5 bg-primary text-white rounded-5 shadow-sm text-center position-relative overflow-hidden" style="background: linear-gradient(135deg, #0d6efd, #0dcaf0);">
    <div class="position-relative z-index-1">
        <h1 class="display-3 fw-bold mb-3">Find What You Love</h1>
        <p class="lead mb-4 fw-light">Discover unique second-hand items at unbeatable prices. From electronics to vintage clothing.</p>
        <div class="d-flex justify-content-center gap-3">
            <a class="btn btn-light btn-lg px-5 rounded-pill shadow-sm fw-bold text-primary" href="/ReMarket/products.php">Shop Now</a>
            <?php if (!isLoggedIn()): ?>
                <a class="btn btn-outline-light btn-lg px-5 rounded-pill fw-bold" href="/ReMarket/register.php">Join Us</a>
            <?php else: ?>
                <a class="btn btn-outline-light btn-lg px-5 rounded-pill fw-bold" href="/ReMarket/sell.php">Sell an Item</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-end mb-4">
    <h2 class="fw-bold m-0"><i class="bi bi-stars text-warning me-2"></i>New Arrivals</h2>
    <a href="/ReMarket/products.php" class="text-decoration-none fw-semibold">View All <i class="bi bi-arrow-right"></i></a>
</div>

<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
    <?php if (count($latest_products) > 0): ?>
        <?php foreach ($latest_products as $product): ?>
            <div class="col">
                <div class="card h-100 border-0 shadow-sm rounded-4 product-card overflow-hidden">
                    <div class="position-absolute top-0 end-0 p-2 z-1 d-flex flex-column gap-1 align-items-end">
                        <?php echo getConditionBadge($product['condition_status']); ?>
                        <?php if ($product['stock'] < 1): ?>
                            <span class="badge bg-danger shadow-sm">Out of Stock</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($product['image_url']): ?>
                        <div class="ratio ratio-4x3 bg-light">
                            <img src="/ReMarket/uploads/<?php echo htmlspecialchars($product['image_url']); ?>" class="card-img-top object-fit-cover" alt="<?php echo htmlspecialchars($product['name']); ?>">
                        </div>
                    <?php else: ?>
                        <div class="ratio ratio-4x3 bg-light d-flex align-items-center justify-content-center text-muted">
                            <i class="bi bi-image fs-1"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="card-body d-flex flex-column">
                        <div class="mb-2 text-muted small">
                            <i class="bi bi-tag-fill me-1"></i><?php echo htmlspecialchars($product['category']); ?>
                        </div>
                        <h5 class="card-title fw-bold text-truncate" title="<?php echo htmlspecialchars($product['name']); ?>">
                            <a href="/ReMarket/product.php?id=<?php echo $product['id']; ?>" class="text-dark text-decoration-none stretched-link">
                                <?php echo htmlspecialchars($product['name']); ?>
                            </a>
                        </h5>
                        <p class="card-text text-muted small flex-grow-1 text-truncate">
                            Sold by <?php echo htmlspecialchars($product['seller_name']); ?>
                        </p>
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <span class="fs-5 fw-bold text-primary"><?php echo formatPrice($product['price']); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12 text-center py-5 text-muted">
            <i class="bi bi-box-seam fs-1 d-block mb-3"></i>
            <p class="fs-5">No products listed yet.</p>
            <a href="/ReMarket/sell.php" class="btn btn-primary mt-2">Be the first to sell!</a>
        </div>
    <?php endif; ?>
</div>

<!-- Categories Section -->
<h3 class="fw-bold mt-5 pt-4 mb-4 text-center">Shop by Category</h3>
<div class="row row-cols-2 row-cols-md-4 g-4 mb-5 pb-4 text-center">
    <?php 
    $cats = [
        ['name' => 'Electronics', 'icon' => 'bi-laptop', 'color' => 'bg-info'],
        ['name' => 'Clothing', 'icon' => 'bi-bag', 'color' => 'bg-warning'],
        ['name' => 'Books', 'icon' => 'bi-book', 'color' => 'bg-success'],
        ['name' => 'Collectibles', 'icon' => 'bi-gem', 'color' => 'bg-danger']
    ];
    foreach($cats as $cat):
    ?>
    <div class="col">
        <a href="/ReMarket/products.php?category=<?php echo urlencode($cat['name']); ?>" class="text-decoration-none">
            <div class="card border-0 shadow-sm rounded-4 py-4 product-card">
                <div class="card-body">
                    <div class="d-inline-flex align-items-center justify-content-center text-white rounded-circle rounded-circle <?php echo $cat['color']; ?> mb-3 shadow" style="width: 60px; height: 60px;">
                        <i class="bi <?php echo $cat['icon']; ?> fs-3"></i>
                    </div>
                    <h5 class="fw-bold text-dark m-0"><?php echo htmlspecialchars($cat['name']); ?></h5>
                </div>
            </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
