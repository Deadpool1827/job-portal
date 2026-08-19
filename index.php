<?php
require_once __DIR__ . '/includes/functions.php';

// ---- Search & filter params ----
$search   = clean($_GET['search'] ?? '');
$location = clean($_GET['location'] ?? '');
$type     = clean($_GET['job_type'] ?? '');

// ---- Pagination ----
$per_page = 6;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $per_page;

// ---- Build dynamic query safely with prepared statements ----
$where = ["j.status = 'approved'"];
$params = [];

if ($search !== '') {
    $where[] = "(j.title LIKE ? OR j.description LIKE ? OR j.category LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($location !== '') {
    $where[] = "j.location LIKE ?";
    $params[] = "%$location%";
}
if ($type !== '') {
    $where[] = "j.job_type = ?";
    $params[] = $type;
}

$whereSql = implode(' AND ', $where);

// Count total for pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM jobs j WHERE $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$total_pages = max(1, ceil($total / $per_page));

// Fetch jobs page
$sql = "SELECT j.*, e.company_name
        FROM jobs j
        LEFT JOIN employer_profiles e ON e.user_id = j.employer_id
        WHERE $whereSql
        ORDER BY j.created_at DESC
        LIMIT $per_page OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

$page_title = 'Find Your Next Job';
include __DIR__ . '/includes/header.php';
?>

<h1>Find Your Next Job</h1>
<p class="text-muted">Browse <?php echo $total; ?> open position<?php echo $total === 1 ? '' : 's'; ?>.</p>

<form method="GET" class="filter-bar">
    <input type="text" name="search" placeholder="Job title, keyword, category..." value="<?php echo clean($search); ?>">
    <input type="text" name="location" placeholder="Location" value="<?php echo clean($location); ?>">
    <select name="job_type">
        <option value="">All Job Types</option>
        <?php foreach (['Full-time','Part-time','Contract','Internship','Remote'] as $t): ?>
            <option value="<?php echo $t; ?>" <?php echo $type === $t ? 'selected' : ''; ?>><?php echo $t; ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn">Search</button>
</form>

<?php if (empty($jobs)): ?>
    <div class="empty-state card">No jobs match your search. Try different keywords.</div>
<?php else: ?>
    <?php foreach ($jobs as $job): ?>
        <div class="card job-card">
            <div>
                <div class="company"><?php echo clean($job['company_name'] ?: 'Company'); ?></div>
                <h3><?php echo clean($job['title']); ?></h3>
                <p><?php echo clean(mb_strimwidth($job['description'], 0, 160, '...')); ?></p>
                <div class="job-meta">
                    <span>📍 <?php echo clean($job['location'] ?: 'Not specified'); ?></span>
                    <span>💼 <?php echo clean($job['job_type']); ?></span>
                    <?php if ($job['salary']): ?><span>💰 <?php echo clean($job['salary']); ?></span><?php endif; ?>
                    <span>🗂 <?php echo clean($job['category'] ?: 'General'); ?></span>
                </div>
            </div>
            <div>
                <?php if (is_logged_in() && current_user_role() === 'candidate'): ?>
                    <a href="/candidate/apply.php?job_id=<?php echo $job['id']; ?>" class="btn btn-sm">Apply</a>
                <?php elseif (!is_logged_in()): ?>
                    <a href="/login.php" class="btn btn-sm">Login to Apply</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <?php if ($total_pages > 1): ?>
        <div class="actions" style="justify-content:center;margin-top:10px;">
            <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                <a class="btn btn-sm <?php echo $p === $page ? '' : 'btn-outline'; ?>"
                   href="?search=<?php echo urlencode($search); ?>&location=<?php echo urlencode($location); ?>&job_type=<?php echo urlencode($type); ?>&page=<?php echo $p; ?>">
                   <?php echo $p; ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
