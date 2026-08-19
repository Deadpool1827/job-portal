<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('candidate');

$uid = current_user_id();

$profile_stmt = $pdo->prepare('SELECT * FROM candidate_profiles WHERE user_id = ?');
$profile_stmt->execute([$uid]);
$profile = $profile_stmt->fetch();

$app_count_stmt = $pdo->prepare('SELECT COUNT(*) FROM applications WHERE candidate_id = ?');
$app_count_stmt->execute([$uid]);
$total_apps = $app_count_stmt->fetchColumn();

$shortlisted_stmt = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE candidate_id = ? AND status = 'Shortlisted'");
$shortlisted_stmt->execute([$uid]);
$shortlisted = $shortlisted_stmt->fetchColumn();

$hired_stmt = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE candidate_id = ? AND status = 'Hired'");
$hired_stmt->execute([$uid]);
$hired = $hired_stmt->fetchColumn();

$page_title = 'Candidate Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<h1>Welcome, <?php echo clean(current_user_name()); ?></h1>

<div class="stats-grid">
    <div class="stat-box"><div class="num"><?php echo $total_apps; ?></div><div class="label">Applications Sent</div></div>
    <div class="stat-box"><div class="num"><?php echo $shortlisted; ?></div><div class="label">Shortlisted</div></div>
    <div class="stat-box"><div class="num"><?php echo $hired; ?></div><div class="label">Offers</div></div>
</div>

<div class="card">
    <h3 style="margin-top:0;">Your Profile</h3>
    <p><strong>Phone:</strong> <?php echo clean($profile['phone'] ?: 'Not set'); ?></p>
    <p><strong>Skills:</strong> <?php echo clean($profile['skills'] ?: 'Not set'); ?></p>
    <p><strong>Experience:</strong> <?php echo clean($profile['experience'] ?: 'Not set'); ?></p>
    <p><strong>Education:</strong> <?php echo clean($profile['education'] ?: 'Not set'); ?></p>
    <p><strong>Resume:</strong>
        <?php if ($profile['resume_path']): ?>
            <a href="/<?php echo clean($profile['resume_path']); ?>" target="_blank">View Uploaded Resume</a>
        <?php else: ?>
            Not uploaded
        <?php endif; ?>
    </p>
    <a href="/candidate/profile.php" class="btn btn-sm">Edit Profile</a>
</div>

<div class="actions">
    <a href="/index.php" class="btn">Browse Jobs</a>
    <a href="/candidate/applications.php" class="btn btn-outline">My Applications</a>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
