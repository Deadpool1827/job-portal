<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

// Handle block/unblock/delete actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $target_id = (int)($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    // Prevent an admin from locking themselves out
    if ($target_id === current_user_id()) {
        set_flash('error', 'You cannot modify your own admin account here.');
        redirect('/admin/manage_users.php');
    }

    if ($action === 'block') {
        $pdo->prepare("UPDATE users SET status = 'blocked' WHERE id = ?")->execute([$target_id]);
        set_flash('success', 'User blocked.');
    } elseif ($action === 'unblock') {
        $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?")->execute([$target_id]);
        set_flash('success', 'User unblocked.');
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$target_id]);
        set_flash('success', 'User deleted.');
    }
    redirect('/admin/manage_users.php');
}

$role_filter = $_GET['role'] ?? 'all';
if (!in_array($role_filter, ['all', 'candidate', 'employer'])) $role_filter = 'all';

if ($role_filter === 'all') {
    $stmt = $pdo->query("SELECT * FROM users WHERE role != 'admin' ORDER BY created_at DESC");
} else {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE role = ? ORDER BY created_at DESC");
    $stmt->execute([$role_filter]);
}
$users = $stmt->fetchAll();

$page_title = 'Manage Users';
include __DIR__ . '/../includes/header.php';
?>

<h1>Manage Users</h1>

<div class="filter-bar">
    <a class="btn btn-sm <?php echo $role_filter === 'all' ? '' : 'btn-outline'; ?>" href="?role=all">All</a>
    <a class="btn btn-sm <?php echo $role_filter === 'candidate' ? '' : 'btn-outline'; ?>" href="?role=candidate">Candidates</a>
    <a class="btn btn-sm <?php echo $role_filter === 'employer' ? '' : 'btn-outline'; ?>" href="?role=employer">Employers</a>
</div>

<table>
    <thead>
        <tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th>Actions</th></tr>
    </thead>
    <tbody>
    <?php foreach ($users as $u): ?>
        <tr>
            <td><?php echo clean($u['name']); ?></td>
            <td><?php echo clean($u['email']); ?></td>
            <td><?php echo ucfirst($u['role']); ?></td>
            <td><span class="badge badge-<?php echo $u['status']; ?>"><?php echo ucfirst($u['status']); ?></span></td>
            <td><?php echo date('M j, Y', strtotime($u['created_at'])); ?></td>
            <td class="actions">
                <?php if ($u['status'] === 'active'): ?>
                    <form method="POST"><?php echo csrf_field(); ?>
                        <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                        <input type="hidden" name="action" value="block">
                        <button type="submit" class="btn btn-sm btn-outline">Block</button>
                    </form>
                <?php else: ?>
                    <form method="POST"><?php echo csrf_field(); ?>
                        <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                        <input type="hidden" name="action" value="unblock">
                        <button type="submit" class="btn btn-sm">Unblock</button>
                    </form>
                <?php endif; ?>
                <form method="POST" onsubmit="return confirm('Delete this user permanently?');">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                    <input type="hidden" name="action" value="delete">
                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php include __DIR__ . '/../includes/footer.php'; ?>
