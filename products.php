<?php
// products.php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// Filtering parameters
$search = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$condition = trim($_GET['condition'] ?? '');
$sort = trim($_GET['sort'] ?? 'newest');
$min_price = trim($_GET['min_price'] ?? '');
$max_price = trim($_GET['max_price'] ?? '');

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Base query
$query = "SELECT p.*, u.name as seller_name FROM products p JOIN users u ON p.seller_id = u.id WHERE 1=1";
$params = [];

if ($search !== '') {
    $query .= " AND p.name LIKE ?";
    $params[] = "%$search%";
}
if ($category !== '') {
    $query .= " AND p.category = ?";
    $params[] = $category;
}
if ($condition !== '') {
    $query .= " AND p.condition_status = ?";
    $params[] = $condition;
}
if ($min_price !== '' && is_numeric($min_price)) {
    $query .= " AND p.price >= ?";
    $params[] = (float)$min_price;
}
if ($max_price !== '' && is_numeric($max_price)) {
    $query .= " AND p.price <= ?";
    $params[] = (float)$max_price;
}

// Sorting logic
if ($sort === 'price_low') {
    $query .= " ORDER BY p.price ASC";
} elseif ($sort === 'price_high') {
    $query .= " ORDER BY p.price DESC";
} else {
    $query .= " ORDER BY p.created_at DESC"; // default newest
}

// Pagination logic
$countQuery = str_replace('SELECT p.*, u.name as seller_name', 'SELECT COUNT(*) as total', $query);
$stmtCount = $pdo->prepare($countQuery);
$stmtCount->execute($params);
$totalRows = $stmtCount->fetchColumn();
$totalPages = ceil($totalRows / $limit);

$query .= " LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="row mb-5">
    <div class="col-12 text-center py-4 bg-light rounded-4 mb-4">
        <h2 class="fw-bold">All Products</h2>
        <?php if ($search): ?>
            <p class="text-muted mb-0">Search results for "<span class="fw-bold text-dark"><?php echo htmlspecialchars($search); ?></span>"</p>
        <?php endif; ?>
    </div>
    
    <!-- Sidebar Filters -->
    <div class="col-md-3 mb-4">
        <div class="card border-0 shadow-sm rounded-4 p-3 sticky-top" style="top: 80px;">
            <div class="card-body">
                <h5 class="fw-bold mb-3"><i class="bi bi-funnel me-2"></i>Filters</h5>
                
                <form action="/ReMarket/products.php" method="GET">
                    <?php if ($search): ?>
                        <input type="hidden" name="q" value="<?php echo htmlspecialchars($search); ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-muted small text-uppercase">Category</label>
                        <select class="form-select border-0 bg-light" name="category">
                            <option value="">All Categories</option>
                            <option value="Electronics" <?php echo $category==='Electronics'?'selected':''; ?>>Electronics</option>
                            <option value="Clothing" <?php echo $category==='Clothing'?'selected':''; ?>>Clothing</option>
                            <option value="Books" <?php echo $category==='Books'?'selected':''; ?>>Books</option>
                            <option value="Home" <?php echo $category==='Home'?'selected':''; ?>>Home</option>
                            <option value="Toys" <?php echo $category==='Toys'?'selected':''; ?>>Toys</option>
                            <option value="Collectibles" <?php echo $category==='Collectibles'?'selected':''; ?>>Collectibles</option>
                            <option value="Other" <?php echo $category==='Other'?'selected':''; ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-muted small text-uppercase">Price Range</label>
                        <div class="d-flex gap-2">
                            <input type="number" step="0.01" min="0" name="min_price" class="form-control border-0 bg-light" placeholder="Min" value="<?php echo htmlspecialchars($min_price); ?>">
                            <input type="number" step="0.01" min="0" name="max_price" class="form-control border-0 bg-light" placeholder="Max" value="<?php echo htmlspecialchars($max_price); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-muted small text-uppercase">Condition</label>
                        <select class="form-select border-0 bg-light" name="condition">
                            <option value="">All Conditions</option>
                            <option value="new" <?php echo $condition==='new'?'selected':''; ?>>New</option>
                            <option value="used" <?php echo $condition==='used'?'selected':''; ?>>Used</option>
                            <option value="refurbished" <?php echo $condition==='refurbished'?'selected':''; ?>>Refurbished</option>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label fw-semibold text-muted small text-uppercase">Sort By</label>
                        <select class="form-select border-0 bg-light" name="sort">
                            <option value="newest" <?php echo $sort==='newest'?'selected':''; ?>>Newest Arrivals</option>
                            <option value="price_low" <?php echo $sort==='price_low'?'selected':''; ?>>Price: Low to High</option>
                            <option value="price_high" <?php echo $sort==='price_high'?'selected':''; ?>>Price: High to Low</option>
                        </select>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary rounded-pill">Apply Filters</button>
                        <a href="/ReMarket/products.php" class="btn btn-light text-muted rounded-pill">Clear All</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Products Grid -->
    <div class="col-md-9">
        <div class="row justify-content-between align-items-center mb-3">
            <div class="col-auto">
                <p class="text-muted m-0">Showing <?php echo count($products); ?> of <?php echo $totalRows; ?> results</p>
            </div>
        </div>
        
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            <?php if (count($products) > 0): ?>
                <?php foreach ($products as $product): ?>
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
                                <div class="d-flex justify-content-between align-items-center mt-auto pt-3">
                                    <span class="fs-5 fw-bold text-primary"><?php echo formatPrice($product['price']); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 py-5 text-center text-muted">
                    <i class="bi bi-search fs-1 d-block mb-3"></i>
                    <h4>No products found</h4>
                    <p>Try adjusting your search or filters.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <nav class="mt-5" aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <?php
                    // Build query string for pagination links
                    $qsParams = $_GET;
                    unset($qsParams['page']);
                    $qs = http_build_query($qsParams);
                    $qs = $qs ? '&' . $qs : '';
                    ?>
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link rounded-start-pill border-0 shadow-sm mx-1" href="?page=<?php echo $page-1; ?><?php echo $qs; ?>">Previous</a>
                    </li>
                    <?php for($i=1; $i<=$totalPages; $i++): ?>
                    <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                        <a class="page-link border-0 shadow-sm mx-1 rounded-circle flex-center" href="?page=<?php echo $i; ?><?php echo $qs; ?>" style="width: 40px; height: 40px; text-align:center; line-height:24px;"><?php echo $i; ?></a>
                    </li>
                    <?php endfor; ?>
                    <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                        <a class="page-link rounded-end-pill border-0 shadow-sm mx-1" href="?page=<?php echo $page+1; ?><?php echo $qs; ?>">Next</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
