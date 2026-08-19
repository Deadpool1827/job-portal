<?php
// ============================================
// Core helper functions (auth, sanitization, guards)
// ============================================

session_start();
require_once __DIR__ . '/../config/db.php';

// ---- Sanitization ----
function clean($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// ---- Redirect helper ----
function redirect($path) {
    header("Location: $path");
    exit;
}

// ---- Flash messages ----
function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function get_flash() {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// ---- Auth state ----
function is_logged_in() {
    return isset($_SESSION['user_id']);
}
function current_user_id() {
    return $_SESSION['user_id'] ?? null;
}
function current_user_role() {
    return $_SESSION['user_role'] ?? null;
}
function current_user_name() {
    return $_SESSION['user_name'] ?? '';
}

// ---- Role guards (call at top of protected pages) ----
function require_login() {
    if (!is_logged_in()) {
        set_flash('error', 'Please log in to continue.');
        redirect('/login.php');
    }
}
function require_role($role) {
    require_login();
    if (current_user_role() !== $role) {
        set_flash('error', 'You do not have permission to view that page.');
        redirect('/index.php');
    }
}

// ---- CSRF protection ----
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}
function verify_csrf() {
    if (
        !isset($_POST['csrf_token']) ||
        !isset($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die('Invalid form submission (CSRF check failed). Please go back and try again.');
    }
}

// ---- File upload helper for resumes ----
function upload_resume($file) {
    $allowed_types = ['application/pdf', 'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    $max_size = 2 * 1024 * 1024; // 2MB

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Upload error.'];
    }
    if (!in_array(mime_content_type($file['tmp_name']), $allowed_types)) {
        return ['success' => false, 'message' => 'Only PDF/DOC/DOCX files are allowed.'];
    }
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'File must be under 2MB.'];
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'resume_' . uniqid() . '_' . time() . '.' . $ext;
    $destination = __DIR__ . '/../uploads/resumes/' . $filename;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => true, 'path' => 'uploads/resumes/' . $filename];
    }
    return ['success' => false, 'message' => 'Failed to save file.'];
}
