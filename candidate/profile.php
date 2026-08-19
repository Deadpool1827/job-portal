<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('candidate');

$uid = current_user_id();
$errors = [];

$stmt = $pdo->prepare('SELECT * FROM candidate_profiles WHERE user_id = ?');
$stmt->execute([$uid]);
$profile = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $phone      = clean($_POST['phone'] ?? '');
    $skills     = clean($_POST['skills'] ?? '');
    $experience = clean($_POST['experience'] ?? '');
    $education  = clean($_POST['education'] ?? '');
    $resume_path = $profile['resume_path'];

    // Handle resume upload if a new file was provided
    if (!empty($_FILES['resume']['name'])) {
        $result = upload_resume($_FILES['resume']);
        if ($result['success']) {
            $resume_path = $result['path'];
        } else {
            $errors[] = $result['message'];
        }
    }

    if (empty($errors)) {
        $update = $pdo->prepare(
            'UPDATE candidate_profiles SET phone = ?, skills = ?, experience = ?, education = ?, resume_path = ? WHERE user_id = ?'
        );
        $update->execute([$phone, $skills, $experience, $education, $resume_path, $uid]);

        set_flash('success', 'Profile updated successfully.');
        redirect('/candidate/dashboard.php');
    }
}

$page_title = 'Edit Profile';
include __DIR__ . '/../includes/header.php';
?>

<h1>Edit Your Profile</h1>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <?php foreach ($errors as $e) echo '<div>' . clean($e) . '</div>'; ?>
    </div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" class="stack card">
    <?php echo csrf_field(); ?>

    <div class="form-group">
        <label>Phone Number</label>
        <input type="text" name="phone" value="<?php echo clean($profile['phone'] ?? ''); ?>">
    </div>

    <div class="form-group">
        <label>Skills (comma-separated)</label>
        <input type="text" name="skills" value="<?php echo clean($profile['skills'] ?? ''); ?>" placeholder="PHP, MySQL, Laravel, JavaScript">
    </div>

    <div class="form-group">
        <label>Years of Experience</label>
        <input type="text" name="experience" value="<?php echo clean($profile['experience'] ?? ''); ?>" placeholder="e.g. 2 years">
    </div>

    <div class="form-group">
        <label>Education</label>
        <input type="text" name="education" value="<?php echo clean($profile['education'] ?? ''); ?>" placeholder="e.g. B.Tech Computer Science">
    </div>

    <div class="form-group">
        <label>Resume (PDF/DOC, max 2MB)</label>
        <input type="file" name="resume" accept=".pdf,.doc,.docx">
        <?php if (!empty($profile['resume_path'])): ?>
            <div class="hint">Current: <a href="/<?php echo clean($profile['resume_path']); ?>" target="_blank">View existing resume</a></div>
        <?php endif; ?>
    </div>

    <button type="submit" class="btn">Save Profile</button>
</form>

<?php include __DIR__ . '/../includes/footer.php'; ?>
