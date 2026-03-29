<?php

declare(strict_types=1);

require_once __DIR__ . '/../db_connection.php';

function redirect_with_message(string $type, string $message): void
{
    $query = http_build_query([
        'status' => $type,
        'msg' => $message,
    ]);

    header('Location: student_createaccount.php?' . $query);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['register'])) {
    redirect_with_message('error', 'Invalid registration request.');
}

$firstName = trim((string)($_POST['first_name'] ?? ''));
$lastName = trim((string)($_POST['last_name'] ?? ''));
$middleName = trim((string)($_POST['middle_name'] ?? ''));
$gender = trim((string)($_POST['gender'] ?? ''));
$contactNumber = preg_replace('/\D+/', '', (string)($_POST['contact_number'] ?? ''));
$email = strtolower(trim((string)($_POST['email'] ?? '')));
$studentId = preg_replace('/\D+/', '', (string)($_POST['student_id'] ?? ''));
$course = trim((string)($_POST['course'] ?? ''));
$yearLevel = trim((string)($_POST['year_level'] ?? ''));
$section = trim((string)($_POST['section'] ?? ''));
$schoolYear = trim((string)($_POST['school_year'] ?? ''));
$username = trim((string)($_POST['username'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$confirmPassword = (string)($_POST['confirm_password'] ?? '');
$agreed = isset($_POST['agree']);

if (
    $firstName === '' ||
    $lastName === '' ||
    $gender === '' ||
    $contactNumber === '' ||
    $email === '' ||
    $studentId === '' ||
    $course === '' ||
    $yearLevel === '' ||
    $section === '' ||
    $schoolYear === '' ||
    $username === '' ||
    $password === ''
) {
    redirect_with_message('error', 'Please fill in all required fields.');
}

if (!preg_match('/^[^\s@]+@bisu\.edu\.ph$/i', $email)) {
    redirect_with_message('error', 'Only @bisu.edu.ph institutional email addresses are accepted.');
}

if (!preg_match('/^\d{11}$/', $contactNumber)) {
    redirect_with_message('error', 'Contact Number must contain exactly 11 digits.');
}

if (!preg_match('/^\d{6}$/', $studentId)) {
    redirect_with_message('error', 'Student ID Number must be exactly 6 digits.');
}

if (!in_array($gender, ['male', 'female', 'other'], true)) {
    redirect_with_message('error', 'Please select a valid gender.');
}

if (!preg_match('/^[1-4]$/', $yearLevel)) {
    redirect_with_message('error', 'Please select a valid year level.');
}

if (strlen($username) < 5 || preg_match('/\s/', $username)) {
    redirect_with_message('error', 'Username must be at least 5 characters with no spaces.');
}

if (strlen($password) < 6) {
    redirect_with_message('error', 'Password must be at least 6 characters.');
}

if ($password !== $confirmPassword) {
    redirect_with_message('error', 'Passwords do not match.');
}

if (!$agreed) {
    redirect_with_message('error', 'You must agree to the Terms and Conditions.');
}

try {
    $dupUserStmt = $pdo->prepare(
        'SELECT username, email
         FROM users
         WHERE username = :username OR email = :email
         LIMIT 1'
    );
    $dupUserStmt->execute([
        ':username' => $username,
        ':email' => $email,
    ]);
    $dupUser = $dupUserStmt->fetch();

    if ($dupUser) {
        if (strcasecmp((string)$dupUser['email'], $email) === 0) {
            redirect_with_message('error', 'This email is already registered.');
        }
        redirect_with_message('error', 'This username is already taken.');
    }

    $dupStudentStmt = $pdo->prepare(
        'SELECT student_number
         FROM student_profiles
         WHERE student_number = :student_number
         LIMIT 1'
    );
    $dupStudentStmt->execute([':student_number' => $studentId]);
    if ($dupStudentStmt->fetch()) {
        redirect_with_message('error', 'This student ID is already registered.');
    }

    $programStmt = $pdo->prepare(
        'SELECT p.id AS program_id, p.college_id
         FROM programs p
         WHERE p.code = :program_code AND p.status = :status
         LIMIT 1'
    );
    $programStmt->execute([
        ':program_code' => $course,
        ':status' => 'active',
    ]);
    $program = $programStmt->fetch();

    if (!$program) {
        redirect_with_message('error', 'Selected course/program is not available. Please contact admin.');
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $pdo->beginTransaction();

    $insertUserStmt = $pdo->prepare(
        'INSERT INTO users (
            username,
            email,
            password,
            role,
            is_active
        ) VALUES (
            :username,
            :email,
            :password,
            :role,
            :is_active
        )'
    );
    $insertUserStmt->execute([
        ':username' => $username,
        ':email' => $email,
        ':password' => $passwordHash,
        ':role' => 'student',
        ':is_active' => 1,
    ]);

    $userId = (int)$pdo->lastInsertId();

    $insertProfileStmt = $pdo->prepare(
        'INSERT INTO student_profiles (
            user_id,
            student_number,
            first_name,
            last_name,
            middle_name,
            gender,
            contact_number,
            college_id,
            program_id,
            year_level,
            section,
            school_year,
            status
        ) VALUES (
            :user_id,
            :student_number,
            :first_name,
            :last_name,
            :middle_name,
            :gender,
            :contact_number,
            :college_id,
            :program_id,
            :year_level,
            :section,
            :school_year,
            :status
        )'
    );
    $insertProfileStmt->execute([
        ':user_id' => $userId,
        ':student_number' => $studentId,
        ':first_name' => $firstName,
        ':last_name' => $lastName,
        ':middle_name' => $middleName !== '' ? $middleName : null,
        ':gender' => $gender,
        ':contact_number' => $contactNumber,
        ':college_id' => (int)$program['college_id'],
        ':program_id' => (int)$program['program_id'],
        ':year_level' => (int)$yearLevel,
        ':section' => $section,
        ':school_year' => $schoolYear,
        ':status' => 'pending',
    ]);

    $pdo->commit();

    header('Location: ../login.php?registered=1');
    exit;
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    redirect_with_message('error', 'Unable to save account. ' . $e->getMessage());
}
