<?php
session_start();
require_once __DIR__ . '/../db_connection.php';

// Verify student session
if (!isset($_SESSION['user_id']) || (string)($_SESSION['role'] ?? '') !== 'student') {
    header('Location: ../login.php?error=' . urlencode('Please log in as student.'));
    exit;
}

$studentUserId = (int)$_SESSION['user_id'];
$studentId = null;

// Get student profile ID
try {
    $stmt = $pdo->prepare('SELECT id FROM student_profiles WHERE user_id = :user_id LIMIT 1');
    $stmt->execute([':user_id' => $studentUserId]);
    $student = $stmt->fetch();
    if ($student) {
        $studentId = (int)$student['id'];
    }
} catch (PDOException $e) {
    header('Location: student_dashboard.php');
    exit;
}

if ($studentId === null) {
    header('Location: student_dashboard.php');
    exit;
}

// Handle vote/reaction
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = trim((string)$_POST['action']);
    $complaintId = (int)($_POST['complaint_id'] ?? 0);
    $reactionType = trim((string)($_POST['reaction_type'] ?? ''));

    if ($action === 'add_reaction' && $complaintId > 0 && in_array($reactionType, ['agree', 'disagree'], true)) {
        try {
            // Check if reaction already exists
            $checkStmt = $pdo->prepare(
                'SELECT id, reaction_type FROM complaint_reactions
                 WHERE complaint_id = :complaint_id AND student_id = :student_id'
            );
            $checkStmt->execute([
                ':complaint_id' => $complaintId,
                ':student_id' => $studentId
            ]);
            $existing = $checkStmt->fetch();

            if ($existing) {
                // Update existing reaction
                if ((string)$existing['reaction_type'] !== $reactionType) {
                    $updateStmt = $pdo->prepare(
                        'UPDATE complaint_reactions SET reaction_type = :reaction_type
                         WHERE complaint_id = :complaint_id AND student_id = :student_id'
                    );
                    $updateStmt->execute([
                        ':reaction_type' => $reactionType,
                        ':complaint_id' => $complaintId,
                        ':student_id' => $studentId
                    ]);
                }
            } else {
                // Insert new reaction
                $insertStmt = $pdo->prepare(
                    'INSERT INTO complaint_reactions (complaint_id, student_id, reaction_type)
                     VALUES (:complaint_id, :student_id, :reaction_type)'
                );
                $insertStmt->execute([
                    ':complaint_id' => $complaintId,
                    ':student_id' => $studentId,
                    ':reaction_type' => $reactionType
                ]);
            }
        } catch (PDOException $e) {
            // Silently fail for AJAX
        }
    }
}

// Get approved complaints with reaction counts
// ⭐ FIXED: Changed from 'pending' to 'approved'
$complaints = [];
$userReactions = [];

try {
    // Get all approved complaints
    $sql = "SELECT
            c.id,
            c.ticket_no,
            c.created_at,
            c.act_complained_of,
            c.narrative_report,
            c.attachments,
            c.is_anonymous,
            c.admin_notes,
            c.status,
            COALESCE(cc.name, 'Uncategorized') AS category_name,
            COALESCE(col.code, col.name, 'N/A') AS college_code,
            COALESCE(col_student.code, col_student.name, 'N/A') AS complainant_college,
            sp.first_name,
            sp.last_name,
            sp.year_level
         FROM complaints c
         LEFT JOIN complaint_categories cc ON cc.id = c.category_id
         LEFT JOIN colleges col ON col.id = c.college_id
         LEFT JOIN student_profiles sp ON sp.id = c.student_id
         LEFT JOIN colleges col_student ON col_student.id = sp.college_id
         WHERE c.approval_status = 'approved' AND c.visibility_status = 'public'
         ORDER BY c.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get user's reactions
    if (count($complaints) > 0) {
        $complaintIds = array_column($complaints, 'id');
        $placeholders = implode(',', array_fill(0, count($complaintIds), '?'));
        
        $reactionStmt = $pdo->prepare(
            "SELECT complaint_id, reaction_type FROM complaint_reactions
             WHERE student_id = ? AND complaint_id IN ($placeholders)"
        );
        
        $params = [$studentId, ...$complaintIds];
        $reactionStmt->execute($params);
        
        foreach ($reactionStmt->fetchAll(PDO::FETCH_ASSOC) as $reaction) {
            $userReactions[(int)$reaction['complaint_id']] = $reaction['reaction_type'];
        }
    }

    // Get reaction statistics
    $reactionStats = [];
    if (count($complaints) > 0) {
        $complaintIds = array_column($complaints, 'id');
        $placeholders = implode(',', array_fill(0, count($complaintIds), '?'));
        
        $statsStmt = $pdo->prepare(
            "SELECT complaint_id, reaction_type, COUNT(*) as count
             FROM complaint_reactions
             WHERE complaint_id IN ($placeholders)
             GROUP BY complaint_id, reaction_type"
        );
        $statsStmt->execute($complaintIds);
        
        foreach ($statsStmt->fetchAll(PDO::FETCH_ASSOC) as $stat) {
            $cid = (int)$stat['complaint_id'];
            if (!isset($reactionStats[$cid])) {
                $reactionStats[$cid] = ['agree' => 0, 'disagree' => 0];
            }
            $reactionStats[$cid][$stat['reaction_type']] = (int)$stat['count'];
        }
    }

} catch (PDOException $e) {
    $complaints = [];
}

// Get approved suggestions
$suggestions = [];
try {
    $sqlSuggestions = "SELECT
            s.id,
            s.ticket_no,
            s.created_at,
            s.subject,
            s.description,
            s.attachment,
            s.is_anonymous,
            s.admin_notes,
            s.status,
            COALESCE(sc.name, 'Uncategorized') AS category_name,
            COALESCE(col.code, col.name, 'N/A') AS college_code,
            COALESCE(col_student.code, col_student.name, 'N/A') AS suggester_college,
            sp.first_name,
            sp.last_name,
            sp.year_level
         FROM suggestions s
         LEFT JOIN suggestion_categories sc ON sc.id = s.category_id
         LEFT JOIN colleges col ON col.id = s.college_id
         LEFT JOIN student_profiles sp ON sp.id = s.student_id
         LEFT JOIN colleges col_student ON col_student.id = sp.college_id
         WHERE s.approval_status = 'approved' AND s.visibility_status = 'public'
         ORDER BY s.created_at DESC";
    
    $stmtSuggestions = $pdo->prepare($sqlSuggestions);
    $stmtSuggestions->execute();
    $suggestions = $stmtSuggestions->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $suggestions = [];
}

function e(string $value = ''): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function timeAgo(string $datetime): string
{
    $time = new DateTime($datetime);
    $now = new DateTime();
    $diff = $now->diff($time);
    
    if ($diff->days > 0) {
        return $diff->days . ' day' . ($diff->days > 1 ? 's' : '') . ' ago';
    }
    if ($diff->h > 0) {
        return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    }
    if ($diff->i > 0) {
        return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    }
    return 'Just now';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Community Complaints Feed - VOICE</title>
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
        }

        .content-wrapper {
            max-width: 800px;
            margin: 0 auto;
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-title {
            font-size: 28px;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }

        .page-subtitle {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 20px;
        }

        .feed-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
            transition: all 0.2s ease;
        }

        .feed-card:hover {
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            border-color: #d1d5db;
        }

        .feed-card.suggestion-card {
            border-left: 4px solid #10b981;
            background: #f0fdf4;
        }

        .feed-card.suggestion-card:hover {
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.1);
        }

        .feed-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }

        .feed-meta {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .feed-meta-item {
            font-size: 12px;
            color: #6b7280;
        }

        .feed-meta-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            background: #e0f2fe;
            color: #0284c7;
        }

        .feed-meta-badge.category {
            background: #f0fdf4;
            color: #15803d;
        }

        .feed-meta-badge.college {
            background: #fdf2f8;
            color: #be185d;
        }

        .feed-meta-badge.anonymous {
            background: #f3e8ff;
            color: #6b21a8;
        }

        .feed-title {
            font-size: 16px;
            font-weight: 600;
            color: #111827;
            margin-bottom: 8px;
            line-height: 1.5;
        }

        .feed-description {
            font-size: 13px;
            color: #374151;
            line-height: 1.6;
            margin-bottom: 12px;
            max-height: 120px;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
        }

        .feed-attachment {
            margin-bottom: 12px;
        }

        .feed-attachment img {
            max-width: 100%;
            max-height: 200px;
            border-radius: 8px;
            cursor: pointer;
        }

        .feed-status-info {
            background: #f3f4f6;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 12px;
            font-size: 12px;
        }

        .feed-status-info p {
            margin: 2px 0;
            color: #374151;
        }

        .status-label {
            font-weight: 600;
            color: #111827;
        }

        .admin-notes {
            background: #fef3c7;
            border-left: 3px solid #f59e0b;
            padding: 10px;
            border-radius: 6px;
            margin-top: 8px;
            font-size: 12px;
            color: #78350f;
        }

        .reactions-section {
            display: flex;
            gap: 15px;
            padding-top: 12px;
            border-top: 1px solid #f0f0f0;
            margin-top: 12px;
        }

        .reaction-btn {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 8px 12px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            background: #f9fafb;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s;
            color: #374151;
            font-weight: 500;
        }

        .reaction-btn:hover {
            background: #f3f4f6;
            border-color: #d1d5db;
        }

        .reaction-btn.active.agree {
            background: #dcfce7;
            border-color: #22c55e;
            color: #15803d;
        }

        .reaction-btn.active.disagree {
            background: #fee2e2;
            border-color: #ef4444;
            color: #991b1b;
        }

        .reaction-count {
            display: inline-block;
            background: #e5e7eb;
            border-radius: 10px;
            padding: 2px 6px;
            font-size: 12px;
            font-weight: 600;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            background: #fff;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
        }

        .empty-state i {
            font-size: 48px;
            color: #d1d5db;
            margin-bottom: 15px;
        }

        .empty-state h3 {
            color: #6b7280;
            margin-bottom: 8px;
        }

        .empty-state p {
            color: #9ca3af;
            font-size: 13px;
        }

        @media (max-width: 768px) {
            .main {
                margin-left: 0;
                margin-top: 0;
            }

            .page-title {
                font-size: 22px;
            }

            .feed-card {
                padding: 15px;
            }

            .reactions-section {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Include Sidebar -->
    <?php include 'student_sidebar.php'; ?>

    <!-- Include Top Bar -->
    <?php include 'student_topbar.php'; ?>

    <div class="main">
        <div class="content-wrapper">
            <div class="page-header">
                <h1 class="page-title">🗣️ Community Complaints Feed</h1>
                <p class="page-subtitle">View complaints from your fellow students and show your support or disagreement</p>
            </div>

            <?php if (count($complaints) > 0): ?>
                <h2 style="font-size: 18px; margin: 30px 0 20px 0; color: #1f2937; font-weight: 600;">📋 Complaints</h2>
                <?php foreach ($complaints as $complaint): 
                    $complaintId = (int)$complaint['id'];
                    $userReaction = $userReactions[$complaintId] ?? null;
                    $agreeCount = $reactionStats[$complaintId]['agree'] ?? 0;
                    $disagreeCount = $reactionStats[$complaintId]['disagree'] ?? 0;
                    
                    // Determine student name display
                    $studentName = $complaint['is_anonymous'] == 1 
                        ? 'Anonymous Student' 
                        : e($complaint['first_name'] . ' ' . $complaint['last_name']);
                ?>
                    <div class="feed-card">
                        <div class="feed-header">
                            <div class="feed-meta">
                                <span class="feed-meta-item">📅 <?php echo timeAgo($complaint['created_at']); ?></span>
                                <span class="feed-meta-badge category"><?php echo e($complaint['category_name']); ?></span>
                                <span class="feed-meta-badge college"><?php echo e($complaint['college_code']); ?></span>
                                <?php if ($complaint['is_anonymous'] == 1): ?>
                                    <span class="feed-meta-badge anonymous">🔒 Anonymous</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="feed-title"><?php echo e($complaint['act_complained_of']); ?></div>
                        <div class="feed-description"><?php echo e($complaint['narrative_report']); ?></div>

                        <?php if (!empty($complaint['attachments'])): ?>
                            <div class="feed-attachment">
                                <img src="<?php echo e($complaint['attachments']); ?>" alt="Complaint attachment">
                            </div>
                        <?php endif; ?>

                        <div class="feed-status-info">
                            <p><span class="status-label">Status:</span> <?php echo ucfirst(str_replace('_', ' ', $complaint['status'])); ?></p>
                            <p><span class="status-label">Submitted by:</span> <?php echo $studentName; ?> 
                                <span style="font-size: 11px; color: #6b7280;"> (<?php echo e($complaint['complainant_college']); ?>)</span>
                            </p>
                        </div>

                        <?php if (!empty($complaint['admin_notes'])): ?>
                            <div class="admin-notes">
                                <strong>Admin Note:</strong> <?php echo e($complaint['admin_notes']); ?>
                            </div>
                        <?php endif; ?>

                        <div class="reactions-section">
                            <form method="POST" style="display: inline; width: auto;">
                                <input type="hidden" name="action" value="add_reaction">
                                <input type="hidden" name="complaint_id" value="<?php echo $complaintId; ?>">
                                <input type="hidden" name="reaction_type" value="agree">
                                <button type="submit" class="reaction-btn <?php echo $userReaction === 'agree' ? 'active agree' : ''; ?>">
                                    👍 Agree <span class="reaction-count"><?php echo $agreeCount; ?></span>
                                </button>
                            </form>

                            <form method="POST" style="display: inline; width: auto;">
                                <input type="hidden" name="action" value="add_reaction">
                                <input type="hidden" name="complaint_id" value="<?php echo $complaintId; ?>">
                                <input type="hidden" name="reaction_type" value="disagree">
                                <button type="submit" class="reaction-btn <?php echo $userReaction === 'disagree' ? 'active disagree' : ''; ?>">
                                    👎 Disagree <span class="reaction-count"><?php echo $disagreeCount; ?></span>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class='bx bx-inbox'></i>
                    <h3>No Complaints Yet</h3>
                    <p>There are no approved complaints in the community feed at this time.</p>
                </div>
            <?php endif; ?>

            <!-- Suggestions Section -->
            <?php if (count($suggestions) > 0): ?>
                <h2 style="font-size: 18px; margin: 30px 0 20px 0; color: #1f2937; font-weight: 600;">💡 Suggestions</h2>
                <?php foreach ($suggestions as $suggestion): 
                    $suggestionId = (int)$suggestion['id'];
                    
                    // Determine suggester name display
                    $suggesterName = $suggestion['is_anonymous'] == 1 
                        ? 'Anonymous Student' 
                        : e($suggestion['first_name'] . ' ' . $suggestion['last_name']);
                ?>
                    <div class="feed-card suggestion-card">
                        <div class="feed-header">
                            <div class="feed-meta">
                                <span class="feed-meta-item">📅 <?php echo timeAgo($suggestion['created_at']); ?></span>
                                <span class="feed-meta-badge category"><?php echo e($suggestion['category_name']); ?></span>
                                <span class="feed-meta-badge college"><?php echo e($suggestion['college_code']); ?></span>
                                <?php if ($suggestion['is_anonymous'] == 1): ?>
                                    <span class="feed-meta-badge anonymous">🔒 Anonymous</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="feed-title"><?php echo e($suggestion['subject']); ?></div>
                        <div class="feed-description"><?php echo e($suggestion['description']); ?></div>

                        <?php if (!empty($suggestion['attachment'])): ?>
                            <div class="feed-attachment">
                                <img src="<?php echo e($suggestion['attachment']); ?>" alt="Suggestion attachment">
                            </div>
                        <?php endif; ?>

                        <div class="feed-status-info">
                            <p><span class="status-label">Status:</span> <span style="color: #059669; font-weight: 500;"><?php echo ucfirst($suggestion['status']); ?></span></p>
                            <p><span class="status-label">Submitted by:</span> <?php echo $suggesterName; ?> 
                                <span style="font-size: 11px; color: #6b7280;"> (<?php echo e($suggestion['suggester_college']); ?>)</span>
                            </p>
                        </div>

                        <?php if (!empty($suggestion['admin_notes'])): ?>
                            <div class="admin-notes">
                                <strong>Admin Note:</strong> <?php echo e($suggestion['admin_notes']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Handle image click for fullscreen
        document.querySelectorAll('.feed-attachment img').forEach(img => {
            img.addEventListener('click', function() {
                window.open(this.src, '_blank');
            });
        });
    </script>
</body>
</html>