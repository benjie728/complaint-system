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
    
    if (($_SESSION['role'] ?? '') === 'dean') {
        return true;
    }
    
    $stmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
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
$deanProfileStmt = $pdo->prepare('SELECT college_id FROM dean_profiles WHERE user_id = ?');
$deanProfileStmt->execute([$_SESSION['user_id']]);
$deanProfile = $deanProfileStmt->fetch(PDO::FETCH_ASSOC);
$collegeId = $deanProfile['college_id'] ?? null;

if (!$collegeId) {
    $collegeStmt = $pdo->prepare('SELECT id FROM colleges LIMIT 1');
    $collegeStmt->execute();
    $college = $collegeStmt->fetch(PDO::FETCH_ASSOC);
    $collegeId = $college['id'] ?? 1;
}

// Get college information
$collegeStmt = $pdo->prepare('SELECT code, name FROM colleges WHERE id = ?');
$collegeStmt->execute([$collegeId]);
$collegeInfo = $collegeStmt->fetch(PDO::FETCH_ASSOC);
$collegeName = $collegeInfo['name'] ?? 'Unknown College';
$collegeCode = $collegeInfo['code'] ?? 'N/A';

// Handle filter parameters
$timeRange = $_GET['timeRange'] ?? 'month';
$startDate = $_GET['startDate'] ?? '';
$endDate = $_GET['endDate'] ?? '';

// Validate date format (YYYY-MM-DD)
if (!empty($startDate) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
    $startDate = '';
}
if (!empty($endDate) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
    $endDate = '';
}

if ($startDate !== '' && $endDate !== '' && strtotime($startDate) > strtotime($endDate)) {
    $tmp = $startDate;
    $startDate = $endDate;
    $endDate = $tmp;
}

// Determine date range based on timeRange or custom dates
$dateWhere = '';
$dateParams = [];

// If both dates are provided, always prioritize explicit date range filter.
if ($startDate !== '' && $endDate !== '') {
    $dateWhere = ' AND DATE(c.created_at) BETWEEN ? AND ?';
    $dateParams = [$startDate, $endDate];
} else {
    switch ($timeRange) {
        case 'semester':
            $dateWhere = ' AND c.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)';
            break;
        case 'year':
            $dateWhere = ' AND c.created_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)';
            break;
        case 'month':
        default:
            $dateWhere = ' AND c.created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)';
            break;
    }
}

// Get metrics
// Total resolved complaints for college
$sql = 'SELECT COUNT(*) as count FROM complaints c WHERE c.college_id = ? AND c.status = "resolved"' . $dateWhere;
$resolvedStmt = $pdo->prepare($sql);
$resolvedStmt->execute(array_merge([$collegeId], $dateParams));
$totalResolved = $resolvedStmt->fetch(PDO::FETCH_ASSOC)['count'];

// Total complaints for college
$sql = 'SELECT COUNT(*) as count FROM complaints c WHERE c.college_id = ?' . $dateWhere;
$totalComplaintsStmt = $pdo->prepare($sql);
$totalComplaintsStmt->execute(array_merge([$collegeId], $dateParams));
$totalComplaints = $totalComplaintsStmt->fetch(PDO::FETCH_ASSOC)['count'];

// Resolution rate
$resolutionRate = $totalComplaints > 0 ? round(($totalResolved / $totalComplaints) * 100) : 0;

// Average response time (in hours - calculated from created_at to first reply)
$sql = 'SELECT AVG(TIMESTAMPDIFF(HOUR, c.created_at, tr.created_at)) as avg_hours
    FROM complaints c
    LEFT JOIN ticket_replies tr ON c.id = tr.ticket_id AND tr.ticket_type = "complaint"
    WHERE c.college_id = ?' . $dateWhere . ' AND tr.created_at IS NOT NULL';
$avgResponseStmt = $pdo->prepare($sql);
$avgResponseStmt->execute(array_merge([$collegeId], $dateParams));
$avgResponse = $avgResponseStmt->fetch(PDO::FETCH_ASSOC)['avg_hours'] ?? 0;
$avgResponseHours = round($avgResponse);

// Escalated/Flagged items
$sql = 'SELECT COUNT(*) as count FROM complaints c WHERE c.college_id = ? AND c.status = "escalated"' . $dateWhere;
$escalatedStmt = $pdo->prepare($sql);
$escalatedStmt->execute(array_merge([$collegeId], $dateParams));
$escalatedCount = $escalatedStmt->fetch(PDO::FETCH_ASSOC)['count'];

// Total students in college
$studentCountStmt = $pdo->prepare('SELECT COUNT(*) as count FROM student_profiles WHERE college_id = ?');
$studentCountStmt->execute([$collegeId]);
$totalStudents = $studentCountStmt->fetch(PDO::FETCH_ASSOC)['count'];

// Chart data: Complaints and Suggestions by week (last 4 weeks)
$chartDateWhere = '';
$chartDateParams = [];
if ($startDate !== '' && $endDate !== '') {
    $chartDateWhere = ' AND DATE(created_at) BETWEEN ? AND ?';
    $chartDateParams = [$startDate, $endDate];
} else {
    switch ($timeRange) {
        case 'semester':
            $chartDateWhere = ' AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)';
            break;
        case 'year':
            $chartDateWhere = ' AND created_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)';
            break;
        case 'month':
        default:
            $chartDateWhere = ' AND created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)';
            break;
    }
}

$sql = 'SELECT 
        WEEK(created_at) as week_num,
        COUNT(CASE WHEN type = "complaint" THEN 1 END) as complaints,
        COUNT(CASE WHEN type = "suggestion" THEN 1 END) as suggestions
    FROM (
        SELECT created_at, "complaint" as type FROM complaints WHERE college_id = ?' . $chartDateWhere . '
        UNION ALL
        SELECT created_at, "suggestion" as type FROM suggestions WHERE college_id = ?' . $chartDateWhere . '
    ) as submissions
    GROUP BY WEEK(created_at)
    ORDER BY week_num DESC
    LIMIT 4';
$weeklyStmt = $pdo->prepare($sql);
$weeklyStmt->execute(array_merge([$collegeId], $chartDateParams, [$collegeId], $chartDateParams));
$weeklyData = $weeklyStmt->fetchAll(PDO::FETCH_ASSOC);
$weeklyData = array_reverse($weeklyData);

$weekLabels = [];
$complaintCounts = [];
$suggestionCounts = [];
foreach ($weeklyData as $week) {
    $weekLabels[] = 'Week ' . $week['week_num'];
    $complaintCounts[] = $week['complaints'] ?? 0;
    $suggestionCounts[] = $week['suggestions'] ?? 0;
}

// Chart data: Issues by category
$sql = 'SELECT 
        cc.name as category,
        COUNT(c.id) as count
    FROM complaints c
    LEFT JOIN complaint_categories cc ON c.category_id = cc.id
    WHERE c.college_id = ?' . $dateWhere . '
    GROUP BY c.category_id, cc.name
    ORDER BY count DESC
    LIMIT 5';
$categoryStmt = $pdo->prepare($sql);
$categoryStmt->execute(array_merge([$collegeId], $dateParams));
$categoryData = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

$categoryLabels = [];
$categoryCounts = [];
foreach ($categoryData as $cat) {
    $categoryLabels[] = $cat['category'] ?? 'Other';
    $categoryCounts[] = $cat['count'];
}

// Get student enrollees for the college
$studentStmt = $pdo->prepare('
    SELECT 
        u.id,
        sp.first_name,
        sp.last_name,
        u.username as student_id,
        prog.name as program,
        sp.year_level,
        sp.status
    FROM student_profiles sp
    LEFT JOIN users u ON sp.user_id = u.id
    LEFT JOIN programs prog ON sp.program_id = prog.id
    WHERE sp.college_id = ?
    ORDER BY sp.first_name, sp.last_name
    LIMIT 50
');
$studentStmt->execute([$collegeId]);
$students = $studentStmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>College Reports - VOICE</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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

/* ===== PAGE HEADER ===== */
.page-title {
    margin-bottom: 5px;
    color: #333;
    font-weight: 600;
    font-size: 24px;
}

.page-subtitle {
    color: #6b7280;
    font-size: 14px;
    margin-bottom: 25px;
}

/* CONTROLS BAR */
.controls-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    flex-wrap: wrap;
    gap: 15px;
}

.controls-form {
    width: 100%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.filter-group {
    display: flex;
    align-items: center;
    gap: 15px;
}

.filter-group select,
.filter-group input[type="date"] {
    padding: 9px 15px;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    font-size: 13px;
    outline: none;
    background: #fff;
    cursor: pointer;
}

.export-group { display: flex; gap: 10px; margin-left: auto; }

.btn-export {
    padding: 9px 15px;
    background: #fff;
    color: #374151;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    transition: 0.2s;
    display: flex;
    align-items: center;
    gap: 5px;
}

.btn-export:hover { background: #f3f4f6; }
.btn-primary { background: #6d28d9; color: #fff; border: none; }
.btn-primary:hover { background: #5d1fa0; }

.btn-apply-filter {
    padding: 9px 15px;
    background: #6d28d9;
    color: #fff;
    border: none;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    transition: 0.2s;
    display: flex;
    align-items: center;
    gap: 5px;
}

.btn-apply-filter:hover { background: #5d1fa0; }

/* METRICS */
.metrics-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.metric-card {
    background: #fff;
    padding: 20px;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    box-shadow: 0 2px 10px rgba(0,0,0,0.02);
}

.metric-card h4 {
    color: #6b7280;
    font-size: 13px;
    font-weight: 500;
    margin-bottom: 10px;
    text-transform: uppercase;
}

.metric-card .value {
    font-size: 28px;
    font-weight: 600;
    color: #1f2937;
    display: flex;
    align-items: center;
    gap: 10px;
}

.metric-card .trend {
    font-size: 13px;
    font-weight: 500;
    padding: 3px 8px;
    border-radius: 20px;
}

.trend-up   { background: #dcfce7; color: #16a34a; }
.trend-down { background: #fee2e2; color: #dc2626; }

/* CHARTS */
.charts-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 20px;
    margin-bottom: 30px;
}

.chart-card {
    background: #fff;
    padding: 20px;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    box-shadow: 0 2px 10px rgba(0,0,0,0.02);
}

.chart-header {
    margin-bottom: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.chart-header h3 { font-size: 16px; color: #1f2937; font-weight: 600; }

.chart-container {
    position: relative;
    height: 300px;
    width: 100%;
}

/* TABLE */
.data-card {
    background: #fff;
    padding: 25px;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    box-shadow: 0 2px 10px rgba(0,0,0,0.02);
    overflow-x: auto;
    margin-bottom: 30px;
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.card-header h3 { font-size: 16px; color: #333; font-weight: 600; }

.search-box {
    display: flex;
    align-items: center;
    background: #f9fafb;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    padding: 8px 15px;
    width: 250px;
}

.search-box i { color: #888; margin-right: 10px; }
.search-box input { border: none; background: transparent; outline: none; width: 100%; font-size: 13px; }

table { width: 100%; border-collapse: collapse; min-width: 800px; }

th {
    text-align: left;
    font-size: 12px;
    color: #888;
    padding: 15px 10px;
    border-bottom: 2px solid #f0f0f0;
    font-weight: 600;
    text-transform: uppercase;
}

td {
    padding: 15px 10px;
    font-size: 14px;
    color: #444;
    border-bottom: 1px solid #f9f9f9;
    vertical-align: middle;
}

tr:hover td { background: #f9fafb; }

.status-active {
    background: #dcfce7; color: #16a34a;
    padding: 5px 10px; border-radius: 6px;
    font-size: 12px; font-weight: 500;
}

.status-inactive {
    background: #fee2e2; color: #dc2626;
    padding: 5px 10px; border-radius: 6px;
    font-size: 12px; font-weight: 500;
}

@media (max-width: 900px) {
    .charts-grid { grid-template-columns: 1fr; }
}
</style>
</head>

<body>

<!-- TOPBAR (fixed, full width) -->
<?php include 'dean_topbar.php'; ?>

<!-- SIDEBAR (fixed, below topbar) -->
<?php include 'dean_sidebar.php'; ?>

<!-- MAIN CONTENT -->
<div class="main">

    <h2 class="page-title">Analytics & Reports</h2>
    <p class="page-subtitle"><?php echo htmlspecialchars($collegeName); ?> (<?php echo htmlspecialchars($collegeCode); ?>) Performance Overview</p>

    <div class="controls-bar">
        <form method="GET" class="controls-form" id="filterForm">
            <div class="filter-group">
                <select name="timeRange" id="timeRange" onchange="updateCharts()">
                    <option value="month" <?php echo $timeRange === 'month' ? 'selected' : ''; ?>>This Month</option>
                    <option value="semester" <?php echo $timeRange === 'semester' ? 'selected' : ''; ?>>This Semester</option>
                    <option value="year" <?php echo $timeRange === 'year' ? 'selected' : ''; ?>>Academic Year</option>
                    <option value="custom" <?php echo $timeRange === 'custom' ? 'selected' : ''; ?>>Custom</option>
                </select>
                <input type="date" name="startDate" title="Start Date" value="<?php echo htmlspecialchars($startDate); ?>">
                <span style="color:#888;">to</span>
                <input type="date" name="endDate" title="End Date" value="<?php echo htmlspecialchars($endDate); ?>">
                <button type="submit" class="btn-apply-filter"><i class='bx bx-filter-alt'></i> Apply Filter</button>
            </div>
            <div class="export-group">
                <button type="button" class="btn-export"><i class='bx bx-spreadsheet'></i> Excel</button>
                <button type="button" class="btn-export btn-primary" onclick="window.print()"><i class='bx bx-printer'></i> Print / PDF</button>
            </div>
        </form>
    </div>

    <div class="metrics-grid">
        <div class="metric-card">
            <h4>Resolution Rate</h4>
            <div class="value"><?php echo $resolutionRate; ?>% <span class="trend trend-up"><i class='bx bx-trending-up'></i> +5%</span></div>
        </div>
        <div class="metric-card">
            <h4>Avg. Response Time</h4>
            <div class="value"><?php echo $avgResponseHours; ?> hrs <span class="trend trend-up"><i class='bx bx-trending-down'></i> -2h</span></div>
        </div>
        <div class="metric-card">
            <h4>Total Flagged/Escalated</h4>
            <div class="value"><?php echo $escalatedCount; ?> <span class="trend trend-down"><i class='bx bx-trending-up'></i> +1</span></div>
        </div>
        <div class="metric-card">
            <h4>Registered Students</h4>
            <div class="value"><?php echo number_format($totalStudents); ?></div>
        </div>
    </div>

    <div class="charts-grid">
        <div class="chart-card">
            <div class="chart-header">
                <h3>Submissions Overview (Complaints vs Suggestions)</h3>
            </div>
            <div class="chart-container">
                <canvas id="barChart"></canvas>
            </div>
        </div>
        <div class="chart-card">
            <div class="chart-header">
                <h3>Issues by Category</h3>
            </div>
            <div class="chart-container">
                <canvas id="doughnutChart"></canvas>
            </div>
        </div>
    </div>

    <div class="data-card">
        <div class="card-header">
            <h3><?php echo htmlspecialchars($collegeName); ?> Enrollees Directory</h3>
            <div class="search-box">
                <i class='bx bx-search'></i>
                <input type="text" placeholder="Search by ID or Name...">
            </div>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Student ID</th>
                    <th>Full Name</th>
                    <th>Program</th>
                    <th>Year Level</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($students)): ?>
                <tr>
                    <td colspan="5" style="text-align: center; color: #aaa;">No students found</td>
                </tr>
                <?php else: ?>
                    <?php foreach ($students as $student): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($student['student_id'] ?? 'N/A'); ?></strong></td>
                        <td><?php echo htmlspecialchars(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')); ?></td>
                        <td><?php echo htmlspecialchars($student['program'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($student['year_level'] ?? 'N/A'); ?></td>
                        <td><span class="status-<?php echo strtolower($student['status'] ?? 'active'); ?>"><?php echo ucfirst($student['status'] ?? 'active'); ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<script>
const barCtx = document.getElementById('barChart').getContext('2d');
const doughnutCtx = document.getElementById('doughnutChart').getContext('2d');

new Chart(barCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($weekLabels); ?>,
        datasets: [
            { label: 'Complaints',  data: <?php echo json_encode($complaintCounts); ?>, backgroundColor: '#ef4444', borderRadius: 4 },
            { label: 'Suggestions', data: <?php echo json_encode($suggestionCounts); ?>,    backgroundColor: '#10b981', borderRadius: 4 }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } },
        scales: { y: { beginAtZero: true } }
    }
});

new Chart(doughnutCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode($categoryLabels); ?>,
        datasets: [{
            data: <?php echo json_encode($categoryCounts); ?>,
            backgroundColor: ['#4F8CFF', '#f59e0b', '#ef4444', '#8b5cf6', '#9ca3af'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } },
        cutout: '70%'
    }
});

function updateCharts() {
    var timeRange = document.getElementById('timeRange').value;
    var startDate = document.querySelector('input[name="startDate"]').value;
    var endDate = document.querySelector('input[name="endDate"]').value;
    
    if (timeRange === 'custom' && (!startDate || !endDate)) {
        alert('Please select both start and end dates for custom range');
        return;
    }
    
    document.getElementById('filterForm').submit();
}

// Handle timeRange change to reset custom dates
document.getElementById('timeRange').addEventListener('change', function() {
    if (this.value !== 'custom') {
        document.querySelector('input[name="startDate"]').value = '';
        document.querySelector('input[name="endDate"]').value = '';
        // Auto-submit for preset ranges
        setTimeout(() => { document.getElementById('filterForm').submit(); }, 100);
    }
});
</script>

</body>
</html>