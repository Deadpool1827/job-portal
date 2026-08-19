<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('employer');

$uid = current_user_id();
$job_id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM jobs WHERE id = ? AND employer_id = ?');
$stmt->execute([$job_id, $uid]);
$job = $stmt->fetch();

if (!$job) {
    set_flash('error', 'Job not found or you do not have permission to edit it.');
    redirect('/employer/my_jobs.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $title       = clean($_POST['title'] ?? '');
    $description = clean($_POST['description'] ?? '');
    $category    = clean($_POST['category'] ?? '');
    $location    = clean($_POST['location'] ?? '');
    $salary      = clean($_POST['salary'] ?? '');
    $job_type    = in_array($_POST['job_type'] ?? '', ['Full-time','Part-time','Contract','Internship','Remote'])
                     ? $_POST['job_type'] : 'Full-time';

    if ($title === '' || $description === '') {
        $errors[] = 'Job title and description are required.';
    }

    if (empty($errors)) {
        // Edits re-enter pending review (keeps admin moderation meaningful)
        $update = $pdo->prepare(
            'UPDATE jobs SET title=?, description=?, category=?, location=?, salary=?, job_type=?, status="pending"
             WHERE id = ? AND employer_id = ?'
        );
        $update->execute([$title, $description, $category, $location, $salary, $job_type, $job_id, $uid]);

        set_flash('success', 'Job updated and re-submitted for approval.');
        redirect('/employer/my_jobs.php');
    }
    $job = array_merge($job, compact('title', 'description', 'category', 'location', 'salary', 'job_type'));
}

$page_title = 'Edit Job';
include __DIR__ . '/../includes/header.php';
?>

<h1>Edit Job Listing</h1>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <?php foreach ($errors as $e) echo '<div>' . clean($e) . '</div>'; ?>
    </div>
<?php endif; ?>

<form method="POST" class="stack card" style="max-width:600px;">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="id" value="<?php echo $job['id']; ?>">

    <div class="form-group">
        <label>Job Title</label>
        <input type="text" name="title" value="<?php echo clean($job['title']); ?>" required>
    </div>

    <div class="form-group">
        <label>Description</label>
        <textarea name="description" required><?php echo clean($job['description']); ?></textarea>
    </div>

    <div class="form-group">
        <label>Category</label>
        <input type="text" name="category" value="<?php echo clean($job['category']); ?>">
    </div>

    <div class="form-group">
        <label>Location</label>
        <input type="text" name="location" value="<?php echo clean($job['location']); ?>">
    </div>

    <div class="form-group">
        <label>Salary Range</label>
        <input type="text" name="salary" value="<?php echo clean($job['salary']); ?>">
    </div>

    <div class="form-group">
        <label>Job Type</label>
        <select name="job_type">
            <?php foreach (['Full-time','Part-time','Contract','Internship','Remote'] as $t): ?>
                <option value="<?php echo $t; ?>" <?php echo $job['job_type'] === $t ? 'selected' : ''; ?>><?php echo $t; ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <button type="submit" class="btn">Save Changes</button>
</form>

<?php include __DIR__ . '/../includes/footer.php'; ?>
