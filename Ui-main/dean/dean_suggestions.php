<?php
session_start();
require_once __DIR__ . '/../db_connection.php';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function normalize_search_query(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }

    return preg_replace('/\s+/', ' ', $value) ?? '';
}

function escape_like(string $value): string
{
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
}

$flashMsg = '';
$flashType = '';

$q = normalize_search_query((string)($_GET['q'] ?? ''));
$statusFilter = strtolower(trim((string)($_GET['status'] ?? 'all')));
$allowedStatusFilters = ['all', 'new', 'under_review', 'approved', 'implemented', 'declined', 'rejected'];
if (!in_array($statusFilter, $allowedStatusFilters, true)) {
    $statusFilter = 'all';
}

$deanUserId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$deanCollegeId = null;

try {
    if ($deanUserId > 0 && (string)($_SESSION['role'] ?? '') === 'dean') {
        $deanStmt = $pdo->prepare('SELECT college_id FROM dean_profiles WHERE user_id = :user_id LIMIT 1');
        $deanStmt->execute([':user_id' => $deanUserId]);
        $dean = $deanStmt->fetch();
        if ($dean) {
            $deanCollegeId = $dean['college_id'] !== null ? (int)$dean['college_id'] : null;
        }
    }
} catch (PDOException $e) {
    $flashMsg = 'Unable to resolve dean profile.';
    $flashType = 'error';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_suggestion') {
    $suggestionId = (int)($_POST['suggestion_id'] ?? 0);
    $status = trim((string)($_POST['status'] ?? ''));
    $remarks = trim((string)($_POST['remarks'] ?? ''));
    $forwarded = isset($_POST['is_forwarded']) ? 1 : 0;

    $allowedStatuses = ['new', 'under_review', 'approved', 'implemented', 'declined', 'rejected'];

    if ($suggestionId <= 0 || !in_array($status, $allowedStatuses, true)) {
        $flashMsg = 'Invalid suggestion update request.';
        $flashType = 'error';
    } else {
        try {
            $sql =
                'SELECT s.id, sp.user_id AS student_user_id
                 FROM suggestions s
                 LEFT JOIN student_profiles sp ON sp.id = s.student_id
                 WHERE s.id = :id';

            if ($deanCollegeId !== null) {
                $sql .= ' AND s.college_id = :college_id';
            }

            $sql .= ' LIMIT 1';

            $verifyStmt = $pdo->prepare($sql);
            $params = [':id' => $suggestionId];
            if ($deanCollegeId !== null) {
                $params[':college_id'] = $deanCollegeId;
            }
            $verifyStmt->execute($params);
            $found = $verifyStmt->fetch();

            if (!$found) {
                $flashMsg = 'Suggestion not found in your college scope.';
                $flashType = 'error';
            } else {
                $updateStmt = $pdo->prepare(
                    'UPDATE suggestions
                     SET status = :status, is_forwarded = :is_forwarded
                     WHERE id = :id'
                );
                $updateStmt->execute([
                    ':status' => $status,
                    ':is_forwarded' => $forwarded,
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
                        ':sender_id' => $deanUserId > 0 ? $deanUserId : 0,
                        ':sender_role' => 'dean',
                        ':message' => $remarks,
                        ':is_read' => 0,
                    ]);
                }

                $studentUserId = (int)($found['student_user_id'] ?? 0);
                if ($studentUserId > 0) {
                    $notifStmt = $pdo->prepare(
                        'INSERT INTO notifications (user_id, type, message, ticket_type, ticket_id, is_read)
                         VALUES (:user_id, :type, :message, :ticket_type, :ticket_id, :is_read)'
                    );
                    $notifStmt->execute([
                        ':user_id' => $studentUserId,
                        ':type' => 'suggestion_update',
                        ':message' => 'Your suggestion status was updated to ' . strtoupper(str_replace('_', ' ', $status)) . '.',
                        ':ticket_type' => 'suggestion',
                        ':ticket_id' => $suggestionId,
                        ':is_read' => 0,
                    ]);
                }

                $flashMsg = 'Suggestion updated successfully.';
                $flashType = 'success';
            }
        } catch (PDOException $e) {
            $flashMsg = 'Failed to update suggestion.';
            $flashType = 'error';
        }
    }
}

$suggestions = [];

try {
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
            sp.first_name,
            sp.last_name,
            sp.year_level
         FROM suggestions s
         LEFT JOIN suggestion_categories sc ON sc.id = s.category_id
         LEFT JOIN student_profiles sp ON sp.id = s.student_id";

    $conditions = [];
    $params = [];

    if ($deanCollegeId !== null) {
        $conditions[] = 's.college_id = :college_id';
        $params[':college_id'] = $deanCollegeId;
    }

    if ($statusFilter !== 'all') {
        $conditions[] = 's.status = :status_filter';
        $params[':status_filter'] = $statusFilter;
    }

    if ($q !== '') {
        $like = '%' . escape_like($q) . '%';
        $conditions[] = '(
            s.ticket_no LIKE :q1
            OR s.subject LIKE :q2
            OR s.description LIKE :q3
            OR COALESCE(sc.name, \'\') LIKE :q4
            OR COALESCE(sp.first_name, \'\') LIKE :q5
            OR COALESCE(sp.last_name, \'\') LIKE :q6
        )';
        $params[':q1'] = $like;
        $params[':q2'] = $like;
        $params[':q3'] = $like;
        $params[':q4'] = $like;
        $params[':q5'] = $like;
        $params[':q6'] = $like;
    }

    if (!empty($conditions)) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $sql .= ' ORDER BY s.created_at DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $suggestions = $stmt->fetchAll();
} catch (PDOException $e) {
    if ($flashMsg === '') {
        $flashMsg = 'Unable to load suggestions.';
        $flashType = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Suggestions - VOICE</title>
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
.page-title {
    font-size: 24px;
    font-weight: 600;
    color: #333;
    margin-bottom: 5px;
}

.page-subtitle {
    color: #6b7280;
    font-size: 14px;
    margin-bottom: 25px;
}

/* ===== CONTROLS ===== */
.controls-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    gap: 15px;
    flex-wrap: wrap;
}

.search-box {
    display: flex;
    align-items: center;
    background: #f9fafb;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    padding: 8px 15px;
    width: 300px;
}

.search-box i { color: #888; margin-right: 10px; }
.search-box input { border: none; background: transparent; outline: none; width: 100%; font-size: 13px; }

.filter-box select {
    padding: 9px 15px;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    font-size: 13px;
    font-family: 'Poppins', sans-serif;
    outline: none;
    background: #f9fafb;
    cursor: pointer;
}

.controls-form {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    flex-wrap: wrap;
}

.controls-left {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.btn-search {
    padding: 9px 14px;
    border: none;
    border-radius: 8px;
    background: #111827;
    color: #fff;
    font-size: 13px;
    font-family: 'Poppins', sans-serif;
    cursor: pointer;
}

.btn-clear {
    padding: 9px 14px;
    border-radius: 8px;
    border: 1px solid #d1d5db;
    background: #fff;
    color: #374151;
    text-decoration: none;
    font-size: 13px;
}

/* ===== TABLE ===== */
.data-card {
    background: #fff;
    padding: 25px;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    box-shadow: 0 2px 10px rgba(0,0,0,0.02);
    overflow-x: auto;
}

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
    font-size: 13px;
    color: #444;
    border-bottom: 1px solid #f9f9f9;
    vertical-align: middle;
}

tbody tr:hover td { background: #f9fafb; }

.status-badge {
    padding: 5px 10px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.status-pending     { background: #fffbeb; color: #d97706; }
.status-review      { background: #eff6ff; color: #2563eb; }
.status-approved    { background: #f0fdf4; color: #16a34a; }
.status-implemented { background: #ccfbf1; color: #0f766e; }
.status-declined    { background: #f3f4f6; color: #4b5563; }

.subject-text { font-weight: 500; color: #1f2937; }
.small-text   { font-size: 12px; color: #888; }

.btn-manage {
    padding: 8px 15px;
    background: #4F8CFF;
    color: white;
    border: none;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
    cursor: pointer;
    transition: 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.btn-manage:hover { background: #3b6fd1; }

/* ===== MODAL ===== */
.modal-overlay {
    position: fixed;
    top: 0; left: 0; width: 100%; height: 100%;
    background: rgba(0,0,0,0.4);
    display: none;
    justify-content: center;
    align-items: center;
    z-index: 1000;
}

.modal-content {
    background: #fff;
    width: 800px;
    max-width: 90%;
    /* FIX: Added max-height and overflow to ensure it fits on any screen */
    max-height: 90vh;
    overflow-y: auto;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    display: flex;
    flex-direction: column;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-15px); }
    to   { opacity: 1; transform: translateY(0); }
}

.modal-header {
    background: #f9fafb;
    padding: 20px 25px;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: sticky; /* Keeps header visible while scrolling */
    top: 0;
    z-index: 10;
}

.modal-header h3 { font-size: 18px; color: #1f2937; font-weight: 600; }
.close-btn { font-size: 24px; color: #888; cursor: pointer; transition: 0.2s; }
.close-btn:hover { color: #333; }

.modal-body {
    padding: 25px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
}

.detail-group { margin-bottom: 15px; }
.detail-group label {
    display: block;
    font-size: 12px;
    color: #888;
    text-transform: uppercase;
    margin-bottom: 5px;
    font-weight: 500;
}

.detail-group p {
    font-size: 14px;
    color: #333;
    line-height: 1.5;
    background: #f9fafb;
    padding: 10px;
    border-radius: 6px;
    border: 1px solid #f0f0f0;
}

.form-group { margin-bottom: 15px; }
.form-group label {
    display: block;
    font-size: 13px;
    font-weight: 500;
    color: #374151;
    margin-bottom: 8px;
}

.form-control {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 13px;
    font-family: 'Poppins', sans-serif;
    outline: none;
    transition: 0.2s;
}

.form-control:focus { border-color: #4F8CFF; }
textarea.form-control { resize: vertical; min-height: 100px; }

.escalate-box {
    display: flex;
    align-items: center;
    gap: 10px;
    background: #eef2ff;
    padding: 12px;
    border-radius: 6px;
    border: 1px solid #c7d2fe;
    margin-bottom: 20px;
}

.escalate-box input[type="checkbox"] { width: 16px; height: 16px; cursor: pointer; }
.escalate-box label { font-size: 13px; color: #3730a3; font-weight: 500; cursor: pointer; margin: 0; }

.modal-footer {
    padding: 20px 25px;
    border-top: 1px solid #e5e7eb;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    background: #f9fafb;
    position: sticky; /* Keeps footer visible while scrolling */
    bottom: 0;
    z-index: 10;
}

.btn-cancel {
    padding: 10px 20px;
    background: #fff;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    color: #374151;
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
    cursor: pointer;
}

.btn-save {
    padding: 10px 20px;
    background: #4F8CFF;
    border: none;
    border-radius: 6px;
    color: #fff;
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.btn-save:hover { background: #3b6fd1; }

.flash-msg {
    margin-bottom: 16px;
    padding: 10px 12px;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 500;
}

.flash-success {
    background: #e8f9f0;
    border: 1px solid #b7ebce;
    color: #1f7a45;
}

.flash-error {
    background: #fff1f1;
    border: 1px solid #ffd1d1;
    color: #b42318;
}

@media (max-width: 900px) {
    .modal-body { grid-template-columns: 1fr; }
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
    <div class="dashboard-container">

        <h2 class="page-title">Manage Suggestions</h2>
        <p class="page-subtitle">Review, evaluate, and respond to student ideas and suggestions for your college.</p>

        <?php if ($flashMsg !== ''): ?>
            <div class="flash-msg <?php echo $flashType === 'success' ? 'flash-success' : 'flash-error'; ?>">
                <?php echo e($flashMsg); ?>
            </div>
        <?php endif; ?>

        <div class="controls-bar">
            <form method="GET" class="controls-form">
                <div class="controls-left">
                    <div class="search-box">
                        <i class='bx bx-search'></i>
                        <input type="text" name="q" value="<?php echo e($q); ?>" placeholder="Search by Ticket ID, Subject, Category, or Student...">
                    </div>
                    <div class="filter-box">
                        <select name="status">
                            <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All Statuses</option>
                            <option value="new" <?php echo $statusFilter === 'new' ? 'selected' : ''; ?>>New</option>
                            <option value="under_review" <?php echo $statusFilter === 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                            <option value="approved" <?php echo $statusFilter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="implemented" <?php echo $statusFilter === 'implemented' ? 'selected' : ''; ?>>Implemented</option>
                            <option value="declined" <?php echo $statusFilter === 'declined' ? 'selected' : ''; ?>>Declined</option>
                            <option value="rejected" <?php echo $statusFilter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                    <button type="submit" class="btn-search">Search</button>
                    <?php if ($q !== '' || $statusFilter !== 'all'): ?>
                        <a href="dean_suggestions.php" class="btn-clear">Clear</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="data-card">
            <table>
                <thead>
                    <tr>
                        <th>Ticket ID</th>
                        <th>Date Submitted</th>
                        <th>Idea & Submitter</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($suggestions) === 0): ?>
                        <tr>
                            <td colspan="6">No suggestions found for your college.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($suggestions as $row): ?>
                            <?php
                                $status = (string)$row['status'];
                                $statusClass = 'status-pending';
                                $statusIcon = 'bx-time';
                                $statusLabel = 'Pending';
                                if ($status === 'under_review') {
                                    $statusClass = 'status-review';
                                    $statusIcon = 'bx-search';
                                    $statusLabel = 'Under Review';
                                } elseif ($status === 'approved') {
                                    $statusClass = 'status-approved';
                                    $statusIcon = 'bx-check';
                                    $statusLabel = 'Approved';
                                } elseif ($status === 'implemented') {
                                    $statusClass = 'status-implemented';
                                    $statusIcon = 'bx-rocket';
                                    $statusLabel = 'Implemented';
                                } elseif (in_array($status, ['declined', 'rejected'], true)) {
                                    $statusClass = 'status-declined';
                                    $statusIcon = 'bx-x-circle';
                                    $statusLabel = ucfirst($status);
                                } elseif ($status === 'new') {
                                    $statusClass = 'status-pending';
                                    $statusIcon = 'bx-time';
                                    $statusLabel = 'New';
                                }

                                $submitter = ((int)$row['is_anonymous'] === 1)
                                    ? 'Anonymous Student'
                                    : trim((string)$row['first_name'] . ' ' . (string)$row['last_name']) . ((string)$row['year_level'] !== '' ? ' (' . (int)$row['year_level'] . 'th Year)' : '');
                                $description = trim((string)$row['description']) !== '' ? (string)$row['description'] : 'No description provided.';
                                $attachment = trim((string)$row['attachment']) !== '' ? (string)$row['attachment'] : '';
                            ?>
                            <tr>
                                <td><strong><?php echo e((string)$row['ticket_no']); ?></strong></td>
                                <td><?php echo e(date('M d, Y', strtotime((string)$row['created_at']))); ?></td>
                                <td>
                                    <div class="subject-text"><?php echo e((string)$row['subject']); ?></div>
                                    <div class="small-text"><?php echo e($submitter); ?></div>
                                </td>
                                <td><?php echo e((string)$row['category_name']); ?></td>
                                <td><span class="status-badge <?php echo e($statusClass); ?>"><i class='bx <?php echo e($statusIcon); ?>'></i> <?php echo e($statusLabel); ?></span></td>
                                <td>
                                    <button
                                        class="btn-manage"
                                        onclick="openModal(this)"
                                        data-id="<?php echo (int)$row['id']; ?>"
                                        data-ticket="<?php echo e((string)$row['ticket_no']); ?>"
                                        data-subject="<?php echo e((string)$row['subject']); ?>"
                                        data-category="<?php echo e((string)$row['category_name']); ?>"
                                        data-status="<?php echo e((string)$row['status']); ?>"
                                        data-submitter="<?php echo e($submitter); ?>"
                                        data-description="<?php echo e($description); ?>"
                                        data-attachment="<?php echo e($attachment); ?>"
                                    ><i class='bx bx-edit-alt'></i> Manage</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<!-- MODAL -->
<div class="modal-overlay" id="manageModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle">Evaluate Suggestion #VOX-S000</h3>
            <i class='bx bx-x close-btn' onclick="closeModal()"></i>
        </div>
        <div class="modal-body">
            <div>
                <h4 style="margin-bottom: 15px; color: #1e3a8a; font-size: 15px;">Suggestion Details</h4>
                <div class="detail-group">
                    <label>Submitted By</label>
                    <p id="modalSubmitter">John Doe</p>
                </div>
                <div class="detail-group">
                    <label>Subject / Idea</label>
                    <p id="modalSubject">Subject Title Here</p>
                </div>
                <div class="detail-group">
                    <label>Category</label>
                    <p id="modalCategory">Facilities</p>
                </div>
                <div class="detail-group">
                    <label>Full Pitch / Description</label>
                    <p id="modalDescription" style="height: 100px; overflow-y: auto;">No description available.</p>
                </div>
                <div class="detail-group">
                    <label>Attachments / References</label>
                    <p id="modalAttachment" style="color: #4F8CFF; cursor: pointer; text-decoration: underline;"><i class='bx bx-link-alt'></i> No attachment</p>
                </div>
            </div>
            <div>
                <h4 style="margin-bottom: 15px; color: #1e3a8a; font-size: 15px;">Dean Evaluation</h4>
                <form method="POST" id="manageForm">
                <input type="hidden" name="action" value="update_suggestion">
                <input type="hidden" name="suggestion_id" id="modalSuggestionId" value="0">
                <div class="form-group">
                    <label>Update Status</label>
                    <select class="form-control" id="statusSelect" name="status">
                        <option value="new">New</option>
                        <option value="under_review">Under Review</option>
                        <option value="approved">Approved (Awaiting Execution)</option>
                        <option value="implemented">Implemented (Completed)</option>
                        <option value="declined">Declined</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Add Official Remarks (Visible to Student)</label>
                    <textarea class="form-control" name="remarks" placeholder="Explain why this suggestion is approved, declined, or how it is being implemented..."></textarea>
                </div>
                <div class="escalate-box">
                    <input type="checkbox" id="escalateCheck" name="is_forwarded" value="1">
                    <label for="escalateCheck">Forward to University Admin (Requires University Budget/Action)</label>
                </div>
                </form>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-cancel" onclick="closeModal()">Cancel</button>
            <button class="btn-save" onclick="saveChanges()"><i class='bx bx-save'></i> Save Evaluation</button>
        </div>
    </div>
</div>

<script>
function openModal(button) {
    document.getElementById('modalTitle').innerText = 'Evaluate Suggestion #' + button.dataset.ticket;
    document.getElementById('modalSubject').innerText = button.dataset.subject;
    document.getElementById('modalCategory').innerText = button.dataset.category;
    document.getElementById('modalSubmitter').innerText = button.dataset.submitter;
    document.getElementById('modalDescription').innerText = button.dataset.description;

    const attachment = button.dataset.attachment || '';
    const attEl = document.getElementById('modalAttachment');
    if (attachment) {
        attEl.innerHTML = "<i class='bx bx-link-alt'></i> " + attachment;
    } else {
        attEl.innerHTML = "<i class='bx bx-link-alt'></i> No attachment";
    }

    document.getElementById('modalSuggestionId').value = button.dataset.id;
    document.getElementById('statusSelect').value = button.dataset.status;
    document.getElementById('manageModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('manageModal').style.display = 'none';
}

function saveChanges() {
    document.getElementById('manageForm').submit();
}

window.onclick = function(event) {
    if (event.target === document.getElementById('manageModal')) closeModal();
}
</script>

</body>
</html>