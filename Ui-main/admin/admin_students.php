<?php
session_start();
require_once __DIR__ . '/../db_connection.php';

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$message = '';
$messageType = '';
$lastAction = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['student_action'])) {
    $action = (string)($_POST['student_action'] ?? '');
    $lastAction = $action;
    $studentDbId = (int)($_POST['student_db_id'] ?? 0);
    $token = (string)($_POST['csrf_token'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $message = 'Invalid request token. Please refresh and try again.';
        $messageType = 'error';
    } elseif (!in_array($action, ['approve', 'reject', 'set_pending'], true) || $studentDbId <= 0) {
        $message = 'Invalid student action request.';
        $messageType = 'error';
    } else {
        try {
            $newStatus = 'active';
            $requiredStatus = 'pending';

            if ($action === 'reject') {
                $newStatus = 'inactive';
            } elseif ($action === 'set_pending') {
                $newStatus = 'pending';
                $requiredStatus = (string)($_POST['current_status'] ?? '');
                if (!in_array($requiredStatus, ['active', 'inactive'], true)) {
                    $message = 'Invalid undo request.';
                    $messageType = 'error';
                }
            }

            if ($message !== '') {
                throw new RuntimeException('Invalid status transition');
            }

            $stmt = $pdo->prepare(
                 'UPDATE student_profiles
                  SET status = :new_status
                  WHERE id = :id AND status = :required_status'
            );

            $stmt->execute([
                ':new_status' => $newStatus,
                ':id' => $studentDbId,
                ':required_status' => $requiredStatus,
            ]);

            if ($stmt->rowCount() > 0) {
                if ($action === 'approve') {
                    $message = 'Student account approved successfully.';
                } elseif ($action === 'reject') {
                    $message = 'Student account set to inactive successfully.';
                } else {
                    $message = 'Student account moved back to pending.';
                }
                $messageType = 'success';
            } else {
                $message = 'No account was updated. It may have already been processed.';
                $messageType = 'error';
            }
        } catch (PDOException $e) {
            $message = 'Failed to update student account status.';
            $messageType = 'error';
        } catch (RuntimeException $e) {
            // Validation already set user-facing message.
        }
    }
}

$activeStudents = [];
$pendingStudents = [];
$historyStudents = [];

try {
    $activeStmt = $pdo->query(
        "SELECT
            sp.id,
            sp.student_number,
            sp.first_name,
            sp.last_name,
            u.email,
            p.code AS program_code,
            p.name AS program_name,
            sp.created_at,
            sp.status
         FROM student_profiles sp
         INNER JOIN users u ON u.id = sp.user_id
         LEFT JOIN programs p ON p.id = sp.program_id
         WHERE u.role = 'student' AND sp.status = 'active'
         ORDER BY sp.created_at DESC"
    );
    $activeStudents = $activeStmt->fetchAll();

    $pendingStmt = $pdo->query(
        "SELECT
            sp.id,
            sp.student_number,
            sp.first_name,
            sp.last_name,
            u.email,
            p.code AS program_code,
            p.name AS program_name,
            sp.created_at
         FROM student_profiles sp
         INNER JOIN users u ON u.id = sp.user_id
         LEFT JOIN programs p ON p.id = sp.program_id
         WHERE u.role = 'student' AND sp.status = 'pending'
         ORDER BY sp.created_at DESC"
    );
    $pendingStudents = $pendingStmt->fetchAll();

    $historyStmt = $pdo->query(
        "SELECT
            sp.id,
            sp.student_number,
            sp.first_name,
            sp.last_name,
            u.email,
            p.code AS program_code,
            p.name AS program_name,
            sp.created_at,
            sp.status
         FROM student_profiles sp
         INNER JOIN users u ON u.id = sp.user_id
         LEFT JOIN programs p ON p.id = sp.program_id
         WHERE u.role = 'student' AND sp.status IN ('active', 'inactive')
         ORDER BY sp.created_at DESC"
    );
    $historyStudents = $historyStmt->fetchAll();
} catch (PDOException $e) {
    if ($message === '') {
        $message = 'Student profiles are not available. Please verify your database setup.';
        $messageType = 'error';
    }
}

$pendingCount = count($pendingStudents);
$historyCount = count($historyStudents);
$activeTab = (string)($_GET['tab'] ?? 'active-list');
if (!in_array($activeTab, ['active-list', 'pending-list', 'history-list'], true)) {
    $activeTab = 'active-list';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $message !== '') {
    $activeTab = $lastAction === 'set_pending' ? 'history-list' : 'pending-list';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>VOICE - Students Management</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
}

body {
    background: #f4f6fb;
}

/* ===== MAIN CONTENT ===== */
.main {
    margin-left: 260px;
    margin-top: 61px;
    padding: 25px;
    min-height: calc(100vh - 61px);
    overflow-y: auto;
}

.dashboard-container {
    max-width: 1200px;
    margin: 0 auto;
    width: 100%;
}

/* ===== PAGE HEADER ===== */
.page-header {
    margin-bottom: 20px;
}

.page-header h2 {
    font-size: 24px;
    font-weight: 600;
    color: #333;
}

/* ===== TABS ===== */
.tabs-container {
    display: flex;
    gap: 30px;
    border-bottom: 2px solid #e5e7eb;
    margin-bottom: 25px;
}

.tab-btn {
    background: none;
    border: none;
    padding: 10px 5px;
    font-size: 15px;
    font-weight: 600;
    color: #6b7280;
    cursor: pointer;
    border-bottom: 3px solid transparent;
    transition: 0.3s;
    display: flex;
    align-items: center;
    gap: 8px;
}

.tab-btn.active {
    color: #4F8CFF;
    border-bottom-color: #4F8CFF;
}

.pending-count {
    background: #ef4444;
    color: white;
    font-size: 11px;
    padding: 2px 7px;
    border-radius: 10px;
}

.tab-content { display: none; }
.tab-content.active { display: block; animation: fadeIn 0.3s ease; }

@keyframes fadeIn {
    from { opacity: 0; }
    to   { opacity: 1; }
}

/* ===== CONTROLS & TABLE ===== */
.controls-card {
    background: #fff;
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.02);
}

.search-box {
    display: flex;
    align-items: center;
    background: #f4f6fb;
    padding: 8px 15px;
    border-radius: 8px;
    border: 1px solid #e5e7eb;
    width: 300px;
}

.search-box i { color: #888; font-size: 18px; }
.search-box input { border: none; background: transparent; outline: none; margin-left: 10px; width: 100%; font-size: 13px; }

.table-card {
    background: #fff;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.02);
    overflow-x: auto;
}

table { width: 100%; border-collapse: collapse; min-width: 900px; }
th { text-align: left; color: #888; font-size: 13px; padding: 15px; border-bottom: 1px solid #eee; font-weight: 500; }
td { padding: 15px; font-size: 13px; border-bottom: 1px solid #f9f9f9; vertical-align: middle; }
tbody tr { transition: background 0.2s; }
tbody tr:hover { background-color: #fcfcfc; }

/* Student Profile Cell */
.student-cell { display: flex; align-items: center; gap: 10px; }
.student-cell img { width: 35px; height: 35px; border-radius: 50%; object-fit: cover; }
.student-info { display: flex; flex-direction: column; }
.student-name { font-weight: 600; color: #333; }
.student-email { font-size: 11px; color: #888; }

/* Badges & Buttons */
.badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
.bg-active { background: #d1fae5; color: #059669; }
.bg-rejected { background: #fee2e2; color: #b91c1c; }

.action-btns { display: flex; gap: 8px; }
.btn-action {
    padding: 8px 14px;
    border-radius: 6px;
    border: none;
    font-size: 12px;
    font-weight: 500;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 5px;
    color: white;
    transition: 0.2s;
}

.btn-approve { background: #10b981; }
.btn-approve:hover { background: #059669; }
.btn-reject  { background: #ef4444; }
.btn-reject:hover  { background: #dc2626; }
.btn-edit    { background: #f59e0b; padding: 8px; }
.btn-edit:hover   { background: #d97706; }
.btn-delete  { background: #6b7280; padding: 8px; }
.btn-delete:hover { background: #4b5563; }

/* ===== MODAL ===== */
.modal-overlay {
    position: fixed;
    top: 0; left: 0; width: 100%; height: 100%;
    background: rgba(0,0,0,0.5);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.modal-content {
    background: #fff;
    padding: 30px;
    border-radius: 12px;
    width: 450px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    animation: fadeIn 0.3s ease;
}

.modal-content h3 { font-size: 18px; color: #333; margin-bottom: 20px; }

.form-group { margin-bottom: 15px; }
.form-group label { display: block; font-size: 13px; color: #555; margin-bottom: 5px; font-weight: 500; }
.form-group input {
    width: 100%; padding: 10px 15px;
    border: 1px solid #ddd; border-radius: 8px;
    font-size: 13px; color: #333; outline: none; transition: 0.2s;
}
.form-group input:focus { border-color: #4F8CFF; }

.modal-footer { display: flex; gap: 10px; margin-top: 20px; }
.modal-footer .btn-action { flex: 1; justify-content: center; }

.flash-msg {
    margin-bottom: 15px;
    padding: 11px 13px;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 500;
}

.flash-msg.success {
    background: #e8f9f0;
    border: 1px solid #b7ebce;
    color: #1f7a45;
}

.flash-msg.error {
    background: #fff1f1;
    border: 1px solid #ffd1d1;
    color: #b42318;
}
</style>
</head>

<body>

<!-- TOPBAR (fixed, full width) -->
<?php include 'admin_topbar.php'; ?>

<!-- SIDEBAR (fixed, below topbar) -->
<?php include 'admin_sidebar.php'; ?>

<!-- MAIN CONTENT -->
<div class="main">
    <div class="dashboard-container">

        <div class="page-header">
            <h2>Students Management</h2>
        </div>

        <?php if ($message !== ''): ?>
            <div class="flash-msg <?php echo e($messageType); ?>"><?php echo e($message); ?></div>
        <?php endif; ?>

        <div class="tabs-container">
            <button class="tab-btn <?php echo $activeTab === 'active-list' ? 'active' : ''; ?>" onclick="openTab(event, 'active-list')">Active Students</button>
            <button class="tab-btn <?php echo $activeTab === 'pending-list' ? 'active' : ''; ?>" onclick="openTab(event, 'pending-list')">
                Pending Approvals <span class="pending-count"><?php echo $pendingCount; ?></span>
            </button>
            <button class="tab-btn <?php echo $activeTab === 'history-list' ? 'active' : ''; ?>" onclick="openTab(event, 'history-list')">
                Approval History <span class="pending-count" style="background:#6b7280;"><?php echo $historyCount; ?></span>
            </button>
        </div>

        <!-- ACTIVE STUDENTS TAB -->
        <div id="active-list" class="tab-content <?php echo $activeTab === 'active-list' ? 'active' : ''; ?>" style="<?php echo $activeTab === 'active-list' ? 'display:block;' : 'display:none;'; ?>">
            <div class="controls-card">
                <div class="search-box">
                    <i class='bx bx-search'></i>
                    <input type="text" placeholder="Search ID, Name or Program...">
                </div>
                <button class="btn-action" style="background: #4F8CFF;" onclick="document.getElementById('addModal').style.display='flex'">
                    <i class='bx bx-user-plus'></i> Add New Student
                </button>
            </div>

            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Student Name</th>
                            <th>College / Program</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($activeStudents) === 0): ?>
                            <tr>
                                <td colspan="5">No approved student accounts yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($activeStudents as $student): ?>
                                <tr>
                                    <td><strong><?php echo e((string)$student['student_number']); ?></strong></td>
                                    <td>
                                        <div class="student-cell">
                                            <img src="https://ui-avatars.com/api/?name=<?php echo rawurlencode(trim($student['first_name'] . ' ' . $student['last_name'])); ?>&background=4F8CFF&color=ffffff" alt="Student Avatar">
                                            <div class="student-info">
                                                <span class="student-name"><?php echo e(trim($student['first_name'] . ' ' . $student['last_name'])); ?></span>
                                                <span class="student-email"><?php echo e((string)$student['email']); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo e((string)($student['program_code'] ?? 'N/A')); ?></td>
                                    <td><span class="badge bg-active">Active</span></td>
                                    <td>
                                        <div class="action-btns">
                                            <button class="btn-action btn-edit" type="button" title="Edit (coming soon)"><i class='bx bx-edit-alt'></i></button>
                                            <button class="btn-action btn-delete" type="button" title="Archive (coming soon)"><i class='bx bx-trash'></i></button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- PENDING APPROVALS TAB -->
        <div id="pending-list" class="tab-content <?php echo $activeTab === 'pending-list' ? 'active' : ''; ?>" style="<?php echo $activeTab === 'pending-list' ? 'display:block;' : 'display:none;'; ?>">
            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>Date Applied</th>
                            <th>Student Profile</th>
                            <th>College</th>
                            <th>Verification Doc</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($pendingStudents) === 0): ?>
                            <tr>
                                <td colspan="5">No pending approvals at the moment.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($pendingStudents as $student): ?>
                                <tr>
                                    <td><?php echo e(date('M d, Y', strtotime((string)$student['created_at']))); ?></td>
                                    <td>
                                        <div class="student-cell">
                                            <img src="https://ui-avatars.com/api/?name=<?php echo rawurlencode(trim($student['first_name'] . ' ' . $student['last_name'])); ?>&background=random" alt="Student Avatar">
                                            <div class="student-info">
                                                <span class="student-name"><?php echo e(trim($student['first_name'] . ' ' . $student['last_name'])); ?></span>
                                                <span class="student-email"><?php echo e((string)$student['email']); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo e((string)($student['program_code'] ?? 'N/A')); ?></td>
                                    <td>
                                        <span style="color: #6b7280; font-size: 12px;">No document uploaded</span>
                                    </td>
                                    <td>
                                        <div class="action-btns">
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token']); ?>">
                                                <input type="hidden" name="student_db_id" value="<?php echo (int)$student['id']; ?>">
                                                <input type="hidden" name="student_action" value="approve">
                                                <button class="btn-action btn-approve" type="submit">
                                                    <i class='bx bx-check'></i> Approve
                                                </button>
                                            </form>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token']); ?>">
                                                <input type="hidden" name="student_db_id" value="<?php echo (int)$student['id']; ?>">
                                                <input type="hidden" name="student_action" value="reject">
                                                <button class="btn-action btn-reject" type="submit">
                                                    <i class='bx bx-x'></i> Reject
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- APPROVAL HISTORY TAB -->
        <div id="history-list" class="tab-content <?php echo $activeTab === 'history-list' ? 'active' : ''; ?>" style="<?php echo $activeTab === 'history-list' ? 'display:block;' : 'display:none;'; ?>">
            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>Date Registered</th>
                            <th>Student</th>
                            <th>Program</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($historyStudents) === 0): ?>
                            <tr>
                                <td colspan="5">No active/inactive history yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($historyStudents as $student): ?>
                                <?php
                                    $status = (string)$student['status'];
                                    $badgeClass = $status === 'active' ? 'bg-active' : 'bg-rejected';
                                    $statusLabel = $status === 'active' ? 'Approved' : 'Inactive';
                                ?>
                                <tr>
                                    <td><?php echo e(date('M d, Y', strtotime((string)$student['created_at']))); ?></td>
                                    <td>
                                        <div class="student-cell">
                                            <img src="https://ui-avatars.com/api/?name=<?php echo rawurlencode(trim($student['first_name'] . ' ' . $student['last_name'])); ?>&background=64748b&color=ffffff" alt="Student Avatar">
                                            <div class="student-info">
                                                <span class="student-name"><?php echo e(trim($student['first_name'] . ' ' . $student['last_name'])); ?></span>
                                                <span class="student-email"><?php echo e((string)$student['email']); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo e((string)($student['program_code'] ?? 'N/A')); ?></td>
                                    <td><span class="badge <?php echo $badgeClass; ?>"><?php echo e($statusLabel); ?></span></td>
                                    <td>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token']); ?>">
                                            <input type="hidden" name="student_db_id" value="<?php echo (int)$student['id']; ?>">
                                            <input type="hidden" name="student_action" value="set_pending">
                                            <input type="hidden" name="current_status" value="<?php echo e($status); ?>">
                                            <button class="btn-action" type="submit" style="background:#6366f1;">
                                                <i class='bx bx-undo'></i> Set Pending
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<!-- ADD STUDENT MODAL -->
<div class="modal-overlay" id="addModal">
    <div class="modal-content">
        <h3>Add New Student</h3>
        <form onsubmit="event.preventDefault(); document.getElementById('addModal').style.display='none';">
            <div class="form-group">
                <label>Student ID</label>
                <input type="text" placeholder="e.g. 2024-01234" required>
            </div>
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" placeholder="e.g. John Smith" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-action btn-delete" onclick="document.getElementById('addModal').style.display='none'">
                    Cancel
                </button>
                <button type="submit" class="btn-action btn-approve" style="background: #4F8CFF;">
                    Save Student
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openTab(evt, tabName) {
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.style.display = 'none';
        tab.classList.remove('active');
    });
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    document.getElementById(tabName).style.display = 'block';
    document.getElementById(tabName).classList.add('active');
    evt.currentTarget.classList.add('active');
}

// Close modal on overlay click
window.onclick = function(event) {
    if (event.target.className === 'modal-overlay') {
        event.target.style.display = 'none';
    }
}
</script>

</body>
</html>