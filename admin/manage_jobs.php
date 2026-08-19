<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

// Handle approve/reject/delete actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $job_id = (int)($_POST['job_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'approve') {
        $pdo->prepare("UPDATE jobs SET status = 'approved' WHERE id = ?")->execute([$job_id]);
        set_flash('success', 'Job approved and now live.');
    } elseif ($action === 'reject') {
        $pdo->prepare("UPDATE jobs SET status = 'rejected' WHERE id = ?")->execute([$job_id]);
        set_flash('success', 'Job rejected.');
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM jobs WHERE id = ?")->execute([$job_id]);
        set_flash('success', 'Job deleted.');
    }
    redirect('/admin/manage_jobs.php');
}

$filter = $_GET['status'] ?? 'pending';
$allowed = ['pending', 'approved', 'rejected', 'all'];
if (!in_array($filter, $allowed)) $filter = 'pending';

if ($filter === 'all') {
    $stmt = $pdo->query(
        "SELECT j.*, u.name AS employer_name FROM jobs j JOIN users u ON u.id = j.employer_id ORDER BY j.created_at DESC"
    );
} else {
    $stmt = $pdo->prepare(
        "SELECT j.*, u.name AS employer_name FROM jobs j JOIN users u ON u.id = j.employer_id
         WHERE j.status = ? ORDER BY j.created_at DESC"
    );
    $stmt->execute([$filter]);
}
$jobs = $stmt->fetchAll();

$page_title = 'Manage Job Listings';
include __DIR__ . '/../includes/header.php';
?>

<h1>Manage Job Listings</h1>

<div class="filter-bar">
    <?php foreach ($allowed as $f): ?>
        <a class="btn btn-sm <?php echo $filter === $f ? '' : 'btn-outline'; ?>" href="?status=<?php echo $f; ?>">
            <?php echo ucfirst($f); ?>
        </a>
    <?php endforeach; ?>
</div>

<?php if (empty($jobs)): ?>
    <div class="empty-state card">No jobs in this category.</div>
<?php else: ?>
    <?php foreach ($jobs as $job): ?>
        <div class="card">
            <div class="job-card">
                <div>
                    <h3><?php echo clean($job['title']); ?></h3>
                    <div class="text-muted">Posted by <?php echo clean($job['employer_name']); ?></div>
                    <p><?php echo clean(mb_strimwidth($job['description'], 0, 200, '...')); ?></p>
                    <div class="job-meta">
                        <span>📍 <?php echo clean($job['location'] ?: 'Not specified'); ?></span>
                        <span>💼 <?php echo clean($job['job_type']); ?></span>
                        <span class="badge badge-<?php echo $job['status']; ?>"><?php echo ucfirst($job['status']); ?></span>
                    </div>
                </div>
                <div class="actions">
                    <?php if ($job['status'] !== 'approved'): ?>
                        <form method="POST"><?php echo csrf_field(); ?>
                            <input type="hidden" name="job_id" value="<?php echo $job['id']; ?>">
                            <input type="hidden" name="action" value="approve">
                            <button type="submit" class="btn btn-sm">Approve</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($job['status'] !== 'rejected'): ?>
                        <form method="POST"><?php echo csrf_field(); ?>
                            <input type="hidden" name="job_id" value="<?php echo $job['id']; ?>">
                            <input type="hidden" name="action" value="reject">
                            <button type="submit" class="btn btn-sm btn-outline">Reject</button>
                        </form>
                    <?php endif; ?>
                    <form method="POST" onsubmit="return confirm('Delete this job permanently?');">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="job_id" value="<?php echo $job['id']; ?>">
                        <input type="hidden" name="action" value="delete">
                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
