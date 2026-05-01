<?php
session_start();
require_once __DIR__ . '/../db_connection.php';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$flashMsg = '';
$flashType = '';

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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_complaint') {
    $complaintId = (int)($_POST['complaint_id'] ?? 0);
    $status = trim((string)($_POST['status'] ?? ''));
    $remarks = trim((string)($_POST['remarks'] ?? ''));
    $escalate = isset($_POST['is_escalated']) ? 1 : 0;

    $allowedStatuses = ['new', 'pending', 'under_review', 'flagged', 'resolved'];

    if ($complaintId <= 0 || !in_array($status, $allowedStatuses, true)) {
        $flashMsg = 'Invalid complaint update request.';
        $flashType = 'error';
    } else {
        try {
            $sql =
                'SELECT c.id, sp.user_id AS student_user_id
                 FROM complaints c
                 LEFT JOIN student_profiles sp ON sp.id = c.student_id
                 WHERE c.id = :id';

            if ($deanCollegeId !== null) {
                $sql .= ' AND c.college_id = :college_id';
            }

            $sql .= ' LIMIT 1';

            $verifyStmt = $pdo->prepare($sql);
            $params = [':id' => $complaintId];
            if ($deanCollegeId !== null) {
                $params[':college_id'] = $deanCollegeId;
            }
            $verifyStmt->execute($params);
            $found = $verifyStmt->fetch();

            if (!$found) {
                $flashMsg = 'Complaint not found in your college scope.';
                $flashType = 'error';
            } else {
                $updateStmt = $pdo->prepare(
                    'UPDATE complaints
                     SET status = :status, is_escalated = :is_escalated
                     WHERE id = :id'
                );
                $updateStmt->execute([
                    ':status' => $status,
                    ':is_escalated' => $escalate,
                    ':id' => $complaintId,
                ]);

                if ($remarks !== '') {
                    $replyStmt = $pdo->prepare(
                        'INSERT INTO ticket_replies (ticket_type, ticket_id, sender_id, sender_role, message, is_read)
                         VALUES (:ticket_type, :ticket_id, :sender_id, :sender_role, :message, :is_read)'
                    );
                    $replyStmt->execute([
                        ':ticket_type' => 'complaint',
                        ':ticket_id' => $complaintId,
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
                        ':type' => 'complaint_update',
                        ':message' => 'Your complaint status was updated to ' . strtoupper(str_replace('_', ' ', $status)) . '.',
                        ':ticket_type' => 'complaint',
                        ':ticket_id' => $complaintId,
                        ':is_read' => 0,
                    ]);
                }

                $flashMsg = 'Complaint updated successfully.';
                $flashType = 'success';
            }
        } catch (PDOException $e) {
            $flashMsg = 'Failed to update complaint.';
            $flashType = 'error';
        }
    }
}

$complaints = [];

try {
    $sql =
        "SELECT
            c.id,
            c.ticket_no,
            c.created_at,
            c.subject,
            c.description,
            c.attachment,
            c.status,
            c.is_anonymous,
            COALESCE(cc.name, 'Uncategorized') AS category_name,
            sp.first_name,
            sp.last_name,
            sp.year_level
         FROM complaints c
         LEFT JOIN complaint_categories cc ON cc.id = c.category_id
         LEFT JOIN student_profiles sp ON sp.id = c.student_id
         WHERE c.approval_status = 'approved'";

    if ($deanCollegeId !== null) {
        $sql .= ' AND c.college_id = :college_id';
    }

    $sql .= ' ORDER BY c.created_at DESC';

    $stmt = $pdo->prepare($sql);
    if ($deanCollegeId !== null) {
        $stmt->execute([':college_id' => $deanCollegeId]);
    } else {
        $stmt->execute();
    }

    $complaints = $stmt->fetchAll();
} catch (PDOException $e) {
    if ($flashMsg === '') {
        $flashMsg = 'Unable to load complaints.';
        $flashType = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Complaints - VOICE</title>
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

.status-pending  { background: #fffbeb; color: #d97706; }
.status-review   { background: #eff6ff; color: #2563eb; }
.status-resolved { background: #f0fdf4; color: #16a34a; }
.status-flagged  { background: #fef2f2; color: #dc2626; }

.subject-text { font-weight: 500; color: #1f2937; }
.small-text   { font-size: 12px; color: #888; }

.btn-manage {
    padding: 8px 15px;
    background: #6d28d9;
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

.btn-manage:hover { background: #5d1fa0; }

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
    /* FIX: Ensure it fits on screen */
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
    position: sticky;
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

.form-control:focus { border-color: #6d28d9; }
textarea.form-control { resize: vertical; min-height: 100px; }

.escalate-box {
    display: flex;
    align-items: center;
    gap: 10px;
    background: #fef2f2;
    padding: 12px;
    border-radius: 6px;
    border: 1px solid #fecaca;
    margin-bottom: 20px;
}

.escalate-box input[type="checkbox"] { width: 16px; height: 16px; cursor: pointer; }
.escalate-box label { font-size: 13px; color: #b91c1c; font-weight: 500; cursor: pointer; margin: 0; }

.modal-footer {
    padding: 20px 25px;
    border-top: 1px solid #e5e7eb;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    background: #f9fafb;
    position: sticky;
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
    background: #6d28d9;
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

.btn-save:hover { background: #5d1fa0; }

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

        <h2 class="page-title">Manage Complaints</h2>
        <p class="page-subtitle">Review, update, and resolve student complaints for your college.</p>

        <?php if ($flashMsg !== ''): ?>
            <div class="flash-msg <?php echo $flashType === 'success' ? 'flash-success' : 'flash-error'; ?>">
                <?php echo e($flashMsg); ?>
            </div>
        <?php endif; ?>

        <div class="controls-bar">
            <div class="search-box">
                <i class='bx bx-search'></i>
                <input type="text" placeholder="Search by Ticket ID or Subject...">
            </div>
            <div class="filter-box">
                <select>
                    <option value="all">All Statuses</option>
                    <option value="pending">Pending</option>
                    <option value="review">Under Review</option>
                    <option value="flagged">Flagged</option>
                    <option value="resolved">Resolved</option>
                </select>
            </div>
        </div>

        <div class="data-card">
            <table>
                <thead>
                    <tr>
                        <th>Ticket ID</th>
                        <th>Date Filed</th>
                        <th>Subject & Submitter</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($complaints) === 0): ?>
                        <tr>
                            <td colspan="6">No complaints found for your college.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($complaints as $row): ?>
                            <?php
                                $status = (string)$row['status'];
                                $statusClass = 'status-pending';
                                $statusIcon = 'bx-time';
                                $statusLabel = 'Pending';
                                if ($status === 'under_review') {
                                    $statusClass = 'status-review';
                                    $statusIcon = 'bx-search';
                                    $statusLabel = 'Under Review';
                                } elseif ($status === 'resolved') {
                                    $statusClass = 'status-resolved';
                                    $statusIcon = 'bx-check-circle';
                                    $statusLabel = 'Resolved';
                                } elseif ($status === 'flagged') {
                                    $statusClass = 'status-flagged';
                                    $statusIcon = 'bx-flag';
                                    $statusLabel = 'Flagged';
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
            <h3 id="modalTitle">Update Complaint #VOX-0000</h3>
            <i class='bx bx-x close-btn' onclick="closeModal()"></i>
        </div>
        <div class="modal-body">
            <div>
                <h4 style="margin-bottom: 15px; color: #1e3a8a; font-size: 15px;">Complaint Details</h4>
                <div class="detail-group">
                    <label>Submitted By</label>
                    <p id="modalSubmitter">Anonymous</p>
                </div>
                <div class="detail-group">
                    <label>Subject</label>
                    <p id="modalSubject">Subject Title Here</p>
                </div>
                <div class="detail-group">
                    <label>Category</label>
                    <p id="modalCategory">Academic</p>
                </div>
                <div class="detail-group">
                    <label>Full Description</label>
                    <p id="modalDescription" style="height: 100px; overflow-y: auto;">No description available.</p>
                </div>
                <div class="detail-group">
                    <label>Attachments</label>
                    <p id="modalAttachment" style="color: #4F8CFF; cursor: pointer; text-decoration: underline;"><i class='bx bx-link-alt'></i> No attachment</p>
                </div>
            </div>
            <div>
                <h4 style="margin-bottom: 15px; color: #1e3a8a; font-size: 15px;">Dean Actions</h4>
                <form method="POST" id="manageForm">
                <input type="hidden" name="action" value="update_complaint">
                <input type="hidden" name="complaint_id" id="modalComplaintId" value="0">
                <div class="form-group">
                    <label>Update Status</label>
                    <select class="form-control" id="statusSelect" name="status">
                        <option value="new">New</option>
                        <option value="pending">Pending</option>
                        <option value="under_review">Under Review</option>
                        <option value="flagged">Flagged</option>
                        <option value="resolved">Resolved</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Add Official Remarks (Visible to Student)</label>
                    <textarea class="form-control" name="remarks" placeholder="Type your response, resolution steps, or updates here..."></textarea>
                </div>
                <div class="escalate-box">
                    <input type="checkbox" name="is_escalated" id="escalateCheck" value="1">
                    <label for="escalateCheck">Escalate to University Admin (Critical Issue)</label>
                </div>
                </form>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-cancel" onclick="closeModal()">Cancel</button>
            <button class="btn-save" onclick="saveChanges()"><i class='bx bx-save'></i> Save Changes</button>
        </div>
    </div>
</div>

<script>
function openModal(button) {
    document.getElementById('modalTitle').innerText = 'Update Complaint #' + button.dataset.ticket;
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

    document.getElementById('modalComplaintId').value = button.dataset.id;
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