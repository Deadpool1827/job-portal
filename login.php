<?php
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) redirect('/index.php');

$errors = [];
$old_email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $old_email = $email;

    if ($email === '' || $password === '') {
        $errors[] = 'Please enter both email and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $errors[] = 'Invalid email or password.';
        } elseif ($user['status'] === 'blocked') {
            $errors[] = 'Your account has been blocked. Contact support.';
        } else {
            // Regenerate session ID on login to prevent session fixation
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];

            set_flash('success', 'Welcome back, ' . $user['name'] . '!');

            if ($user['role'] === 'candidate') redirect('/candidate/dashboard.php');
            elseif ($user['role'] === 'employer') redirect('/employer/dashboard.php');
            else redirect('/admin/dashboard.php');
        }
    }
}

$page_title = 'Login';
include __DIR__ . '/includes/header.php';
?>

<div class="card" style="max-width:420px;margin:0 auto;">
    <h1>Log In</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $e) echo '<div>' . clean($e) . '</div>'; ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="stack">
        <?php echo csrf_field(); ?>

        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" value="<?php echo clean($old_email); ?>" required>
        </div>

        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>

        <button type="submit" class="btn">Log In</button>
    </form>

    <p class="text-muted" style="margin-top:16px;">
        No account yet? <a href="/register.php">Sign up</a>
    </p>
    <p class="hint">Admin demo login: admin@jobportal.com / Admin@123</p>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
