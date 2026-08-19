<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('candidate');

$uid = current_user_id();
$job_id = (int)($_GET['job_id'] ?? $_POST['job_id'] ?? 0);

// Fetch the job (must be approved)
$stmt = $pdo->prepare("SELECT j.*, e.company_name FROM jobs j
                        LEFT JOIN employer_profiles e ON e.user_id = j.employer_id
                        WHERE j.id = ? AND j.status = 'approved'");
$stmt->execute([$job_id]);
$job = $stmt->fetch();

if (!$job) {
    set_flash('error', 'That job listing is not available.');
    redirect('/index.php');
}

// Check candidate has a resume before allowing apply
$profile_stmt = $pdo->prepare('SELECT resume_path FROM candidate_profiles WHERE user_id = ?');
$profile_stmt->execute([$uid]);
$profile = $profile_stmt->fetch();

// Check if already applied
$existing_stmt = $pdo->prepare('SELECT id FROM applications WHERE job_id = ? AND candidate_id = ?');
$existing_stmt->execute([$job_id, $uid]);
$already_applied = (bool)$existing_stmt->fetch();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$already_applied) {
    verify_csrf();

    if (empty($profile['resume_path'])) {
        $errors[] = 'Please upload a resume in your profile before applying.';
    } else {
        $cover_letter = clean($_POST['cover_letter'] ?? '');
        try {
            $insert = $pdo->prepare(
                'INSERT INTO applications (job_id, candidate_id, cover_letter) VALUES (?, ?, ?)'
            );
            $insert->execute([$job_id, $uid, $cover_letter]);
            set_flash('success', 'Application submitted successfully!');
            redirect('/candidate/applications.php');
        } catch (PDOException $e) {
            $errors[] = 'You may have already applied to this job.';
        }
    }
}

$page_title = 'Apply: ' . $job['title'];
include __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width:600px;margin:0 auto;">
    <div class="company"><?php echo clean($job['company_name'] ?: 'Company'); ?></div>
    <h1><?php echo clean($job['title']); ?></h1>
    <div class="job-meta">
        <span>📍 <?php echo clean($job['location'] ?: 'Not specified'); ?></span>
        <span>💼 <?php echo clean($job['job_type']); ?></span>
        <?php if ($job['salary']): ?><span>💰 <?php echo clean($job['salary']); ?></span><?php endif; ?>
    </div>
    <p style="margin-top:16px; white-space:pre-line;"><?php echo clean($job['description']); ?></p>

    <hr style="border:none;border-top:1px solid var(--border);margin:20px 0;">

    <?php if ($already_applied): ?>
        <div class="alert alert-info">You've already applied to this job. Check status under "My Applications".</div>
    <?php else: ?>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $e) echo '<div>' . clean($e) . '</div>'; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($profile['resume_path'])): ?>
            <div class="alert alert-info">
                You need a resume on file to apply. <a href="/candidate/profile.php">Upload one here</a>.
            </div>
        <?php else: ?>
            <form method="POST" class="stack">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="job_id" value="<?php echo $job_id; ?>">
                <div class="form-group">
                    <label>Cover Letter (optional)</label>
                    <textarea name="cover_letter" placeholder="Tell the employer why you're a great fit..."></textarea>
                </div>
                <button type="submit" class="btn">Submit Application</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
