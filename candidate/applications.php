<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('candidate');

$uid = current_user_id();

$stmt = $pdo->prepare(
    "SELECT a.*, j.title, j.location, j.job_type, e.company_name
     FROM applications a
     JOIN jobs j ON j.id = a.job_id
     LEFT JOIN employer_profiles e ON e.user_id = j.employer_id
     WHERE a.candidate_id = ?
     ORDER BY a.applied_at DESC"
);
$stmt->execute([$uid]);
$applications = $stmt->fetchAll();

$page_title = 'My Applications';
include __DIR__ . '/../includes/header.php';
?>

<h1>My Applications</h1>

<?php if (empty($applications)): ?>
    <div class="empty-state card">
        You haven't applied to any jobs yet. <a href="/index.php">Browse open positions</a>.
    </div>
<?php else: ?>
    <table>
        <thead>
            <tr><th>Job Title</th><th>Company</th><th>Location</th><th>Applied On</th><th>Status</th></tr>
        </thead>
        <tbody>
        <?php foreach ($applications as $app): ?>
            <tr>
                <td><?php echo clean($app['title']); ?></td>
                <td><?php echo clean($app['company_name'] ?: '—'); ?></td>
                <td><?php echo clean($app['location'] ?: '—'); ?></td>
                <td><?php echo date('M j, Y', strtotime($app['applied_at'])); ?></td>
                <td><span class="badge badge-<?php echo strtolower($app['status']); ?>"><?php echo $app['status']; ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
