<?php
$registered = isset($_GET['registered']) && $_GET['registered'] === '1';
$status = $_GET['status'] ?? '';
$msg = trim((string)($_GET['msg'] ?? ''));

if (!in_array($status, ['error', 'success'], true)) {
    $status = '';
    $msg = '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>VOICE - BISU Balilihan</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #4F8CFF 0%, #1e5bbd 100%);
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
    overflow: hidden;
}

/* Entrance Animation */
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

.login-card::before {
    content: none;
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 5px;
    background: linear-gradient(90deg, #4F8CFF, #82aeff);
}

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
    margin-bottom: 16px;
}

.form-group label {
    display: block;
    margin-bottom: 6px;
    font-weight: 500;
    font-size: 12.5px;
    color: #555;
}

/* Input Wrappers */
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

.input-wrapper input,
.input-wrapper select {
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

.input-wrapper select {
    cursor: pointer;
    appearance: none;
}

.select-arrow {
    position: absolute;
    right: 15px;
    font-size: 18px;
    color: #aaa;
    pointer-events: none; 
}

.toggle-password {
    position: absolute;
    right: 15px;
    font-size: 19px;
    color: #aaa;
    cursor: pointer;
    transition: 0.3s;
}

.toggle-password:hover {
    color: #4F8CFF;
}

/* Focus States */
.input-wrapper input:focus,
.input-wrapper select:focus {
    border-color: #4F8CFF;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(79,140,255,0.1);
}

.input-wrapper input:focus ~ .icon-left,
.input-wrapper select:focus ~ .icon-left {
    color: #4F8CFF;
}

.password-options {
    display: flex;
    justify-content: flex-end;
    margin-top: 6px;
}

.forgot-password {
    color: #4F8CFF;
    font-size: 11.5px;
    text-decoration: none;
    font-weight: 500;
    transition: 0.2s;
}

.forgot-password:hover {
    text-decoration: underline;
    color: #1e5bbd;
}

/* Login Button */
.login-btn {
    width: 100%;
    background-color: #4F8CFF;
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
    margin-top: 5px;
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
    color: #4F8CFF;
    text-decoration: none;
    font-weight: 600;
    transition: 0.2s;
    margin-left: 4px;
}

.create-account-link a:hover {
    text-decoration: underline;
    color: #1e5bbd;
}

.flash-success {
    margin-bottom: 14px;
    padding: 10px 12px;
    border-radius: 8px;
    background: #e8f9f0;
    border: 1px solid #b7ebce;
    color: #1f7a45;
    font-size: 12px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.flash-error {
    margin-bottom: 14px;
    padding: 10px 12px;
    border-radius: 8px;
    background: #fff1f1;
    border: 1px solid #ffd1d1;
    color: #b42318;
    font-size: 12px;
    display: flex;
    align-items: center;
    gap: 8px;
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
        <p class="login-subtitle">A web-based information system for managing student complaints and suggestions at BISU Balilihan Campus</p>
    </div>

    <?php if ($registered): ?>
    <div class="flash-success">
        <i class='bx bx-check-circle'></i>
        Account created successfully. You can now sign in.
    </div>
    <?php endif; ?>

    <?php if ($status === 'error' && $msg !== ''): ?>
    <div class="flash-error">
        <i class='bx bx-error-circle'></i>
        <?php echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'); ?>
    </div>
    <?php endif; ?>

    <form action="loginprocess.php" method="POST">

        <div class="form-group">
            <label for="role">Login as</label>
            <div class="input-wrapper">
                <select id="role" name="role" required>
                    <option value="admin">Administrator</option>
                    <option value="dean">Dean</option>
                    <option value="student" selected>Student</option>
                </select>
                <i class='bx bx-badge-check icon-left'></i>
                <i class='bx bx-chevron-down select-arrow'></i>
            </div>
        </div>

        <div class="form-group">
            <label for="username">Username</label>
            <div class="input-wrapper">
                <input type="text" id="username" name="username" placeholder="Enter your username" required>
                <i class='bx bx-user icon-left'></i>
            </div>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <div class="input-wrapper">
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
                <i class='bx bx-lock-alt icon-left'></i>
                <i class='bx bx-hide toggle-password' id="togglePassword"></i>
            </div>
            <div class="password-options">
                <a href="forgotpassword.php" class="forgot-password">Forgot Password?</a>
            </div>
        </div>

        <button type="submit" name="login" value="1" class="login-btn">
            Sign In <i class='bx bx-right-arrow-alt'></i>
        </button>
        
        <div class="create-account-link">
            New here? <a href="student/student_createaccount.php">Create Student Account</a>
        </div>
    </form>

</div>

<script>
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');

    togglePassword.addEventListener('click', function () {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        
        this.classList.toggle('bx-show');
        this.classList.toggle('bx-hide');
    });
</script>

</body>
</html>