<?php
// admin/users.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

// Handle Role Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'toggle_admin') {
        $id = (int)$_POST['id'];
        // Dont allow admin to demote themselves
        if ($id !== $_SESSION['user_id']) {
            $stmt = $pdo->prepare("UPDATE users SET role = IF(role='admin', 'user', 'admin') WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['flash_success'] = "User role updated successfully.";
        } else {
            $_SESSION['flash_error'] = "You cannot change your own role.";
        }
    }
    
    if ($_POST['action'] === 'delete') {
        $id = (int)$_POST['id'];
        if ($id !== $_SESSION['user_id']) {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['flash_success'] = "User deleted successfully.";
        } else {
            $_SESSION['flash_error'] = "You cannot delete yourself.";
        }
    }
    
    header('Location: /ecom/admin/users.php');
    exit;
}

// Fetch Users
$query = "SELECT * FROM users ORDER BY created_at DESC";
$users = $pdo->query($query)->fetchAll();

require_once __DIR__ . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold m-0"><i class="bi bi-people text-info me-2"></i>Manage Users</h3>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle m-0">
                <thead class="table-light text-muted small text-uppercase">
                    <tr>
                        <th class="ps-4">ID</th>
                        <th>User</th>
                        <th>Role</th>
                        <th>Joined</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody class="border-top-0">
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td class="ps-4 fw-bold text-muted">#<?php echo $u['id']; ?></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold me-3" style="width: 40px; height: 40px;">
                                        <?php echo strtoupper(substr($u['name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <div class="fw-semibold text-dark"><?php echo htmlspecialchars($u['name']); ?></div>
                                        <div class="text-muted small"><?php echo htmlspecialchars($u['email']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if ($u['role'] === 'admin'): ?>
                                    <span class="badge bg-danger rounded-pill px-3 py-2"><i class="bi bi-shield-lock-fill me-1"></i>Admin</span>
                                <?php elseif ($u['role'] === 'seller'): ?>
                                    <span class="badge bg-primary rounded-pill px-3 py-2"><i class="bi bi-shop me-1"></i>Seller</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary rounded-pill px-3 py-2"><i class="bi bi-person-fill me-1"></i>User</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
                            <td class="text-end pe-4">
                                <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                    <form action="" method="POST" class="d-inline" onsubmit="return confirm('Toggle admin privileges for this user?');">
                                        <input type="hidden" name="action" value="toggle_admin">
                                        <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-warning rounded-circle me-1" title="Toggle Role"><i class="bi bi-arrow-repeat"></i></button>
                                    </form>
                                    <form action="" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this user? ALL THEIR PRODUCTS AND ORDERS WILL BE DELETED.');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle" title="Delete User"><i class="bi bi-trash"></i></button>
                                    </form>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted">You</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
