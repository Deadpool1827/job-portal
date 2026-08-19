<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo isset($page_title) ? clean($page_title) . ' | JobPortal' : 'JobPortal'; ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<header class="navbar">
    <div class="container navbar-inner">
        <a href="/index.php" class="logo">Job<span>Portal</span></a>
        <nav>
            <a href="/index.php">Browse Jobs</a>
            <?php if (is_logged_in()): ?>
                <?php if (current_user_role() === 'candidate'): ?>
                    <a href="/candidate/dashboard.php">Dashboard</a>
                    <a href="/candidate/applications.php">My Applications</a>
                <?php elseif (current_user_role() === 'employer'): ?>
                    <a href="/employer/dashboard.php">Dashboard</a>
                    <a href="/employer/post_job.php">Post a Job</a>
                <?php elseif (current_user_role() === 'admin'): ?>
                    <a href="/admin/dashboard.php">Admin Panel</a>
                <?php endif; ?>
                <span class="user-pill">Hi, <?php echo clean(current_user_name()); ?></span>
                <a href="/logout.php" class="btn-outline">Logout</a>
            <?php else: ?>
                <a href="/login.php">Login</a>
                <a href="/register.php" class="btn-solid">Sign Up</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container">
<?php $flash = get_flash(); if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type']; ?>"><?php echo clean($flash['message']); ?></div>
<?php endif; ?>
