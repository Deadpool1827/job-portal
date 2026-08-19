<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('employer');

$uid = current_user_id();
$errors = [];
$old = ['title' => '', 'description' => '', 'category' => '', 'location' => '', 'salary' => '', 'job_type' => 'Full-time'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $title       = clean($_POST['title'] ?? '');
    $description = clean($_POST['description'] ?? '');
    $category    = clean($_POST['category'] ?? '');
    $location    = clean($_POST['location'] ?? '');
    $salary      = clean($_POST['salary'] ?? '');
    $job_type    = in_array($_POST['job_type'] ?? '', ['Full-time','Part-time','Contract','Internship','Remote'])
                     ? $_POST['job_type'] : 'Full-time';

    $old = compact('title', 'description', 'category', 'location', 'salary', 'job_type');

    if ($title === '' || $description === '') {
        $errors[] = 'Job title and description are required.';
    }

    if (empty($errors)) {
        // New jobs go in as 'pending' until admin approves
        $stmt = $pdo->prepare(
            'INSERT INTO jobs (employer_id, title, description, category, location, salary, job_type, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, "pending")'
        );
        $stmt->execute([$uid, $title, $description, $category, $location, $salary, $job_type]);

        set_flash('success', 'Job posted! It will go live once approved by an admin.');
        redirect('/employer/my_jobs.php');
    }
}

$page_title = 'Post a Job';
include __DIR__ . '/../includes/header.php';
?>

<h1>Post a New Job</h1>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <?php foreach ($errors as $e) echo '<div>' . clean($e) . '</div>'; ?>
    </div>
<?php endif; ?>

<form method="POST" class="stack card" style="max-width:600px;">
    <?php echo csrf_field(); ?>

    <div class="form-group">
        <label>Job Title</label>
        <input type="text" name="title" value="<?php echo clean($old['title']); ?>" required placeholder="e.g. PHP Developer">
    </div>

    <div class="form-group">
        <label>Description</label>
        <textarea name="description" required placeholder="Responsibilities, requirements, benefits..."><?php echo clean($old['description']); ?></textarea>
    </div>

    <div class="form-group">
        <label>Category</label>
        <input type="text" name="category" value="<?php echo clean($old['category']); ?>" placeholder="e.g. Software Development">
    </div>

    <div class="form-group">
        <label>Location</label>
        <input type="text" name="location" value="<?php echo clean($old['location']); ?>" placeholder="e.g. Chennai, India / Remote">
    </div>

    <div class="form-group">
        <label>Salary Range</label>
        <input type="text" name="salary" value="<?php echo clean($old['salary']); ?>" placeholder="e.g. ₹6L - ₹9L per year">
    </div>

    <div class="form-group">
        <label>Job Type</label>
        <select name="job_type">
            <?php foreach (['Full-time','Part-time','Contract','Internship','Remote'] as $t): ?>
                <option value="<?php echo $t; ?>" <?php echo $old['job_type'] === $t ? 'selected' : ''; ?>><?php echo $t; ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <button type="submit" class="btn">Submit for Approval</button>
</form>

<?php include __DIR__ . '/../includes/footer.php'; ?>
