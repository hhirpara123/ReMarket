<?php
// product.php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    header('Location: /ReMarket/index.php');
    exit;
}

// Fetch product & seller details
$stmt = $pdo->prepare("SELECT p.*, u.name as seller_name, u.email as seller_email, u.created_at as seller_joined FROM products p JOIN users u ON p.seller_id = u.id WHERE p.id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    echo "Product not found.";
    exit;
}

// Fetch multiple images
$stmtImg = $pdo->prepare("SELECT image_url FROM product_images WHERE product_id = ?");
$stmtImg->execute([$id]);
$images = $stmtImg->fetchAll(PDO::FETCH_COLUMN);

// Fallback to main image if explicitly missing from child table
if (empty($images) && $product['image_url']) {
    $images[] = $product['image_url'];
}

// Handle Add Review
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_review') {
    require_once __DIR__ . '/includes/auth.php';
    if (!isLoggedIn()) {
        header('Location: /ReMarket/login.php');
        exit;
    }
    
    $rating = (int)($_POST['rating'] ?? 5);
    $comment = trim($_POST['comment'] ?? '');
    
    if ($rating >= 1 && $rating <= 5) {
        $stmtRevIn = $pdo->prepare("INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
        $stmtRevIn->execute([$id, getCurrentUserId(), $rating, $comment]);
        $_SESSION['flash_success'] = "Thank you for your review!";
    }
    header("Location: /ReMarket/product.php?id=$id");
    exit;
}

// Fetch Reviews
$stmtReviews = $pdo->prepare("SELECT r.*, u.name as reviewer_name FROM reviews r JOIN users u ON r.user_id = u.id WHERE product_id = ? ORDER BY r.created_at DESC");
$stmtReviews->execute([$id]);
$reviews = $stmtReviews->fetchAll();

// Calculate Average Rating
$avgRating = 0;
if (count($reviews) > 0) {
    $sum = 0;
    foreach ($reviews as $rev) {
        $sum += $rev['rating'];
    }
    $avgRating = number_format($sum / count($reviews), 1);
}

require_once __DIR__ . '/includes/header.php';
?>

<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="/ReMarket/index.php" class="text-decoration-none">Home</a></li>
        <li class="breadcrumb-item"><a href="/ReMarket/products.php?category=<?php echo urlencode($product['category']); ?>" class="text-decoration-none"><?php echo htmlspecialchars($product['category']); ?></a></li>
        <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($product['name']); ?></li>
    </ol>
</nav>

<div class="row g-5 mb-5">
    <!-- Product Images -->
    <div class="col-md-6">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-3">
            <?php if (!empty($images)): ?>
                <div id="productCarousel" class="carousel slide" data-bs-ride="carousel">
                  <div class="carousel-indicators">
                    <?php foreach ($images as $index => $imgUrl): ?>
                        <button type="button" data-bs-target="#productCarousel" data-bs-slide-to="<?php echo $index; ?>" class="<?php echo $index === 0 ? 'active' : ''; ?>"></button>
                    <?php endforeach; ?>
                  </div>
                  <div class="carousel-inner">
                    <?php foreach ($images as $index => $imgUrl): ?>
                        <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                            <img src="/ReMarket/uploads/<?php echo htmlspecialchars($imgUrl); ?>" class="d-block w-100 object-fit-cover" alt="<?php echo htmlspecialchars($product['name']); ?>" style="height: 500px;">
                        </div>
                    <?php endforeach; ?>
                  </div>
                  <?php if (count($images) > 1): ?>
                  <button class="carousel-control-prev" type="button" data-bs-target="#productCarousel" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon rounded-circle bg-dark bg-opacity-50 p-3" aria-hidden="true"></span>
                    <span class="visually-hidden">Previous</span>
                  </button>
                  <button class="carousel-control-next" type="button" data-bs-target="#productCarousel" data-bs-slide="next">
                    <span class="carousel-control-next-icon rounded-circle bg-dark bg-opacity-50 p-3" aria-hidden="true"></span>
                    <span class="visually-hidden">Next</span>
                  </button>
                  <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="bg-light d-flex align-items-center justify-content-center text-muted" style="height: 400px;">
                    <i class="bi bi-image" style="font-size: 5rem;"></i>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Product Info -->
    <div class="col-md-6">
        <div class="d-flex align-items-center gap-2 mb-2">
            <?php echo getConditionBadge($product['condition_status']); ?>
            <span class="badge bg-light text-dark"><i class="bi bi-tag-fill me-1"></i><?php echo htmlspecialchars($product['category']); ?></span>
            <span class="text-muted small ms-auto">Listed on <?php echo date('M d, Y', strtotime($product['created_at'])); ?></span>
        </div>
        
        <h1 class="fw-bold mb-2"><?php echo htmlspecialchars($product['name']); ?></h1>
        
        <?php if ($avgRating > 0): ?>
            <div class="mb-3 d-flex align-items-center">
                <div class="text-warning me-2">
                    <?php 
                    for ($i = 1; $i <= 5; $i++) {
                        if ($i <= round($avgRating)) echo '<i class="bi bi-star-fill"></i>';
                        else echo '<i class="bi bi-star"></i>';
                    }
                    ?>
                </div>
                <span class="fw-bold text-dark me-1"><?php echo $avgRating; ?></span>
                <span class="text-muted small">(<?php echo count($reviews); ?> reviews)</span>
            </div>
        <?php endif; ?>
        
        <div class="d-flex align-items-center mb-4">
            <h2 class="fw-bold text-primary m-0"><?php echo formatPrice($product['price']); ?></h2>
            <?php if ($product['stock'] > 0): ?>
                <span class="badge bg-success ms-3 rounded-pill px-3 py-2"><i class="bi bi-check-circle me-1"></i><?php echo $product['stock']; ?> in stock</span>
            <?php else: ?>
                <span class="badge bg-danger ms-3 rounded-pill px-3 py-2"><i class="bi bi-x-circle me-1"></i>Out of stock</span>
            <?php endif; ?>
        </div>
        
        <div class="p-4 bg-light rounded-4 mb-4">
            <h5 class="fw-bold mb-3">Description</h5>
            <p class="text-muted m-0" style="white-space: pre-line; line-height: 1.6;"><?php echo htmlspecialchars($product['description']); ?></p>
        </div>
        
        <!-- Cart Add Form -->
        <?php if ($product['stock'] > 0): ?>
            <form action="/ReMarket/cart.php" method="POST" class="mb-4">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                
                <div class="row g-2 align-items-center mb-3">
                    <div class="col-auto">
                        <label for="quantity" class="col-form-label fw-bold">Quantity:</label>
                    </div>
                    <div class="col-auto">
                        <input type="number" name="quantity" id="quantity" class="form-control text-center bg-light border-0" value="1" min="1" max="<?php echo $product['stock']; ?>" style="width: 80px;">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary btn-lg w-100 rounded-pill fw-bold shadow-sm">
                    <i class="bi bi-cart-plus fs-5 me-2"></i> Add to Cart
                </button>
            </form>
        <?php else: ?>
            <div class="alert alert-secondary text-center mb-4 rounded-3 border-0">
                <i class="bi bi-cone-striped me-2"></i> This item is currently out of stock.
            </div>
        <?php endif; ?>
        
        <!-- Seller Info -->
        <hr class="my-4 text-muted">
        <h6 class="fw-bold mb-3 text-muted text-uppercase">Seller Information</h6>
        <div class="d-flex align-items-center p-3 border rounded-4 bg-white">
            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold fs-4 me-3" style="width: 50px; height: 50px;">
                <?php echo strtoupper(substr($product['seller_name'], 0, 1)); ?>
            </div>
            <div>
                <h6 class="fw-bold m-0"><?php echo htmlspecialchars($product['seller_name']); ?></h6>
                <p class="text-muted small m-0">Member since <?php echo date('M Y', strtotime($product['seller_joined'])); ?></p>
                <p class="text-muted small m-0 mt-1"><i class="bi bi-envelope-fill text-primary me-1"></i><?php echo htmlspecialchars($product['seller_email']); ?></p>
            </div>
            <div class="ms-auto text-center">
                <a href="mailto:<?php echo htmlspecialchars($product['seller_email']); ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">Contact</a>
            </div>
        </div>
        
    </div>
</div>

<!-- Reviews Section -->
<hr class="my-5 text-muted">
<div class="row mb-5">
    <div class="col-md-8 mx-auto">
        <h3 class="fw-bold mb-4">Customer Reviews</h3>
        
        <!-- Review Form -->
        <?php if (isLoggedIn()): ?>
            <div class="card border-0 shadow-sm rounded-4 mb-5">
                <div class="card-body p-4 bg-light">
                    <h5 class="fw-bold mb-3">Write a Review</h5>
                    <form action="" method="POST">
                        <input type="hidden" name="action" value="add_review">
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold">Rating</label>
                            <select name="rating" class="form-select border-0" required style="max-width: 150px;">
                                <option value="5">⭐⭐⭐⭐⭐ (5/5)</option>
                                <option value="4">⭐⭐⭐⭐ (4/5)</option>
                                <option value="3">⭐⭐⭐ (3/5)</option>
                                <option value="2">⭐⭐ (2/5)</option>
                                <option value="1">⭐ (1/5)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold">Comment (Optional)</label>
                            <textarea name="comment" class="form-control border-0" rows="3" placeholder="What did you think about this product?"></textarea>
                        </div>
                        <button type="submit" class="btn btn-dark rounded-pill px-4">Submit Review</button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="alert border-0 bg-light text-center py-4 rounded-4 mb-5">
                <p class="m-0 text-muted">Please <a href="/ReMarket/login.php" class="fw-bold text-dark text-decoration-none">log in</a> to write a review.</p>
            </div>
        <?php endif; ?>
        
        <!-- Display Reviews -->
        <?php if (count($reviews) > 0): ?>
            <?php foreach ($reviews as $rev): ?>
                <div class="d-flex mb-4">
                    <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold fs-5 me-3 flex-shrink-0" style="width: 50px; height: 50px;">
                        <?php echo strtoupper(substr($rev['reviewer_name'], 0, 1)); ?>
                    </div>
                    <div>
                        <div class="d-flex align-items-center mb-1">
                            <h6 class="fw-bold m-0 me-2"><?php echo htmlspecialchars($rev['reviewer_name']); ?></h6>
                            <span class="text-warning small">
                                <?php 
                                for ($i = 1; $i <= 5; $i++) {
                                    if ($i <= $rev['rating']) echo '<i class="bi bi-star-fill"></i>';
                                    else echo '<i class="bi bi-star"></i>';
                                }
                                ?>
                            </span>
                        </div>
                        <span class="text-muted small d-block mb-2"><?php echo date('F d, Y', strtotime($rev['created_at'])); ?></span>
                        <?php if ($rev['comment']): ?>
                            <p class="text-muted m-0"><?php echo nl2br(htmlspecialchars($rev['comment'])); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-chat-left-text fs-1 d-block mb-3"></i>
                <p>No reviews yet. Be the first to review this product!</p>
            </div>
        <?php endif; ?>
        
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
