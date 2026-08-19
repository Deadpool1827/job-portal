<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('employer');

$uid = current_user_id();

$job_count_stmt = $pdo->prepare('SELECT COUNT(*) FROM jobs WHERE employer_id = ?');
$job_count_stmt->execute([$uid]);
$total_jobs = $job_count_stmt->fetchColumn();

$approved_stmt = $pdo->prepare("SELECT COUNT(*) FROM jobs WHERE employer_id = ? AND status = 'approved'");
$approved_stmt->execute([$uid]);
$approved_jobs = $approved_stmt->fetchColumn();

$app_stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM applications a JOIN jobs j ON j.id = a.job_id WHERE j.employer_id = ?"
);
$app_stmt->execute([$uid]);
$total_apps = $app_stmt->fetchColumn();

$recent_stmt = $pdo->prepare('SELECT * FROM jobs WHERE employer_id = ? ORDER BY created_at DESC LIMIT 5');
$recent_stmt->execute([$uid]);
$recent_jobs = $recent_stmt->fetchAll();

$page_title = 'Employer Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<h1>Welcome, <?php echo clean(current_user_name()); ?></h1>

<div class="stats-grid">
    <div class="stat-box"><div class="num"><?php echo $total_jobs; ?></div><div class="label">Jobs Posted</div></div>
    <div class="stat-box"><div class="num"><?php echo $approved_jobs; ?></div><div class="label">Live Listings</div></div>
    <div class="stat-box"><div class="num"><?php echo $total_apps; ?></div><div class="label">Total Applicants</div></div>
</div>

<div class="actions" style="margin-bottom:20px;">
    <a href="/employer/post_job.php" class="btn">+ Post a New Job</a>
    <a href="/employer/my_jobs.php" class="btn btn-outline">Manage All Jobs</a>
</div>

<h3>Recent Postings</h3>
<?php if (empty($recent_jobs)): ?>
    <div class="empty-state card">You haven't posted any jobs yet.</div>
<?php else: ?>
    <?php foreach ($recent_jobs as $job): ?>
        <div class="card job-card">
            <div>
                <h3><?php echo clean($job['title']); ?></h3>
                <div class="job-meta">
                    <span>📍 <?php echo clean($job['location'] ?: 'Not specified'); ?></span>
                    <span class="badge badge-<?php echo $job['status']; ?>"><?php echo ucfirst($job['status']); ?></span>
                </div>
            </div>
            <div class="actions">
                <a href="/employer/applicants.php?job_id=<?php echo $job['id']; ?>" class="btn btn-sm">Applicants</a>
                <a href="/employer/edit_job.php?id=<?php echo $job['id']; ?>" class="btn btn-sm btn-outline">Edit</a>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
