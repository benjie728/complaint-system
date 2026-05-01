<?php
session_start();
require_once __DIR__ . '/../db_connection.php';

function require_admin_session(PDO $pdo): void
{
    $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
    $sessionRole = strtolower(trim((string)($_SESSION['role'] ?? '')));

    if ($userId <= 0) {
        header('Location: ../login.php?error=' . urlencode('Please log in as admin.'));
        exit;
    }

    if ($sessionRole === 'admin') {
        return;
    }

    try {
        $stmt = $pdo->prepare('SELECT role FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();
        $dbRole = strtolower(trim((string)($row['role'] ?? '')));

        if ($dbRole === 'admin') {
            $_SESSION['role'] = 'admin';
            return;
        }
    } catch (PDOException $e) {
    }

    header('Location: ../login.php?error=' . urlencode('Please log in as admin.'));
    exit;
}

require_admin_session($pdo);

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function suggestion_status_badge(string $status): string
{
    if ($status === 'approved' || $status === 'implemented') {
        return 'status-approved';
    }
    if ($status === 'rejected' || $status === 'declined') {
        return 'status-rejected';
    }
    if ($status === 'under_review') {
        return 'status-review';
    }

    return 'status-new';
}

$flashMessage = '';
$flashType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'update_suggestion_status') {
    $token = (string)($_POST['csrf_token'] ?? '');
    $suggestionId = (int)($_POST['suggestion_id'] ?? 0);
    $status = trim((string)($_POST['status'] ?? ''));
    $remarks = trim((string)($_POST['remarks'] ?? ''));

    $allowedStatuses = ['new', 'under_review', 'approved', 'implemented', 'declined', 'rejected'];

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $flashMessage = 'Invalid request token.';
        $flashType = 'error';
    } elseif ($suggestionId <= 0 || !in_array($status, $allowedStatuses, true)) {
        $flashMessage = 'Invalid update request.';
        $flashType = 'error';
    } else {
        try {
            $verifyStmt = $pdo->prepare(
                'SELECT s.id, s.ticket_no, sp.user_id AS student_user_id
                 FROM suggestions s
                 LEFT JOIN student_profiles sp ON sp.id = s.student_id
                 WHERE s.id = :id
                 LIMIT 1'
            );
            $verifyStmt->execute([':id' => $suggestionId]);
            $row = $verifyStmt->fetch();

            if (!$row) {
                $flashMessage = 'Suggestion not found.';
                $flashType = 'error';
            } else {
                $updateStmt = $pdo->prepare(
                    'UPDATE suggestions
                     SET status = :status
                     WHERE id = :id'
                );
                $updateStmt->execute([
                    ':status' => $status,
                    ':id' => $suggestionId,
                ]);

                if ($remarks !== '') {
                    $replyStmt = $pdo->prepare(
                        'INSERT INTO ticket_replies (ticket_type, ticket_id, sender_id, sender_role, message, is_read)
                         VALUES (:ticket_type, :ticket_id, :sender_id, :sender_role, :message, :is_read)'
                    );
                    $replyStmt->execute([
                        ':ticket_type' => 'suggestion',
                        ':ticket_id' => $suggestionId,
                        ':sender_id' => (int)$_SESSION['user_id'],
                        ':sender_role' => 'admin',
                        ':message' => $remarks,
                        ':is_read' => 0,
                    ]);
                }

                $studentUserId = (int)($row['student_user_id'] ?? 0);
                if ($studentUserId > 0) {
                    $notifStmt = $pdo->prepare(
                        'INSERT INTO notifications (user_id, type, message, ticket_type, ticket_id, is_read)
                         VALUES (:user_id, :type, :message, :ticket_type, :ticket_id, :is_read)'
                    );
                    $notifStmt->execute([
                        ':user_id' => $studentUserId,
                        ':type' => 'suggestion_update',
                        ':message' => 'Your suggestion ' . (string)$row['ticket_no'] . ' is now ' . strtoupper(str_replace('_', ' ', $status)) . '.',
                        ':ticket_type' => 'suggestion',
                        ':ticket_id' => $suggestionId,
                        ':is_read' => 0,
                    ]);
                }

                $flashMessage = 'Suggestion updated successfully.';
                $flashType = 'success';
            }
        } catch (PDOException $e) {
            $flashMessage = 'Unable to update suggestion.';
            $flashType = 'error';
        }
    }
}

$q = trim((string)($_GET['q'] ?? ''));
$date = trim((string)($_GET['date'] ?? ''));
$college = (int)($_GET['college'] ?? 0);
$status = trim((string)($_GET['status'] ?? ''));

$colleges = [];
$suggestions = [];

try {
    $collegeStmt = $pdo->query('SELECT id, code, name FROM colleges ORDER BY name ASC');
    $colleges = $collegeStmt->fetchAll();

    $sql =
        "SELECT
            s.id,
            s.ticket_no,
            s.created_at,
            s.subject,
            s.description,
            s.attachment,
            s.status,
            s.is_anonymous,
            COALESCE(sc.name, 'Uncategorized') AS category_name,
            COALESCE(col.code, col.name, 'N/A') AS college_code,
            sp.first_name,
            sp.last_name
         FROM suggestions s
         LEFT JOIN suggestion_categories sc ON sc.id = s.category_id
         LEFT JOIN colleges col ON col.id = s.college_id
         LEFT JOIN student_profiles sp ON sp.id = s.student_id
         WHERE 1=1";

    $params = [];

    if ($q !== '') {
        $sql .= ' AND (s.ticket_no LIKE :q OR s.subject LIKE :q OR s.description LIKE :q OR CONCAT(COALESCE(sp.first_name,\'\'), \" \", COALESCE(sp.last_name,\'\')) LIKE :q)';
        $params[':q'] = '%' . $q . '%';
    }

    if ($date !== '') {
        $sql .= ' AND DATE(s.created_at) = :date_submitted';
        $params[':date_submitted'] = $date;
    }

    if ($college > 0) {
        $sql .= ' AND s.college_id = :college_id';
        $params[':college_id'] = $college;
    }

    if ($status !== '') {
        $sql .= ' AND s.status = :status';
        $params[':status'] = $status;
    }

    $sql .= ' ORDER BY s.created_at DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $suggestions = $stmt->fetchAll();
} catch (PDOException $e) {
    if ($flashMessage === '') {
        $flashMessage = 'Unable to load suggestions right now.';
        $flashType = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>VOICE - Suggestions</title>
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

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.page-header h2 {
    font-size: 24px;
    font-weight: 600;
    color: #333;
}

.flash {
    border-radius: 10px;
    padding: 12px 14px;
    margin-bottom: 18px;
    font-size: 13px;
}

.flash-success {
    background: #ecfdf5;
    border: 1px solid #86efac;
    color: #166534;
}

.flash-error {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #991b1b;
}

.details-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.03);
    padding: 18px;
    margin-bottom: 18px;
}

.details-card h3 {
    font-size: 16px;
    margin-bottom: 8px;
    color: #111827;
}

.details-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 8px 16px;
    margin-bottom: 8px;
    font-size: 13px;
}

.details-description {
    font-size: 13px;
    color: #374151;
    margin-top: 8px;
    white-space: pre-wrap;
}

.details-modal {
    position: fixed;
    inset: 0;
    background: rgba(17, 24, 39, 0.45);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 1200;
    padding: 16px;
}

.details-modal.show {
    display: flex;
}

.details-modal-card {
    width: min(760px, 100%);
    background: #fff;
    border-radius: 14px;
    box-shadow: 0 20px 45px rgba(0, 0, 0, 0.2);
    max-height: 90vh;
    overflow: auto;
}

.details-modal-header {
    padding: 16px 20px;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.details-modal-title {
    font-size: 17px;
    font-weight: 600;
    color: #111827;
}

.details-modal-close {
    border: none;
    background: #f3f4f6;
    color: #111827;
    width: 34px;
    height: 34px;
    border-radius: 8px;
    font-size: 18px;
    cursor: pointer;
}

.details-modal-body {
    padding: 18px 20px 22px;
}

.details-form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 12px;
}

.details-field label {
    display: block;
    font-size: 11px;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    margin-bottom: 4px;
    font-weight: 600;
}

.details-value {
    width: 100%;
    border: 1px solid #e5e7eb;
    background: #f9fafb;
    border-radius: 8px;
    padding: 9px 10px;
    font-size: 13px;
    color: #111827;
    min-height: 38px;
}

.details-value.textarea {
    min-height: 120px;
    white-space: pre-wrap;
}

.details-attachment {
    margin-top: 12px;
}

.details-attachment a {
    color: #2563eb;
    text-decoration: none;
    font-size: 13px;
}

.details-attachment a:hover {
    text-decoration: underline;
}

.controls-card {
    background: #fff;
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.03);
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.controls-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.search-box {
    display: flex;
    align-items: center;
    background: #f4f6fb;
    padding: 8px 15px;
    border-radius: 8px;
    width: 320px;
    border: 1px solid #e5e7eb;
}

.search-box i { color: #888; margin-right: 10px; font-size: 18px; }
.search-box input { border: none; background: transparent; outline: none; width: 100%; font-size: 13px; }

.top-search-actions {
    display: flex;
    align-items: center;
    gap: 10px;
}

.btn-search {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    height: 38px;
    padding: 0 16px;
    border: none;
    border-radius: 8px;
    background: #111827;
    color: #fff;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
}

.btn-search:hover {
    background: #1f2937;
}

.controls-divider { width: 100%; height: 1px; background: #f0f0f0; }

.controls-bottom {
    display: flex;
    gap: 15px;
    align-items: flex-end;
    flex-wrap: wrap;
}

.filter-group { display: flex; flex-direction: column; gap: 5px; }

.filter-group label {
    font-size: 11px;
    color: #888;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.filter-input,
.filter-select {
    padding: 8px 12px;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    background: #f4f6fb;
    font-size: 13px;
    color: #555;
    outline: none;
    min-width: 150px;
    height: 38px;
}

.btn-apply-filter {
    display: flex;
    align-items: center;
    gap: 5px;
    padding: 0 20px;
    height: 38px;
    background: #6d28d9;
    color: #fff;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    transition: 0.2s;
}

.btn-apply-filter:hover { background: #3b6fd1; }

.btn-reset {
    height: 38px;
    display: inline-flex;
    align-items: center;
    padding: 0 14px;
    border-radius: 8px;
    border: 1px solid #d1d5db;
    color: #374151;
    text-decoration: none;
    font-size: 13px;
    background: #fff;
}

.table-card {
    background: #fff;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.03);
    width: 100%;
    overflow-x: auto;
}

table { width: 100%; border-collapse: collapse; min-width: 860px; }

th {
    text-align: left;
    font-size: 13px;
    color: #888;
    padding-bottom: 15px;
    border-bottom: 1px solid #f0f0f0;
    font-weight: 500;
}

td {
    padding: 15px 0;
    font-size: 13px;
    color: #444;
    border-bottom: 1px solid #f9f9f9;
    vertical-align: top;
}

tbody tr { transition: background 0.2s; }
tbody tr:hover { background-color: #fcfcfc; }

.status-badge {
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
}

.status-new      { background: #e0f2fe; color: #0284c7; }
.status-review   { background: #fef3c7; color: #d97706; }
.status-approved { background: #d1fae5; color: #059669; }
.status-rejected { background: #fee2e2; color: #b91c1c; }

.action-btns { display: flex; gap: 8px; align-items: center; }

.btn-icon,
.btn-form {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    border-radius: 6px;
    color: #fff;
    text-decoration: none;
    font-size: 16px;
    transition: 0.2s;
    border: none;
    cursor: pointer;
}

.btn-view    { background: #4F8CFF; }
.btn-view:hover    { background: #3b6fd1; }
.btn-approve { background: #10b981; }
.btn-approve:hover { background: #059669; }
.btn-reject  { background: #ef4444; }
.btn-reject:hover  { background: #dc2626; }

.action-inline-form { display: inline-flex; }

.no-data {
    text-align: center;
    color: #6b7280;
    padding: 28px 0;
    font-size: 13px;
}

@media (max-width: 768px) {
    .main {
        margin-left: 0;
        padding: 14px;
        margin-top: 61px;
    }

    .search-box {
        width: 100%;
    }
}
</style>
</head>

<body>
<?php include 'admin_topbar.php'; ?>
<?php include 'admin_sidebar.php'; ?>

<div class="main">
    <div class="dashboard-container">
        <div class="page-header">
            <h2>Suggestions Management</h2>
        </div>

        <?php if ($flashMessage !== ''): ?>
            <div class="flash <?php echo $flashType === 'success' ? 'flash-success' : 'flash-error'; ?>">
                <?php echo e($flashMessage); ?>
            </div>
        <?php endif; ?>

        <form method="GET" class="controls-card">
            <div class="controls-top">
                <div class="top-search-actions">
                    <div class="search-box">
                        <i class='bx bx-search'></i>
                        <input type="text" name="q" value="<?php echo e($q); ?>" placeholder="Search Ticket, Student Name, Subject...">
                    </div>
                    <button class="btn-search" type="submit"><i class='bx bx-search'></i> Search</button>
                </div>
            </div>

            <div class="controls-divider"></div>

            <div class="controls-bottom">
                <div class="filter-group">
                    <label>Date</label>
                    <input type="date" name="date" class="filter-input" value="<?php echo e($date); ?>">
                </div>
                <div class="filter-group">
                    <label>College</label>
                    <select name="college" class="filter-select">
                        <option value="0">All Colleges</option>
                        <?php foreach ($colleges as $c): ?>
                            <option value="<?php echo (int)$c['id']; ?>" <?php echo $college === (int)$c['id'] ? 'selected' : ''; ?>>
                                <?php echo e((string)$c['code'] . ' - ' . (string)$c['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Status</label>
                    <select name="status" class="filter-select">
                        <option value="">All Statuses</option>
                        <option value="new" <?php echo $status === 'new' ? 'selected' : ''; ?>>New</option>
                        <option value="under_review" <?php echo $status === 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                        <option value="approved" <?php echo $status === 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="implemented" <?php echo $status === 'implemented' ? 'selected' : ''; ?>>Implemented</option>
                        <option value="declined" <?php echo $status === 'declined' ? 'selected' : ''; ?>>Declined</option>
                        <option value="rejected" <?php echo $status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
                <button class="btn-apply-filter" type="submit"><i class='bx bx-filter-alt'></i> Apply Filter</button>
                <a class="btn-reset" href="admin_suggestions.php">Reset</a>
            </div>
        </form>

        <div class="table-card">
            <table>
                <thead>
                    <tr>
                        <th>Ticket #</th>
                        <th>Student Name</th>
                        <th>College</th>
                        <th>Topic</th>
                        <th>Date Submitted</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$suggestions): ?>
                        <tr>
                            <td colspan="7" class="no-data">No suggestions found for the selected filters.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($suggestions as $row): ?>
                            <tr>
                                <td><strong><?php echo e((string)$row['ticket_no']); ?></strong></td>
                                <td>
                                    <?php
                                        $displayName = 'Anonymous Student';
                                        if ((int)$row['is_anonymous'] !== 1) {
                                            $displayName = trim((string)$row['first_name'] . ' ' . (string)$row['last_name']);
                                            if ($displayName === '') {
                                                $displayName = 'Student';
                                            }
                                        }
                                        echo e($displayName);
                                    ?>
                                </td>
                                <td><?php echo e((string)$row['college_code']); ?></td>
                                <td><?php echo e((string)$row['subject']); ?></td>
                                <td><?php echo e(date('M d, Y', strtotime((string)$row['created_at']))); ?></td>
                                <td>
                                    <span class="status-badge <?php echo suggestion_status_badge((string)$row['status']); ?>">
                                        <?php echo e(ucwords(str_replace('_', ' ', (string)$row['status']))); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-btns">
                                        <?php
                                            $rowDisplayName = 'Anonymous Student';
                                            if ((int)$row['is_anonymous'] !== 1) {
                                                $rowDisplayName = trim((string)$row['first_name'] . ' ' . (string)$row['last_name']);
                                                if ($rowDisplayName === '') {
                                                    $rowDisplayName = 'Student';
                                                }
                                            }
                                        ?>
                                        <button
                                            type="button"
                                            class="btn-icon btn-view js-view-details"
                                            title="View Details"
                                            data-ticket="<?php echo e((string)$row['ticket_no']); ?>"
                                            data-student="<?php echo e($rowDisplayName); ?>"
                                            data-college="<?php echo e((string)$row['college_code']); ?>"
                                            data-category="<?php echo e((string)$row['category_name']); ?>"
                                            data-status="<?php echo e(ucwords(str_replace('_', ' ', (string)$row['status']))); ?>"
                                            data-date="<?php echo e(date('M d, Y h:i A', strtotime((string)$row['created_at']))); ?>"
                                            data-subject="<?php echo e((string)$row['subject']); ?>"
                                            data-description="<?php echo e((string)$row['description']); ?>"
                                            data-attachment="<?php echo !empty($row['attachment']) ? e('../' . (string)$row['attachment']) : ''; ?>"
                                        ><i class='bx bx-show'></i></button>www
                                        <?php if (!in_array((string)$row['status'], ['approved', 'implemented'], true)): ?>
                                            <form method="POST" class="action-inline-form">
                                                <input type="hidden" name="csrf_token" value="<?php echo e((string)$_SESSION['csrf_token']); ?>">
                                                <input type="hidden" name="action" value="update_suggestion_status">
                                                <input type="hidden" name="suggestion_id" value="<?php echo (int)$row['id']; ?>">
                                                <input type="hidden" name="status" value="approved">
                                                <input type="hidden" name="remarks" value="Approved by admin.">
                                                <button type="submit" class="btn-form btn-approve" title="Approve Suggestion"><i class='bx bx-check'></i></button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if (!in_array((string)$row['status'], ['rejected', 'declined'], true)): ?>
                                            <form method="POST" class="action-inline-form">
                                                <input type="hidden" name="csrf_token" value="<?php echo e((string)$_SESSION['csrf_token']); ?>">
                                                <input type="hidden" name="action" value="update_suggestion_status">
                                                <input type="hidden" name="suggestion_id" value="<?php echo (int)$row['id']; ?>">
                                                <input type="hidden" name="status" value="rejected">
                                                <input type="hidden" name="remarks" value="Rejected by admin.">
                                                <button type="submit" class="btn-form btn-reject" title="Reject Suggestion"><i class='bx bx-x'></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<div class="details-modal" id="detailsModal" aria-hidden="true">
    <div class="details-modal-card" role="dialog" aria-modal="true" aria-labelledby="detailsModalTitle">
        <div class="details-modal-header">
            <div class="details-modal-title" id="detailsModalTitle">Suggestion Details</div>
            <button class="details-modal-close" id="detailsModalClose" type="button">&times;</button>
        </div>
        <div class="details-modal-body">
            <div class="details-form-grid">
                <div class="details-field"><label>Ticket #</label><div class="details-value" id="modalTicket"></div></div>
                <div class="details-field"><label>Status</label><div class="details-value" id="modalStatus"></div></div>
                <div class="details-field"><label>Student</label><div class="details-value" id="modalStudent"></div></div>
                <div class="details-field"><label>College</label><div class="details-value" id="modalCollege"></div></div>
                <div class="details-field"><label>Category</label><div class="details-value" id="modalCategory"></div></div>
                <div class="details-field"><label>Date Submitted</label><div class="details-value" id="modalDate"></div></div>
                <div class="details-field" style="grid-column: 1 / -1;"><label>Subject</label><div class="details-value" id="modalSubject"></div></div>
                <div class="details-field" style="grid-column: 1 / -1;"><label>Description</label><div class="details-value textarea" id="modalDescription"></div></div>
            </div>
            <div class="details-attachment" id="modalAttachmentWrap" style="display:none;">
                <a id="modalAttachment" href="#" target="_blank" rel="noopener">View Attachment</a>
            </div>
        </div>
    </div>
</div>

<script>
const detailsModal = document.getElementById('detailsModal');
const detailsModalClose = document.getElementById('detailsModalClose');

function setModalValue(id, value) {
    const el = document.getElementById(id);
    if (el) {
        el.textContent = value || '-';
    }
}

function openDetailsModal(button) {
    setModalValue('modalTicket', button.dataset.ticket || '');
    setModalValue('modalStatus', button.dataset.status || '');
    setModalValue('modalStudent', button.dataset.student || '');
    setModalValue('modalCollege', button.dataset.college || '');
    setModalValue('modalCategory', button.dataset.category || '');
    setModalValue('modalDate', button.dataset.date || '');
    setModalValue('modalSubject', button.dataset.subject || '');
    setModalValue('modalDescription', button.dataset.description || '');

    const attachmentWrap = document.getElementById('modalAttachmentWrap');
    const attachmentLink = document.getElementById('modalAttachment');
    const attachment = button.dataset.attachment || '';
    if (attachment) {
        attachmentLink.href = attachment;
        attachmentWrap.style.display = 'block';
    } else {
        attachmentLink.href = '#';
        attachmentWrap.style.display = 'none';
    }

    detailsModal.classList.add('show');
    detailsModal.setAttribute('aria-hidden', 'false');
}

function closeDetailsModal() {
    detailsModal.classList.remove('show');
    detailsModal.setAttribute('aria-hidden', 'true');
}

document.querySelectorAll('.js-view-details').forEach((btn) => {
    btn.addEventListener('click', () => openDetailsModal(btn));
});

if (detailsModalClose) {
    detailsModalClose.addEventListener('click', closeDetailsModal);
}

if (detailsModal) {
    detailsModal.addEventListener('click', (event) => {
        if (event.target === detailsModal) {
            closeDetailsModal();
        }
    });
}

window.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && detailsModal && detailsModal.classList.contains('show')) {
        closeDetailsModal();
    }
});
</script>

</body>
</html>
