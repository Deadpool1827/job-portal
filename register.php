<?php
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) redirect('/index.php');

$errors = [];
$old = ['name' => '', 'email' => '', 'role' => 'candidate'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name  = clean($_POST['name'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $role  = in_array($_POST['role'] ?? '', ['candidate', 'employer']) ? $_POST['role'] : 'candidate';

    $old = compact('name', 'email', 'role');

    if ($name === '' || $email === '' || $password === '') {
        $errors[] = 'All fields are required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        // Check for existing email
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with that email already exists.';
        }
    }

    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $email, $hashed, $role]);
        $userId = $pdo->lastInsertId();

        // Create empty profile row for their role
        if ($role === 'candidate') {
            $pdo->prepare('INSERT INTO candidate_profiles (user_id) VALUES (?)')->execute([$userId]);
        } else {
            $pdo->prepare('INSERT INTO employer_profiles (user_id, company_name) VALUES (?, ?)')
                ->execute([$userId, $name . "'s Company"]);
        }

        set_flash('success', 'Account created successfully! Please log in.');
        redirect('/login.php');
    }
}

$page_title = 'Create Account';
include __DIR__ . '/includes/header.php';
?>

<div class="card" style="max-width:520px;margin:0 auto;">
    <h1>Create Your Account</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $e) echo '<div>' . clean($e) . '</div>'; ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="stack">
        <?php echo csrf_field(); ?>

        <div class="form-group">
            <label>I am a...</label>
            <select name="role">
                <option value="candidate" <?php echo $old['role'] === 'candidate' ? 'selected' : ''; ?>>Job Seeker</option>
                <option value="employer" <?php echo $old['role'] === 'employer' ? 'selected' : ''; ?>>Employer</option>
            </select>
        </div>

        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="name" value="<?php echo clean($old['name']); ?>" required>
        </div>

        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" value="<?php echo clean($old['email']); ?>" required>
        </div>

        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required>
            <div class="hint">At least 6 characters.</div>
        </div>

        <div class="form-group">
            <label>Confirm Password</label>
            <input type="password" name="confirm_password" required>
        </div>

        <button type="submit" class="btn">Create Account</button>
    </form>

    <p class="text-muted" style="margin-top:16px;">
        Already have an account? <a href="/login.php">Log in</a>
    </p>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
