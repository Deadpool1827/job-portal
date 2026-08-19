<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('employer');

$uid = current_user_id();

// Handle delete
if (isset($_GET['delete'])) {
    $job_id = (int)$_GET['delete'];
    $del = $pdo->prepare('DELETE FROM jobs WHERE id = ? AND employer_id = ?');
    $del->execute([$job_id, $uid]);
    set_flash('success', 'Job listing deleted.');
    redirect('/employer/my_jobs.php');
}

$stmt = $pdo->prepare('SELECT * FROM jobs WHERE employer_id = ? ORDER BY created_at DESC');
$stmt->execute([$uid]);
$jobs = $stmt->fetchAll();

$page_title = 'My Job Listings';
include __DIR__ . '/../includes/header.php';
?>

<h1>My Job Listings</h1>
<div class="actions" style="margin-bottom:20px;">
    <a href="/employer/post_job.php" class="btn">+ Post a New Job</a>
</div>

<?php if (empty($jobs)): ?>
    <div class="empty-state card">No job listings yet.</div>
<?php else: ?>
    <table>
        <thead>
            <tr><th>Title</th><th>Type</th><th>Location</th><th>Status</th><th>Posted</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($jobs as $job): ?>
            <tr>
                <td><?php echo clean($job['title']); ?></td>
                <td><?php echo clean($job['job_type']); ?></td>
                <td><?php echo clean($job['location'] ?: '—'); ?></td>
                <td><span class="badge badge-<?php echo $job['status']; ?>"><?php echo ucfirst($job['status']); ?></span></td>
                <td><?php echo date('M j, Y', strtotime($job['created_at'])); ?></td>
                <td class="actions">
                    <a href="/employer/applicants.php?job_id=<?php echo $job['id']; ?>" class="btn btn-sm">Applicants</a>
                    <a href="/employer/edit_job.php?id=<?php echo $job['id']; ?>" class="btn btn-sm btn-outline">Edit</a>
                    <a href="/employer/my_jobs.php?delete=<?php echo $job['id']; ?>" class="btn btn-sm btn-danger"
                       onclick="return confirm('Delete this job listing?');">Delete</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
