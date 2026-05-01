<?php
declare(strict_types=1);

require_once __DIR__ . '/db_connection.php';

function redirect_forgot(string $type, string $msg, array $extra = []): void
{
    $query = array_merge([
        'status' => $type,
        'msg' => $msg,
    ], $extra);

    header('Location: forgotpassword.php?' . http_build_query($query));
    exit;
}

function column_exists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS count
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = :table
           AND COLUMN_NAME = :column'
    );
    $stmt->execute([
        ':table' => $table,
        ':column' => $column,
    ]);
    $row = $stmt->fetch();

    return (int)($row['count'] ?? 0) > 0;
}

function ensure_reset_columns(PDO $pdo): void
{
    if (!column_exists($pdo, 'users', 'reset_token_hash')) {
        $pdo->exec('ALTER TABLE users ADD COLUMN reset_token_hash VARCHAR(64) NULL');
    }

    if (!column_exists($pdo, 'users', 'reset_token_expires_at')) {
        $pdo->exec('ALTER TABLE users ADD COLUMN reset_token_expires_at DATETIME NULL');
    }
}

function app_base_url(): string
{
    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (isset($_SERVER['SERVER_PORT']) && (string)$_SERVER['SERVER_PORT'] === '443')
    );
    $scheme = $isHttps ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    $scriptDir = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/')));
    $scriptDir = rtrim($scriptDir, '/');

    return $scheme . '://' . $host . ($scriptDir !== '' ? $scriptDir : '');
}

function smtp_read_response($socket): string
{
    $response = '';
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (strlen($line) < 4 || $line[3] !== '-') {
            break;
        }
    }

    return $response;
}

function smtp_send_command($socket, string $command, array $expectedCodes): bool
{
    if (fwrite($socket, $command . "\r\n") === false) {
        return false;
    }

    $response = smtp_read_response($socket);
    if ($response === '' || strlen($response) < 3) {
        return false;
    }

    $code = (int)substr($response, 0, 3);
    return in_array($code, $expectedCodes, true);
}

function send_reset_email(string $recipientEmail, string $resetUrl): bool
{
    $smtpHost = trim((string)(getenv('SMTP_HOST') ?: ''));
    $smtpPort = (int)(getenv('SMTP_PORT') ?: 587);
    $smtpUser = trim((string)(getenv('SMTP_USER') ?: ''));
    $smtpPass = (string)(getenv('SMTP_PASS') ?: '');
    $smtpSecure = strtolower(trim((string)(getenv('SMTP_SECURE') ?: 'tls')));
    $fromEmail = trim((string)(getenv('SMTP_FROM_EMAIL') ?: $smtpUser));
    $fromName = trim((string)(getenv('SMTP_FROM_NAME') ?: 'VOICE Support'));

    if ($smtpHost === '' || $smtpUser === '' || $smtpPass === '' || $fromEmail === '') {
        return false;
    }

    $subject = 'VOICE Password Reset';
    $message = "Hello,\n\n";
    $message .= "We received a request to reset your VOICE account password.\n";
    $message .= "Use the link below to set a new password:\n\n";
    $message .= $resetUrl . "\n\n";
    $message .= "This link will expire in 1 hour.\n";
    $message .= "If you did not request this, you can ignore this email.\n\n";
    $message .= "- VOICE Support";

    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
    $messageData = "Date: " . date('r') . "\r\n";
    $messageData .= "From: {$encodedFromName} <{$fromEmail}>\r\n";
    $messageData .= "To: <{$recipientEmail}>\r\n";
    $messageData .= "Subject: {$encodedSubject}\r\n";
    $messageData .= "MIME-Version: 1.0\r\n";
    $messageData .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $messageData .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $messageData .= $message . "\r\n";

    $transport = $smtpSecure === 'ssl' ? 'ssl://' . $smtpHost : $smtpHost;
    $socket = @stream_socket_client(
        $transport . ':' . $smtpPort,
        $errno,
        $errstr,
        20,
        STREAM_CLIENT_CONNECT
    );

    if (!$socket) {
        return false;
    }

    stream_set_timeout($socket, 20);

    if (!smtp_send_command($socket, '', [220])) {
        fclose($socket);
        return false;
    }

    if (!smtp_send_command($socket, 'EHLO localhost', [250])) {
        if (!smtp_send_command($socket, 'HELO localhost', [250])) {
            fclose($socket);
            return false;
        }
    }

    if ($smtpSecure === 'tls') {
        if (!smtp_send_command($socket, 'STARTTLS', [220])) {
            fclose($socket);
            return false;
        }

        if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($socket);
            return false;
        }

        if (!smtp_send_command($socket, 'EHLO localhost', [250])) {
            fclose($socket);
            return false;
        }
    }

    if (!smtp_send_command($socket, 'AUTH LOGIN', [334])) {
        fclose($socket);
        return false;
    }

    if (!smtp_send_command($socket, base64_encode($smtpUser), [334])) {
        fclose($socket);
        return false;
    }

    if (!smtp_send_command($socket, base64_encode($smtpPass), [235])) {
        fclose($socket);
        return false;
    }

    if (!smtp_send_command($socket, 'MAIL FROM:<' . $fromEmail . '>', [250])) {
        fclose($socket);
        return false;
    }

    if (!smtp_send_command($socket, 'RCPT TO:<' . $recipientEmail . '>', [250, 251])) {
        fclose($socket);
        return false;
    }

    if (!smtp_send_command($socket, 'DATA', [354])) {
        fclose($socket);
        return false;
    }

    $safeData = str_replace("\n.", "\n..", $messageData);
    if (fwrite($socket, $safeData . "\r\n.\r\n") === false) {
        fclose($socket);
        return false;
    }

    $dataResponse = smtp_read_response($socket);
    if ((int)substr($dataResponse, 0, 3) !== 250) {
        fclose($socket);
        return false;
    }

    smtp_send_command($socket, 'QUIT', [221]);
    fclose($socket);
    return true;
}

$status = trim((string)($_GET['status'] ?? ''));
$message = trim((string)($_GET['msg'] ?? ''));
$token = trim((string)($_GET['token'] ?? ''));

if (!in_array($status, ['success', 'error'], true)) {
    $status = '';
    $message = '';
}

$isResetMode = false;
$tokenError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        ensure_reset_columns($pdo);

        if (isset($_POST['request_reset'])) {
            $email = trim((string)($_POST['email'] ?? ''));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                redirect_forgot('error', 'Please enter a valid email address.');
            }

            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email AND is_active = 1 LIMIT 1');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user) {
                $rawToken = bin2hex(random_bytes(32));
                $hashedToken = hash('sha256', $rawToken);
                $expiresAt = date('Y-m-d H:i:s', time() + 3600);

                $update = $pdo->prepare(
                    'UPDATE users
                     SET reset_token_hash = :token_hash,
                         reset_token_expires_at = :expires_at
                     WHERE id = :id'
                );
                $update->execute([
                    ':token_hash' => $hashedToken,
                    ':expires_at' => $expiresAt,
                    ':id' => (int)$user['id'],
                ]);

                $resetUrl = app_base_url() . '/forgotpassword.php?token=' . urlencode($rawToken);
                if (!send_reset_email($email, $resetUrl)) {
                    redirect_forgot('error', 'Unable to send reset email right now. Please try again later.');
                }
            }

            redirect_forgot(
                'success',
                'If the email exists in our system, a password reset link has been sent.'
            );
        }

        if (isset($_POST['submit_reset'])) {
            $postedToken = trim((string)($_POST['token'] ?? ''));
            $newPassword = (string)($_POST['password'] ?? '');
            $confirmPassword = (string)($_POST['confirm_password'] ?? '');

            if (!preg_match('/^[a-f0-9]{64}$/i', $postedToken)) {
                redirect_forgot('error', 'Invalid or expired reset token.');
            }

            if (strlen($newPassword) < 8) {
                redirect_forgot('error', 'Password must be at least 8 characters long.', ['token' => $postedToken]);
            }

            if ($newPassword !== $confirmPassword) {
                redirect_forgot('error', 'Passwords do not match.', ['token' => $postedToken]);
            }

            $hashedToken = hash('sha256', $postedToken);
            $userStmt = $pdo->prepare(
                'SELECT id
                 FROM users
                 WHERE reset_token_hash = :token_hash
                   AND reset_token_expires_at IS NOT NULL
                   AND reset_token_expires_at >= NOW()
                   AND is_active = 1
                 LIMIT 1'
            );
            $userStmt->execute([':token_hash' => $hashedToken]);
            $user = $userStmt->fetch();

            if (!$user) {
                redirect_forgot('error', 'Invalid or expired reset token.');
            }

            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $update = $pdo->prepare(
                'UPDATE users
                 SET password = :password,
                     reset_token_hash = NULL,
                     reset_token_expires_at = NULL
                 WHERE id = :id'
            );
            $update->execute([
                ':password' => $passwordHash,
                ':id' => (int)$user['id'],
            ]);

            $query = http_build_query([
                'status' => 'success',
                'msg' => 'Password reset successfully. Please log in with your new password.',
            ]);
            header('Location: login.php?' . $query);
            exit;
        }
    } catch (Throwable $e) {
        redirect_forgot('error', 'Unable to process your request right now. Please try again.');
    }
}

if ($token !== '') {
    try {
        ensure_reset_columns($pdo);

        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            $tokenError = 'Invalid reset link.';
        } else {
            $stmt = $pdo->prepare(
                'SELECT id
                 FROM users
                 WHERE reset_token_hash = :token_hash
                   AND reset_token_expires_at IS NOT NULL
                   AND reset_token_expires_at >= NOW()
                   AND is_active = 1
                 LIMIT 1'
            );
            $stmt->execute([':token_hash' => hash('sha256', $token)]);
            $isResetMode = (bool)$stmt->fetch();

            if (!$isResetMode) {
                $tokenError = 'Reset link is invalid or has already expired.';
            }
        }
    } catch (Throwable $e) {
        $tokenError = 'Unable to validate reset link right now.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password - VOICE</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>

<style>
/* Keeping your exact original CSS for a seamless transition */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #6d28d9 0%, #4a1a7a 100%);
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
    overflow: hidden;
}

@keyframes slideUpFade {
    0% { opacity: 0; transform: translateY(20px); }
    100% { opacity: 1; transform: translateY(0); }
}

.login-card {
    background-color: #ffffff;
    padding: 35px 30px;
    border-radius: 16px;
    box-shadow: 0px 10px 30px rgba(0, 0, 0, 0.2);
    width: 400px;
    display: flex;
    flex-direction: column;
    animation: slideUpFade 0.5s ease-out forwards;
    position: relative;
    overflow: hidden;
}

/* --- THE BLUE TOP LINE CSS HAS BEEN REMOVED FROM HERE --- */

.login-header {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin-bottom: 25px;
}

.logo-container {
    display: flex;
    align-items: center;
    gap: 10px;
}

.logo-container img {
    width: 38px;
    height: 38px;
    object-fit: contain;
}

.logo-container h2 {
    margin: 0;
    color: #2c3e50; 
    font-size: 28px;
    font-weight: 700;
    letter-spacing: 1.5px;
}

.login-subtitle {
    color: #666;
    font-size: 11.5px;
    font-weight: 400;
    text-align: center;
    line-height: 1.4;
    padding: 0 5px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 6px;
    font-weight: 500;
    font-size: 12.5px;
    color: #555;
}

.input-wrapper {
    position: relative;
    display: flex;
    align-items: center;
}

.icon-left {
    position: absolute;
    left: 15px;
    font-size: 19px;
    color: #aaa;
    transition: 0.3s;
    pointer-events: none;
}

.input-wrapper input {
    width: 100%;
    padding: 11px 40px 11px 42px;
    border-radius: 8px;
    border: 1px solid #e1e5eb;
    background: #f8fafc;
    font-size: 13.5px;
    font-family: 'Poppins', sans-serif;
    color: #333;
    outline: none;
    transition: all 0.3s ease;
}

.input-wrapper input:focus {
    border-color: #6d28d9;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(79,140,255,0.1);
}

.input-wrapper input:focus ~ .icon-left {
    color: #4F8CFF;
}

.login-btn {
    width: 100%;
    background-color: #6d28d9;
    color: white;
    border: none;
    font-weight: 600;
    cursor: pointer;
    font-size: 14.5px;
    padding: 12px;
    border-radius: 8px;
    transition: all 0.3s ease;
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
    margin-top: 15px;
}

.login-btn:hover {
    background-color: #3b6fd1;
    box-shadow: 0 6px 15px rgba(79, 140, 255, 0.4);
    transform: translateY(-2px);
}

.login-btn:active {
    transform: translateY(0);
}

.create-account-link {
    text-align: center;
    margin-top: 18px;
    font-size: 12.5px;
    color: #666;
}

.create-account-link a {
    color: #6d28d9;
    text-decoration: none;
    font-weight: 600;
    transition: 0.2s;
    margin-left: 4px;
}

.create-account-link a:hover {
    text-decoration: underline;
    color: #1e5bbd;
}

.status-banner {
    border-radius: 8px;
    padding: 10px 12px;
    font-size: 12px;
    margin-bottom: 15px;
}

.status-success {
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    color: #065f46;
}

.status-error {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #991b1b;
}

</style>
</head>
<body>

<div class="login-card">
    
    <div class="login-header">
        <div class="logo-container">
            <img src="assets/images/logo.png" alt="VOICE Logo">
            <h2>VOICE</h2>
        </div>
        <p class="login-subtitle">Enter your registered email address and we'll send you instructions to reset your password.</p>
    </div>

    <?php if ($status !== '' && $message !== ''): ?>
        <div class="status-banner <?php echo $status === 'success' ? 'status-success' : 'status-error'; ?>">
            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <?php if ($tokenError !== ''): ?>
        <div class="status-banner status-error">
            <?php echo htmlspecialchars($tokenError, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <?php if ($isResetMode): ?>
    <form action="forgotpassword.php" method="POST">

        <input type="hidden" name="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">

        <div class="form-group">
            <label for="password">New Password</label>
            <div class="input-wrapper">
                <input type="password" id="password" name="password" placeholder="Enter new password" minlength="8" required>
                <i class='bx bx-lock-alt icon-left'></i>
            </div>
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm New Password</label>
            <div class="input-wrapper">
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password" minlength="8" required>
                <i class='bx bx-lock-alt icon-left'></i>
            </div>
        </div>

        <button type="submit" name="submit_reset" value="1" class="login-btn">
            Update Password <i class='bx bx-check-shield'></i>
        </button>

        <div class="create-account-link">
            Back to <a href="login.php">Login</a>
        </div>
    </form>
    <?php else: ?>

    <form action="forgotpassword.php" method="POST">

        <div class="form-group">
            <label for="email">Email Address</label>
            <div class="input-wrapper">
                <input type="email" id="email" name="email" placeholder="Enter your email address" required>
                <i class='bx bx-envelope icon-left'></i>
            </div>
        </div>

        <button type="submit" name="request_reset" value="1" class="login-btn">
            Send Reset Link <i class='bx bx-paper-plane'></i>
        </button>
        
        <div class="create-account-link">
            Remember your password? <a href="login.php">Back to Login</a>
        </div>
    </form>
    <?php endif; ?>

</div>

</body>
</html>