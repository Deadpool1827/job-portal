<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$stats = [
    'users'       => $pdo->query("SELECT COUNT(*) FROM users WHERE role != 'admin'")->fetchColumn(),
    'candidates'  => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'candidate'")->fetchColumn(),
    'employers'   => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'employer'")->fetchColumn(),
    'jobs'        => $pdo->query("SELECT COUNT(*) FROM jobs")->fetchColumn(),
    'pending'     => $pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'pending'")->fetchColumn(),
    'applications'=> $pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn(),
];

$page_title = 'Admin Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<h1>Admin Dashboard</h1>

<div class="stats-grid">
    <div class="stat-box"><div class="num"><?php echo $stats['users']; ?></div><div class="label">Total Users</div></div>
    <div class="stat-box"><div class="num"><?php echo $stats['candidates']; ?></div><div class="label">Candidates</div></div>
    <div class="stat-box"><div class="num"><?php echo $stats['employers']; ?></div><div class="label">Employers</div></div>
    <div class="stat-box"><div class="num"><?php echo $stats['jobs']; ?></div><div class="label">Total Jobs</div></div>
    <div class="stat-box"><div class="num"><?php echo $stats['pending']; ?></div><div class="label">Pending Review</div></div>
    <div class="stat-box"><div class="num"><?php echo $stats['applications']; ?></div><div class="label">Applications</div></div>
</div>

<div class="actions">
    <a href="/admin/manage_jobs.php" class="btn">Review Job Listings</a>
    <a href="/admin/manage_users.php" class="btn btn-outline">Manage Users</a>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
