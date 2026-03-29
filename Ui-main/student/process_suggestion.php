<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../db_connection.php';

function back_with_message(string $type, string $msg): void
{
    $q = http_build_query([
        'status' => $type,
        'msg' => $msg,
    ]);
    header('Location: student_suggestions.php?' . $q);
    exit;
}

function create_ticket_no(PDO $pdo, string $table, string $prefix): string
{
    for ($i = 0; $i < 10; $i++) {
        $ticket = sprintf('%s-%s-%04d', $prefix, date('Y'), random_int(1, 9999));
        $stmt = $pdo->prepare("SELECT id FROM {$table} WHERE ticket_no = :ticket LIMIT 1");
        $stmt->execute([':ticket' => $ticket]);
        if (!$stmt->fetch()) {
            return $ticket;
        }
    }

    throw new RuntimeException('Unable to generate unique ticket number.');
}

function resolve_category_id(PDO $pdo, string $table, string $submittedValue, array $aliases): ?int
{
    $value = strtolower(trim($submittedValue));
    if ($value === '') {
        return null;
    }

    $candidates = $aliases[$value] ?? [$submittedValue, str_replace('_', ' ', $submittedValue)];

    $stmt = $pdo->prepare("SELECT id FROM {$table} WHERE LOWER(name) = LOWER(:name) AND is_active = 1 LIMIT 1");
    foreach ($candidates as $name) {
        $stmt->execute([':name' => $name]);
        $row = $stmt->fetch();
        if ($row) {
            return (int)$row['id'];
        }
    }

    return null;
}

function handle_upload(array $file, string $targetFolder): ?string
{
    if (!isset($file['error']) || (int)$file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ((int)$file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload failed.');
    }

    if ((int)$file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('File exceeds 5MB limit.');
    }

    $tmpName = (string)$file['tmp_name'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? (string)finfo_file($finfo, $tmpName) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    $map = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($map[$mime])) {
        throw new RuntimeException('Only JPG, PNG, and WEBP images are allowed.');
    }

    $ext = $map[$mime];
    $uploadDir = __DIR__ . '/../assets/uploads/' . $targetFolder;
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
        throw new RuntimeException('Failed to prepare upload directory.');
    }

    $filename = $targetFolder . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $absPath = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($tmpName, $absPath)) {
        throw new RuntimeException('Failed to store uploaded file.');
    }

    return 'assets/uploads/' . $targetFolder . '/' . $filename;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    back_with_message('error', 'Invalid request.');
}

if (!isset($_SESSION['user_id']) || (string)($_SESSION['role'] ?? '') !== 'student') {
    back_with_message('error', 'Please log in as student first.');
}

$subject = trim((string)($_POST['subject'] ?? ''));
$description = trim((string)($_POST['description'] ?? ''));
$categoryInput = trim((string)($_POST['category'] ?? ''));
$isAnonymous = isset($_POST['is_anonymous']) ? 1 : 0;

if ($subject === '' || $description === '' || $categoryInput === '') {
    back_with_message('error', 'Please complete all required fields.');
}

$categoryAliases = [
    'campus_life' => ['Campus Life & Events', 'Campus Life Improvements', 'Student Events'],
    'facilities' => ['Facilities & Infrastructure', 'Facilities', 'Campus Facilities'],
    'academics' => ['Academics & Curriculum', 'Academic Concerns', 'Academics'],
    'technology' => ['Technology & Digital Services', 'Mobile App Features', 'Technology'],
    'other' => ['Other Ideas', 'Other'],
];

try {
    $studentStmt = $pdo->prepare(
        'SELECT id, college_id
         FROM student_profiles
         WHERE user_id = :user_id
         LIMIT 1'
    );
    $studentStmt->execute([':user_id' => (int)$_SESSION['user_id']]);
    $student = $studentStmt->fetch();

    if (!$student) {
        back_with_message('error', 'Student profile not found.');
    }

    $attachment = handle_upload($_FILES['reference_photo'] ?? [], 'suggestions');
    $categoryId = resolve_category_id($pdo, 'suggestion_categories', $categoryInput, $categoryAliases);
    $ticketNo = create_ticket_no($pdo, 'suggestions', 'VOX-S');

    $insertStmt = $pdo->prepare(
        'INSERT INTO suggestions (
            ticket_no,
            student_id,
            college_id,
            category_id,
            subject,
            description,
            attachment,
            is_anonymous,
            status,
            is_forwarded
        ) VALUES (
            :ticket_no,
            :student_id,
            :college_id,
            :category_id,
            :subject,
            :description,
            :attachment,
            :is_anonymous,
            :status,
            :is_forwarded
        )'
    );

    $insertStmt->execute([
        ':ticket_no' => $ticketNo,
        ':student_id' => (int)$student['id'],
        ':college_id' => $student['college_id'] !== null ? (int)$student['college_id'] : null,
        ':category_id' => $categoryId,
        ':subject' => $subject,
        ':description' => $description,
        ':attachment' => $attachment,
        ':is_anonymous' => $isAnonymous,
        ':status' => 'new',
        ':is_forwarded' => 0,
    ]);

    $suggestionId = (int)$pdo->lastInsertId();

    $notifyStmt = $pdo->query("SELECT id FROM users WHERE role IN ('admin', 'dean') AND is_active = 1");
    $targets = $notifyStmt->fetchAll();
    if ($targets) {
        $insertNotif = $pdo->prepare(
            'INSERT INTO notifications (user_id, type, message, ticket_type, ticket_id, is_read)
             VALUES (:user_id, :type, :message, :ticket_type, :ticket_id, :is_read)'
        );

        foreach ($targets as $target) {
            $insertNotif->execute([
                ':user_id' => (int)$target['id'],
                ':type' => 'new_suggestion',
                ':message' => 'New suggestion submitted: ' . $ticketNo,
                ':ticket_type' => 'suggestion',
                ':ticket_id' => $suggestionId,
                ':is_read' => 0,
            ]);
        }
    }

    back_with_message('success', 'Suggestion submitted successfully. Ticket: ' . $ticketNo);
} catch (RuntimeException $e) {
    back_with_message('error', $e->getMessage());
} catch (PDOException $e) {
    back_with_message('error', 'Unable to save suggestion: ' . $e->getMessage());
}
