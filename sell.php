<?php
// sell.php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = $_POST['price'] ?? 0;
    $category = $_POST['category'] ?? '';
    $condition = $_POST['condition'] ?? 'used';
    $stock = (int)($_POST['stock'] ?? 1);
    
    if (empty($name) || empty($price) || empty($category)) {
        $error = "Name, price, and category are required.";
    } elseif ($price <= 0) {
        $error = "Price must be greater than zero.";
    } elseif ($stock < 1) {
        $error = "Stock must be at least 1.";
    } else {
        $uploaded_images = [];
        if (isset($_FILES['product_images'])) {
            $file_count = count($_FILES['product_images']['name']);
            for ($i = 0; $i < $file_count; $i++) {
                if ($_FILES['product_images']['error'][$i] === UPLOAD_ERR_OK) {
                    // Create single file array structure to trick the helper function
                    $single_file = [
                        'name' => $_FILES['product_images']['name'][$i],
                        'type' => $_FILES['product_images']['type'][$i],
                        'tmp_name' => $_FILES['product_images']['tmp_name'][$i],
                        'error' => $_FILES['product_images']['error'][$i],
                        'size' => $_FILES['product_images']['size'][$i]
                    ];
                    
                    $uploaded = handleImageUpload($single_file, __DIR__ . '/uploads/');
                    if ($uploaded) {
                        $uploaded_images[] = $uploaded;
                    } else {
                        $error = "One or more image uploads failed. Allowed types: jpg, jpeg, png, gif, webp.";
                        break;
                    }
                }
            }
        }
        
        if (!$error) {
            $main_image = !empty($uploaded_images) ? $uploaded_images[0] : null;
            $stmt = $pdo->prepare("INSERT INTO products (name, description, price, image_url, category, condition_status, stock, seller_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$name, $description, $price, $main_image, $category, $condition, $stock, getCurrentUserId()])) {
                $new_product_id = $pdo->lastInsertId();
                
                // Insert all images into product_images table
                if (!empty($uploaded_images)) {
                    $imgStmt = $pdo->prepare("INSERT INTO product_images (product_id, image_url) VALUES (?, ?)");
                    foreach ($uploaded_images as $img) {
                        $imgStmt->execute([$new_product_id, $img]);
                    }
                }
                
                $_SESSION['flash_success'] = "Product listed successfully!";
                header('Location: /ReMarket/product.php?id=' . $new_product_id);
                exit;
            } else {
                $error = "Failed to list product.";
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-body p-4 p-md-5">
                <h3 class="fw-bold mb-4">Sell an Item</h3>
                <p class="text-muted mb-4">Turn your unwanted items into cash. Fill out the details below.</p>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="mb-4">
                        <label for="name" class="form-label fw-bold">Product Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-lg bg-light" id="name" name="name" required placeholder="e.g. Sony PlayStation 5">
                    </div>
                    
                    <div class="mb-4">
                        <label for="description" class="form-label fw-bold">Description</label>
                        <textarea class="form-control bg-light" id="description" name="description" rows="5" placeholder="Provides details like history, any damages, etc."></textarea>
                    </div>
                    
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="price" class="form-label fw-bold">Price ($) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control form-control-lg bg-light" id="price" name="price" required min="0.01">
                        </div>
                        <div class="col-md-6">
                            <label for="stock" class="form-label fw-bold">Quantity Available <span class="text-danger">*</span></label>
                            <input type="number" class="form-control form-control-lg bg-light" id="stock" name="stock" required min="1" value="1">
                        </div>
                    </div>
                    
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="category" class="form-label fw-bold">Category <span class="text-danger">*</span></label>
                            <select class="form-select form-select-lg bg-light" id="category" name="category" required>
                                <option value="">Select Category</option>
                                <option value="Electronics">Electronics</option>
                                <option value="Clothing">Clothing</option>
                                <option value="Books">Books</option>
                                <option value="Home">Home</option>
                                <option value="Toys">Toys</option>
                                <option value="Collectibles">Collectibles</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="condition" class="form-label fw-bold">Condition <span class="text-danger">*</span></label>
                            <select class="form-select form-select-lg bg-light" id="condition" name="condition" required>
                                <option value="new">New</option>
                                <option value="refurbished">Refurbished</option>
                                <option value="used" selected>Used</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-5">
                        <label for="product_images" class="form-label fw-bold">Product Images</label>
                        <input class="form-control form-control-lg bg-light" type="file" id="product_images" name="product_images[]" accept="image/jpeg, image/png, image/gif, image/webp" multiple>
                        <div class="form-text">Max size 2MB per file. Only JPG, PNG, GIF, WEBP allowed. You can select multiple images.</div>
                    </div>
                    
                    <div class="d-grid pt-2">
                        <button type="submit" class="btn btn-primary btn-lg rounded-pill fw-bold">List Product</button>
                    </div>
                </form>
                
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const form = document.querySelector("form");
    form.addEventListener("submit", function (e) {
        if (!form.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        form.classList.add("was-validated");
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
