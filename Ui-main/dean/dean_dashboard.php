<?php
session_start();
require_once '../db_connection.php';

// Check dean access
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

// Function to verify dean role with DB fallback
function require_dean_session($pdo) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../login.php');
        exit;
    }
    
    if (($SESSION['role'] ?? '') === 'dean') {
        return true;
    }
    
    $stmt = $pdo->prepare('SELECT role FROM users WHERE id = :id');
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && $user['role'] === 'dean') {
        $_SESSION['role'] = 'dean';
        return true;
    }
    
    header('Location: ../login.php');
    exit;
}

require_dean_session($pdo);

// Get dean's college
$deanProfileStmt = $pdo->prepare('SELECT college_id FROM dean_profiles WHERE user_id = :user_id');
$deanProfileStmt->execute([':user_id' => $_SESSION['user_id']]);
$deanProfile = $deanProfileStmt->fetch(PDO::FETCH_ASSOC);
$collegeId = $deanProfile['college_id'] ?? null;

if (!$collegeId) {
    // Fallback: get any college if no profile found
    $collegeStmt = $pdo->prepare('SELECT id FROM colleges LIMIT 1');
    $collegeStmt->execute();
    $college = $collegeStmt->fetch(PDO::FETCH_ASSOC);
    $collegeId = $college['id'] ?? 1;
}

// Get college information
$collegeStmt = $pdo->prepare('SELECT code, name FROM colleges WHERE id = :id');
$collegeStmt->execute([':id' => $collegeId]);
$collegeInfo = $collegeStmt->fetch(PDO::FETCH_ASSOC);
$collegeName = $collegeInfo['name'] ?? 'Unknown College';

// Get metrics for dean's college
$metrics = ['new' => 0, 'in_progress' => 0, 'resolved_month' => 0, 'escalated' => 0];

// Combine complaints and suggestions for dean's college
// New submissions (status = 'new')
$newStmt = $pdo->prepare('
    SELECT COUNT(*) as count FROM (
        SELECT id FROM complaints WHERE college_id = ? AND status = "new"
        UNION ALL
        SELECT id FROM suggestions WHERE college_id = ? AND status = "new"
    ) as new_items
');
$newStmt->execute([$collegeId, $collegeId]);
$metrics['new'] = $newStmt->fetch(PDO::FETCH_ASSOC)['count'];

// In progress items (status = 'under_review' or 'pending')
$inProgressStmt = $pdo->prepare('
    SELECT COUNT(*) as count FROM (
        SELECT id FROM complaints WHERE college_id = ? AND (status = "pending" OR status = "under_review")
        UNION ALL
        SELECT id FROM suggestions WHERE college_id = ? AND (status = "pending" OR status = "under_review")
    ) as in_progress_items
');
$inProgressStmt->execute([$collegeId, $collegeId]);
$metrics['in_progress'] = $inProgressStmt->fetch(PDO::FETCH_ASSOC)['count'];

// Resolved this month
$monthStartStmt = $pdo->prepare('
    SELECT COUNT(*) as count FROM (
        SELECT id FROM complaints WHERE college_id = ? AND status = "resolved" AND MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())
        UNION ALL
        SELECT id FROM suggestions WHERE college_id = ? AND (status = "approved" OR status = "implemented") AND MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())
    ) as resolved_items
');
$monthStartStmt->execute([$collegeId, $collegeId]);
$metrics['resolved_month'] = $monthStartStmt->fetch(PDO::FETCH_ASSOC)['count'];

// Escalated/Critical items (complaints with escalated tag or urgent category)
$escalatedStmt = $pdo->prepare('SELECT COUNT(*) as count FROM complaints WHERE college_id = ? AND (status = "escalated" OR category_id IN (SELECT id FROM complaint_categories WHERE name LIKE "%urgent%" OR name LIKE "%critical%"))');
$escalatedStmt->execute([$collegeId]);
$metrics['escalated'] = $escalatedStmt->fetch(PDO::FETCH_ASSOC)['count'];

// Get recent submissions for dean's college (6 most recent)
$recentStmt = $pdo->prepare('
    (SELECT c.ticket_no as ticket_number, sp.first_name, sp.last_name, "complaint" as type, 
            COALESCE(cc.name, "Uncategorized") as category, c.status, c.created_at as submission_date, c.id
     FROM complaints c
     LEFT JOIN student_profiles sp ON c.student_id = sp.id
     LEFT JOIN complaint_categories cc ON c.category_id = cc.id
     WHERE c.college_id = ?
     ORDER BY c.created_at DESC LIMIT 3)
    UNION ALL
    (SELECT s.ticket_no as ticket_number, sp.first_name, sp.last_name, "suggestion" as type,
            COALESCE(sc.name, "Uncategorized") as category, s.status, s.created_at as submission_date, s.id
     FROM suggestions s
     LEFT JOIN student_profiles sp ON s.student_id = sp.id
     LEFT JOIN suggestion_categories sc ON s.category_id = sc.id
     WHERE s.college_id = ?
     ORDER BY s.created_at DESC LIMIT 3)
    ORDER BY submission_date DESC
    LIMIT 6
');
$recentStmt->execute([$collegeId, $collegeId]);
$recentItems = $recentStmt->fetchAll(PDO::FETCH_ASSOC);

// Get escalated/urgent items for dean's attention
$urgentStmt = $pdo->prepare('
    SELECT c.ticket_no as ticket_number, c.act_complained_of as subject, c.status, c.created_at as submission_date, sp.first_name, sp.last_name
    FROM complaints c
    LEFT JOIN student_profiles sp ON c.student_id = sp.id
    WHERE c.college_id = ? AND (c.status = "escalated" OR c.created_at < DATE_SUB(NOW(), INTERVAL 48 HOUR))
    ORDER BY c.created_at DESC
    LIMIT 5
');
$urgentStmt->execute([$collegeId]);
$urgentItems = $urgentStmt->fetchAll(PDO::FETCH_ASSOC);

// Function to format time difference
function getTimeAgo($datetime) {
    $now = new DateTime();
    $then = new DateTime($datetime);
    $diff = $now->diff($then);
    
    if ($diff->days > 0) {
        return $diff->days . ' day' . ($diff->days > 1 ? 's' : '') . ' ago';
    }
    if ($diff->h > 0) {
        return $diff->h . ' hr' . ($diff->h > 1 ? 's' : '') . ' ago';
    }
    if ($diff->i > 0) {
        return $diff->i . ' min' . ($diff->i > 1 ? 's' : '') . ' ago';
    }
    return 'Just now';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Dean Dashboard - VOICE</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
}

body {
    background: #f9fafb;
}

/* ===== MAIN CONTENT ===== */
.main {
    margin-left: 260px;
    margin-top: 61px;
    padding: 25px;
    min-height: calc(100vh - 61px);
    overflow-y: auto;
}

/* ===== WELCOME BANNER ===== */
.welcome-banner {
    background: #6d28d9;
    border-radius: 16px;
    padding: 30px;
    color: white;
    margin-bottom: 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 4px 15px rgba(109, 40, 217, 0.2);
}

.welcome-text h1 {
    font-size: 24px;
    font-weight: 600;
    margin-bottom: 5px;
}

.welcome-text p {
    font-size: 14px;
    opacity: 0.9;
}

.date-badge {
    background: rgba(255, 255, 255, 0.2);
    padding: 8px 16px;
    border-radius: 30px;
    font-size: 13px;
    font-weight: 500;
    backdrop-filter: blur(5px);
    display: flex;
    align-items: center;
    gap: 8px;
}

/* ===== METRICS GRID ===== */
.metrics-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.metric-card {
    background: #fff;
    padding: 20px;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    box-shadow: 0 2px 10px rgba(0,0,0,0.02);
    display: flex;
    align-items: center;
    gap: 20px;
    transition: transform 0.2s ease;
}

.metric-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

.metric-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 28px;
}

.icon-blue { background: #eff6ff; color: #3b82f6; }
.icon-yellow { background: #fef3c7; color: #d97706; }
.icon-green { background: #dcfce7; color: #16a34a; }
.icon-red { background: #fee2e2; color: #dc2626; }

.metric-info h4 {
    color: #6b7280;
    font-size: 13px;
    font-weight: 500;
    text-transform: uppercase;
    margin-bottom: 5px;
}

.metric-info .value {
    font-size: 24px;
    font-weight: 700;
    color: #1f2937;
}

/* ===== DASHBOARD SPLIT GRID ===== */
.dashboard-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 20px;
}

/* Cards Shared Styles */
.dash-card {
    background: #fff;
    padding: 25px;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    box-shadow: 0 2px 10px rgba(0,0,0,0.02);
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.card-header h3 {
    font-size: 16px;
    color: #1f2937;
    font-weight: 600;
}

.view-all {
    color: #6d28d9;
    font-size: 13px;
    text-decoration: none;
    font-weight: 500;
}

.view-all:hover { text-decoration: underline; }

/* ===== RECENT SUBMISSIONS TABLE ===== */
table { width: 100%; border-collapse: collapse; }
th { text-align: left; font-size: 12px; color: #888; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; font-weight: 600; text-transform: uppercase; }
td { padding: 15px 0; font-size: 14px; color: #444; border-bottom: 1px solid #f9f9f9; vertical-align: middle; }
.type-complaint { color: #dc2626; font-weight: 500; background: #fee2e2; padding: 4px 8px; border-radius: 6px; font-size: 12px;}
.type-suggestion { color: #16a34a; font-weight: 500; background: #dcfce7; padding: 4px 8px; border-radius: 6px; font-size: 12px;}

/* ===== URGENT/ESCALATED LIST ===== */
.urgent-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.urgent-item {
    border-left: 4px solid #ef4444;
    background: #fafafa;
    padding: 15px;
    border-radius: 0 8px 8px 0;
    transition: 0.2s;
    cursor: pointer;
}

.urgent-item:hover { background: #f3f4f6; }

.urgent-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
}

.urgent-title {
    font-size: 14px;
    font-weight: 600;
    color: #1f2937;
}

.urgent-time {
    font-size: 12px;
    color: #9ca3af;
}

.urgent-desc {
    font-size: 13px;
    color: #6b7280;
    line-height: 1.4;
    display: -webkit-box;
    line-clamp: 2;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

@media (max-width: 1024px) {
    .dashboard-grid { grid-template-columns: 1fr; }
}

@media (max-width: 768px) {
    .welcome-banner { flex-direction: column; text-align: center; gap: 15px; }
}
</style>
</head>

<body>

<!-- TOPBAR -->
<?php include 'dean_topbar.php'; ?>

<!-- SIDEBAR -->
<?php include 'dean_sidebar.php'; ?>

<!-- MAIN CONTENT -->
<div class="main">

    <!-- Welcome Banner -->
    <div class="welcome-banner">
        <div class="welcome-text">
            <h1>Welcome back, Dean!</h1>
            <p>Here's what is happening in <?php echo htmlspecialchars($collegeName); ?> today.</p>
        </div>
        <div class="date-badge">
            <i class='bx bx-calendar'></i>
            <span id="currentDate"><?php echo date('l, F j, Y'); ?></span>
        </div>
    </div>

    <!-- Quick Action Metrics -->
    <div class="metrics-grid">
        <div class="metric-card">
            <div class="metric-icon icon-blue"><i class='bx bx-message-square-detail'></i></div>
            <div class="metric-info">
                <h4>New Submissions</h4>
                <div class="value"><?php echo $metrics['new']; ?></div>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-icon icon-yellow"><i class='bx bx-time-five'></i></div>
            <div class="metric-info">
                <h4>In Progress</h4>
                <div class="value"><?php echo $metrics['in_progress']; ?></div>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-icon icon-green"><i class='bx bx-check-circle'></i></div>
            <div class="metric-info">
                <h4>Resolved (Month)</h4>
                <div class="value"><?php echo $metrics['resolved_month']; ?></div>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-icon icon-red"><i class='bx bx-error-alt'></i></div>
            <div class="metric-info">
                <h4>Escalated to Dean</h4>
                <div class="value"><?php echo $metrics['escalated']; ?></div>
            </div>
        </div>
    </div>

    <!-- Main Content Split -->
    <div class="dashboard-grid">
        
        <!-- Left Column: Recent Activity -->
        <div class="dash-card">
            <div class="card-header">
                <h3>Recent Submissions</h3>
                <a href="dean_reports.php" class="view-all">View All</a>
            </div>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Ticket ID</th>
                            <th>Type</th>
                            <th>Subject</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentItems)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: #aaa;">No recent submissions</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($recentItems as $item): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($item['ticket_number']); ?></strong></td>
                                <td><span class="type-<?php echo strtolower($item['type']); ?>"><?php echo ucfirst($item['type']); ?></span></td>
                                <td><?php echo htmlspecialchars($item['category'] ?? 'No subject'); ?></td>
                                <td><?php echo date('M d, Y', strtotime($item['submission_date'])); ?></td>
                                <td><span style="color:<?php echo $item['status'] === 'resolved' ? '#16a34a' : ($item['status'] === 'new' ? '#3b82f6' : '#d97706'); ?>; font-size:13px; font-weight:500;">
                                    <?php echo ucfirst(str_replace('_', ' ', $item['status'])); ?>
                                </span></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right Column: Escalated/Action Required -->
        <div class="dash-card">
            <div class="card-header">
                <h3>Needs Your Attention</h3>
                <i class='bx bx-bell' style="color:#ef4444; font-size: 20px;"></i>
            </div>
            
            <div class="urgent-list">
                <?php if (empty($urgentItems)): ?>
                <div style="text-align: center; color: #aaa; padding: 20px;">
                    No urgent items at this time
                </div>
                <?php else: ?>
                    <?php foreach ($urgentItems as $index => $item): ?>
                    <div class="urgent-item" style="border-left-color: <?php echo $index === 0 ? '#ef4444' : ($index === 1 ? '#f59e0b' : '#3b82f6'); ?>;">
                        <div class="urgent-header">
                            <span class="urgent-title"><?php echo htmlspecialchars($item['ticket_number']); ?> - <?php echo htmlspecialchars(substr($item['subject'], 0, 40)); ?></span>
                            <span class="urgent-time"><?php echo getTimeAgo($item['submission_date']); ?></span>
                        </div>
                        <p class="urgent-desc">
                            <?php echo htmlspecialchars($item['first_name'] . ' ' . $item['last_name']) ?: 'Anonymous Student'; ?> 
                            reported <?php echo htmlspecialchars($item['subject']); ?>
                        </p>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

    </div>

</div>

</body>
</html>