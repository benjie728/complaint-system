<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/db_connection.php';

function redirect_login(string $type, string $message): void
{
    $query = http_build_query([
        'status' => $type,
        'msg' => $message,
    ]);

    header('Location: login.php?' . $query);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['login'])) {
    redirect_login('error', 'Invalid login request.');
}

$role = trim((string)($_POST['role'] ?? ''));
$username = trim((string)($_POST['username'] ?? ''));
$password = (string)($_POST['password'] ?? '');

if (!in_array($role, ['admin', 'dean', 'student'], true)) {
    redirect_login('error', 'Please select a valid role.');
}

if ($username === '' || $password === '') {
    redirect_login('error', 'Please enter your username and password.');
}

function verifyPassword(string $password, string $storedHash): bool
{
    if ($storedHash === '') {
        return false;
    }

    if (password_verify($password, $storedHash)) {
        return true;
    }

    // Compatibility fallback for old/plain-text records.
    return hash_equals($storedHash, $password);
}

function loadUserByRole(PDO $pdo, string $role, string $username): ?array
{
    if ($role === 'student') {
        $stmt = $pdo->prepare(
            'SELECT
                u.id,
                u.username,
                u.email,
                u.password,
                u.is_active,
                sp.first_name,
                sp.last_name,
                sp.status AS profile_status
             FROM users u
             INNER JOIN student_profiles sp ON sp.user_id = u.id
             WHERE u.role = :role AND u.username = :username
             LIMIT 1'
        );
        $stmt->execute([
            ':role' => 'student',
            ':username' => $username,
        ]);
    } elseif ($role === 'admin') {
        $stmt = $pdo->prepare(
            'SELECT
                u.id,
                u.username,
                u.email,
                u.password,
                u.is_active,
                ap.name AS full_name,
                NULL AS profile_status
             FROM users u
             LEFT JOIN admin_profiles ap ON ap.user_id = u.id
             WHERE u.role = :role AND u.username = :username
             LIMIT 1'
        );
        $stmt->execute([
            ':role' => 'admin',
            ':username' => $username,
        ]);
    } else {
        $stmt = $pdo->prepare(
            'SELECT
                u.id,
                u.username,
                u.email,
                u.password,
                u.is_active,
                CONCAT(dp.first_name, " ", dp.last_name) AS full_name,
                dp.status AS profile_status
             FROM users u
             LEFT JOIN dean_profiles dp ON dp.user_id = u.id
             WHERE u.role = :role AND u.username = :username
             LIMIT 1'
        );
        $stmt->execute([
            ':role' => 'dean',
            ':username' => $username,
        ]);
    }

    $row = $stmt->fetch();

    return $row ?: null;
}

try {
    $user = loadUserByRole($pdo, $role, $username);
    if (!$user) {
        redirect_login('error', 'Invalid username or password.');
    }

    if (!verifyPassword($password, (string)($user['password'] ?? ''))) {
        redirect_login('error', 'Invalid username or password.');
    }

    $isActive = (int)($user['is_active'] ?? 0) === 1;
    if (!$isActive) {
        redirect_login('error', 'Your account is disabled. Please contact admin.');
    }

    $profileStatus = strtolower((string)($user['profile_status'] ?? ''));
    if ($role === 'student') {
        if ($profileStatus === 'pending') {
            redirect_login('error', 'Your account is pending approval by admin.');
        }
        if ($profileStatus === 'inactive') {
            redirect_login('error', 'Your account is not active. Please contact admin.');
        }
    }

    if ($role === 'dean' && $profileStatus === 'inactive') {
        redirect_login('error', 'Your dean account is inactive. Please contact admin.');
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['role'] = $role;
    $_SESSION['username'] = (string)$user['username'];
    $_SESSION['email'] = (string)$user['email'];
    if ($role === 'student') {
        $_SESSION['full_name'] = trim(((string)$user['first_name']) . ' ' . ((string)$user['last_name']));
    } else {
        $fallbackName = (string)$user['username'];
        $_SESSION['full_name'] = trim((string)$user['full_name']) !== '' ? (string)$user['full_name'] : $fallbackName;
    }

    if ($role === 'admin') {
        header('Location: admin/admindashboard.php');
    } elseif ($role === 'dean') {
        header('Location: dean/dean_dashboard.php');
    } else {
        header('Location: student/student_dashboard.php');
    }
    exit;
} catch (PDOException $e) {
    $message = 'Login failed. Please try again.';

    // Most likely the target table does not exist yet.
    if ($e->getCode() === '42S02') {
        $message = 'No accounts found yet for this role.';
    }

    redirect_login('error', $message);
}
