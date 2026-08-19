<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('employer');

$uid = current_user_id();
$job_id = (int)($_GET['job_id'] ?? 0);

// Verify this job belongs to the logged-in employer
$job_stmt = $pdo->prepare('SELECT * FROM jobs WHERE id = ? AND employer_id = ?');
$job_stmt->execute([$job_id, $uid]);
$job = $job_stmt->fetch();

if (!$job) {
    set_flash('error', 'Job not found.');
    redirect('/employer/my_jobs.php');
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $app_id = (int)($_POST['application_id'] ?? 0);
    $new_status = $_POST['status'] ?? '';

    if (in_array($new_status, ['Applied', 'Shortlisted', 'Rejected', 'Hired'])) {
        // Confirm the application belongs to this employer's job before updating
        $check = $pdo->prepare(
            'SELECT a.id FROM applications a JOIN jobs j ON j.id = a.job_id WHERE a.id = ? AND j.employer_id = ?'
        );
        $check->execute([$app_id, $uid]);
        if ($check->fetch()) {
            $upd = $pdo->prepare('UPDATE applications SET status = ? WHERE id = ?');
            $upd->execute([$new_status, $app_id]);
            set_flash('success', 'Application status updated.');
        }
    }
    redirect('/employer/applicants.php?job_id=' . $job_id);
}

$applicants_stmt = $pdo->prepare(
    "SELECT a.*, u.name, u.email, c.phone, c.skills, c.experience, c.resume_path
     FROM applications a
     JOIN users u ON u.id = a.candidate_id
     LEFT JOIN candidate_profiles c ON c.user_id = a.candidate_id
     WHERE a.job_id = ?
     ORDER BY a.applied_at DESC"
);
$applicants_stmt->execute([$job_id]);
$applicants = $applicants_stmt->fetchAll();

$page_title = 'Applicants: ' . $job['title'];
include __DIR__ . '/../includes/header.php';
?>

<h1>Applicants for "<?php echo clean($job['title']); ?>"</h1>
<p class="text-muted"><?php echo count($applicants); ?> application(s) received.</p>

<?php if (empty($applicants)): ?>
    <div class="empty-state card">No applications yet for this job.</div>
<?php else: ?>
    <?php foreach ($applicants as $a): ?>
        <div class="card">
            <div class="job-card">
                <div>
                    <h3 style="margin-bottom:2px;"><?php echo clean($a['name']); ?></h3>
                    <div class="text-muted"><?php echo clean($a['email']); ?><?php echo $a['phone'] ? ' · ' . clean($a['phone']) : ''; ?></div>
                    <p style="margin:10px 0 4px;"><strong>Skills:</strong> <?php echo clean($a['skills'] ?: 'Not provided'); ?></p>
                    <p style="margin:0;"><strong>Experience:</strong> <?php echo clean($a['experience'] ?: 'Not provided'); ?></p>
                    <?php if ($a['cover_letter']): ?>
                        <p style="margin:10px 0 0;"><strong>Cover Letter:</strong><br><?php echo nl2br(clean($a['cover_letter'])); ?></p>
                    <?php endif; ?>
                    <?php if ($a['resume_path']): ?>
                        <p style="margin-top:10px;"><a href="/<?php echo clean($a['resume_path']); ?>" target="_blank">📄 Download Resume</a></p>
                    <?php endif; ?>
                </div>
                <div style="min-width:180px;">
                    <span class="badge badge-<?php echo strtolower($a['status']); ?>"><?php echo $a['status']; ?></span>
                    <form method="POST" style="margin-top:10px;">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="application_id" value="<?php echo $a['id']; ?>">
                        <select name="status" onchange="this.form.submit()">
                            <?php foreach (['Applied','Shortlisted','Rejected','Hired'] as $s): ?>
                                <option value="<?php echo $s; ?>" <?php echo $a['status'] === $s ? 'selected' : ''; ?>><?php echo $s; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
