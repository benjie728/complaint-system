<?php
$status = $_GET['status'] ?? '';
$msg = $_GET['msg'] ?? '';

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
<title>VOICE - Create Student Account</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

:root {
    --blue: #6d28d9;
    --blue-dark: #5d1fa0;
    --blue-light: #f5f3f7;
    --green: #28c76f;
    --red: #ff4f4f;
    --text-dark: #1a2340;
    --text-mid: #4a5568;
    --text-light: #8a96a8;
    --border: #e2e8f4;
    --bg-input: #f7f9fc;
}

body {
    font-family: 'Poppins', sans-serif;
    background: #f0f4fb;
    min-height: 100vh;
    display: flex;
    align-items: stretch;
    overflow-x: hidden;
}

/* ===== LAYOUT ===== */
.page-wrapper {
    display: flex;
    width: 100%;
    min-height: 100vh;
}

/* ===== LEFT PANEL ===== */
.left-panel {
    width: 380px;
    flex-shrink: 0;
    background: linear-gradient(160deg, #4a1a7a 0%, #5d1fa0 50%, #6d28d9 100%);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 48px 40px;
    position: relative;
    overflow: hidden;
}

.left-panel::before {
    content: '';
    position: absolute;
    width: 340px;
    height: 340px;
    border-radius: 50%;
    border: 60px solid rgba(255,255,255,0.06);
    top: -80px;
    right: -120px;
}

.left-panel::after {
    content: '';
    position: absolute;
    width: 220px;
    height: 220px;
    border-radius: 50%;
    border: 40px solid rgba(255,255,255,0.07);
    bottom: 60px;
    left: -70px;
}

.panel-brand {
    position: relative;
    z-index: 1;
}

.panel-logo {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 40px;
}

.panel-logo img {
    width: 42px;
    height: 42px;
    object-fit: contain;
    filter: brightness(0) invert(1);
    opacity: 0.95;
}

.panel-logo-name {
    font-size: 26px;
    font-weight: 700;
    color: #fff;
    letter-spacing: 2px;
}

.panel-headline {
    font-size: 28px;
    font-weight: 700;
    color: #fff;
    line-height: 1.3;
    margin-bottom: 16px;
}

.panel-headline span {
    color: #a8c8ff;
}

.panel-desc {
    font-size: 13px;
    color: rgba(255,255,255,0.68);
    line-height: 1.7;
    margin-bottom: 40px;
}

.panel-features {
    display: flex;
    flex-direction: column;
    gap: 16px;
    position: relative;
    z-index: 1;
}

.feature-item {
    display: flex;
    align-items: flex-start;
    gap: 14px;
}

.feature-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: rgba(255,255,255,0.12);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.feature-icon i {
    font-size: 20px;
    color: #a8c8ff;
}

.feature-text h4 {
    font-size: 13px;
    font-weight: 600;
    color: #fff;
    margin-bottom: 2px;
}

.feature-text p {
    font-size: 11.5px;
    color: rgba(255,255,255,0.55);
    line-height: 1.5;
}

.panel-footer {
    position: relative;
    z-index: 1;
    font-size: 11.5px;
    color: rgba(255,255,255,0.4);
    padding-top: 30px;
    border-top: 1px solid rgba(255,255,255,0.1);
}

/* ===== RIGHT PANEL ===== */
.right-panel {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px 30px;
    background: #f0f4fb;
    overflow-y: auto;
}

.form-card {
    width: 100%;
    max-width: 520px;
    background: #fff;
    border-radius: 20px;
    padding: 38px 40px;
    box-shadow: 0 4px 30px rgba(30,60,120,0.08);
    animation: fadeUp 0.45s ease-out both;
}

@keyframes fadeUp {
    from { opacity: 0; transform: translateY(18px); }
    to   { opacity: 1; transform: translateY(0); }
}

.form-top {
    margin-bottom: 28px;
}

.form-top h2 {
    font-size: 22px;
    font-weight: 700;
    color: var(--text-dark);
    margin-bottom: 5px;
}

.form-top p {
    font-size: 12.5px;
    color: var(--text-light);
}

/* ===== STEP INDICATOR ===== */
.step-indicator {
    display: flex;
    align-items: center;
    margin-bottom: 28px;
}

.step {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 5px;
    flex-shrink: 0;
}

.step-circle {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #eef2fa;
    color: var(--text-light);
    font-size: 13px;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2px solid var(--border);
    transition: all 0.3s ease;
}

.step-label {
    font-size: 10px;
    color: var(--text-light);
    font-weight: 500;
    white-space: nowrap;
    transition: all 0.3s ease;
}

.step.active .step-circle {
    background: var(--blue);
    color: #fff;
    border-color: var(--blue);
    box-shadow: 0 0 0 4px rgba(109,40,217,0.18);
}
.step.active .step-label { color: var(--blue); font-weight: 600; }

.step.completed .step-circle {
    background: var(--green);
    color: #fff;
    border-color: var(--green);
}
.step.completed .step-label { color: var(--green); font-weight: 600; }

.step-line {
    flex: 1;
    height: 2px;
    background: var(--border);
    margin: 0 8px 18px;
    max-width: 80px;
    transition: background 0.3s;
}
.step-line.done { background: var(--green); }

/* ===== FORM ELEMENTS ===== */
.form-section {
    display: none;
    animation: fadeUp 0.3s ease-out both;
}
.form-section.active { display: block; }

.section-title {
    font-size: 11.5px;
    font-weight: 600;
    color: var(--blue);
    text-transform: uppercase;
    letter-spacing: 0.9px;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 7px;
}

.form-row {
    display: flex;
    gap: 14px;
}
.form-row .form-group { flex: 1; }

.form-group { margin-bottom: 14px; }

.form-group label {
    display: block;
    margin-bottom: 6px;
    font-weight: 500;
    font-size: 12px;
    color: var(--text-mid);
}

.required-star { color: var(--red); margin-left: 2px; }

.input-wrapper {
    position: relative;
    display: flex;
    align-items: center;
}

.icon-left {
    position: absolute;
    left: 13px;
    font-size: 18px;
    color: #b8c4d8;
    pointer-events: none;
    transition: 0.3s;
}

.input-wrapper input,
.input-wrapper select {
    width: 100%;
    padding: 10px 38px 10px 40px;
    border-radius: 9px;
    border: 1.5px solid var(--border);
    background: var(--bg-input);
    font-size: 13px;
    font-family: 'Poppins', sans-serif;
    color: var(--text-dark);
    outline: none;
    transition: all 0.25s ease;
}

.input-wrapper select {
    cursor: pointer;
    appearance: none;
}

.input-wrapper input:focus,
.input-wrapper select:focus {
    border-color: var(--blue);
    background: #fff;
    box-shadow: 0 0 0 3px rgba(109,40,217,0.12);
}

/* Input validation states */
.input-wrapper input.input-valid {
    border-color: var(--green);
    background: #fff;
}
.input-wrapper input.input-invalid {
    border-color: var(--red);
    background: #fff9f9;
}

.select-arrow {
    position: absolute;
    right: 13px;
    font-size: 17px;
    color: #b8c4d8;
    pointer-events: none;
}

.toggle-password {
    position: absolute;
    right: 13px;
    font-size: 18px;
    color: #b8c4d8;
    cursor: pointer;
    transition: 0.3s;
}
.toggle-password:hover { color: var(--blue); }

.field-hint {
    font-size: 10.5px;
    color: var(--text-light);
    margin-top: 4px;
}

/* ===== EMAIL BADGE — BISU domain notice ===== */
.email-domain-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: #e8f4ff;
    border: 1px solid #b8d9ff;
    color: var(--blue-dark);
    border-radius: 6px;
    font-size: 10.5px;
    font-weight: 600;
    padding: 3px 9px;
    margin-top: 5px;
    letter-spacing: 0.3px;
}
.email-domain-badge i { font-size: 13px; color: var(--blue); }

/* Inline email validation feedback */
.email-feedback {
    font-size: 10.5px;
    margin-top: 5px;
    font-weight: 500;
    display: none;
    align-items: center;
    gap: 5px;
}
.email-feedback.show { display: flex; }
.email-feedback.ok  { color: var(--green); }
.email-feedback.no  { color: var(--red); }

/* Password strength */
.password-strength { margin-top: 7px; }
.strength-bar { display: flex; gap: 4px; margin-bottom: 4px; }
.strength-seg {
    flex: 1; height: 3px; border-radius: 99px;
    background: var(--border); transition: background 0.3s;
}
.strength-label { font-size: 10.5px; color: var(--text-light); font-weight: 500; }

.match-hint { font-size: 10.5px; margin-top: 5px; font-weight: 500; display: none; }
.match-hint.ok { color: var(--green); display: block; }
.match-hint.no { color: var(--red); display: block; }

/* Agreement */
.agreement-box {
    background: var(--bg-input);
    border: 1.5px solid var(--border);
    border-radius: 10px;
    padding: 13px 15px;
    margin-bottom: 14px;
}
.agreement-box label {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    cursor: pointer;
    font-size: 12px;
    color: var(--text-mid);
    line-height: 1.55;
}
.agreement-box input[type="checkbox"] {
    margin-top: 2px;
    width: 15px;
    height: 15px;
    accent-color: var(--blue);
    flex-shrink: 0;
}
.agreement-box a { color: var(--blue); text-decoration: none; font-weight: 500; }
.agreement-box a:hover { text-decoration: underline; }

/* Error message */
.error-msg {
    background: #fff1f1;
    border: 1.5px solid #ffcdd2;
    color: #d32f2f;
    border-radius: 9px;
    padding: 10px 14px;
    font-size: 12px;
    margin-bottom: 14px;
    display: none;
    align-items: center;
    gap: 8px;
}
.error-msg.show { display: flex; }

/* ===== BUTTONS ===== */
.btn-row {
    display: flex;
    gap: 10px;
    margin-top: 6px;
}

.btn-back {
    flex: 0 0 auto;
    background: #f0f4fb;
    color: var(--blue);
    border: 1.5px solid #d5e3ff;
    font-weight: 600;
    cursor: pointer;
    font-size: 13px;
    padding: 11px 18px;
    border-radius: 9px;
    transition: all 0.25s ease;
    display: flex;
    align-items: center;
    gap: 6px;
    font-family: 'Poppins', sans-serif;
}
.btn-back:hover { background: #dce9ff; border-color: var(--blue); }

.btn-next, .btn-submit {
    flex: 1;
    background: linear-gradient(135deg, var(--blue), var(--blue-dark));
    color: #fff;
    border: none;
    font-weight: 600;
    cursor: pointer;
    font-size: 14px;
    padding: 12px;
    border-radius: 9px;
    transition: all 0.25s ease;
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
    font-family: 'Poppins', sans-serif;
    box-shadow: 0 4px 14px rgba(109,40,217,0.3);
}
.btn-next:hover, .btn-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 7px 20px rgba(109,40,217,0.42);
}
.btn-next:active, .btn-submit:active { transform: translateY(0); }

/* Login link */
.login-link {
    text-align: center;
    margin-top: 20px;
    font-size: 12.5px;
    color: var(--text-light);
}
.login-link a {
    color: var(--blue);
    text-decoration: none;
    font-weight: 600;
    margin-left: 4px;
    transition: 0.2s;
}
.login-link a:hover { text-decoration: underline; }

/* ===== SUCCESS ===== */
.success-section {
    display: none;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 10px 0 5px;
    animation: fadeUp 0.4s ease-out both;
}
.success-section.active { display: flex; }

.success-icon {
    width: 76px;
    height: 76px;
    background: linear-gradient(135deg, var(--green), #48da89);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 18px;
    box-shadow: 0 8px 24px rgba(40,199,111,0.3);
}
.success-icon i { font-size: 38px; color: #fff; }
.success-title { font-size: 20px; font-weight: 700; color: var(--text-dark); margin-bottom: 10px; }
.success-msg { font-size: 13px; color: var(--text-light); line-height: 1.65; margin-bottom: 24px; }

.btn-go-login {
    background: linear-gradient(135deg, var(--blue), var(--blue-dark));
    color: #fff;
    border: none;
    font-weight: 600;
    cursor: pointer;
    font-size: 14px;
    padding: 12px 30px;
    border-radius: 9px;
    transition: all 0.25s ease;
    display: flex;
    align-items: center;
    gap: 8px;
    font-family: 'Poppins', sans-serif;
    text-decoration: none;
    box-shadow: 0 4px 14px rgba(109,40,217,0.3);
}
.btn-go-login:hover {
    transform: translateY(-2px);
    box-shadow: 0 7px 20px rgba(109,40,217,0.42);
}

/* ===== RESPONSIVE ===== */
@media (max-width: 820px) {
    .left-panel { display: none; }
    .right-panel { padding: 30px 16px; }
    .form-card { padding: 30px 22px; }
}
</style>
</head>
<body>

<div class="page-wrapper">

    <!-- ===== LEFT BRAND PANEL ===== -->
    <div class="left-panel">
        <div class="panel-brand">
            <div class="panel-logo">
                <img src="../assets/images/logo.png" alt="VOICE Logo">
                <span class="panel-logo-name">VOICE</span>
            </div>

            <h2 class="panel-headline">Your voice<br><span>matters here.</span></h2>
            <p class="panel-desc">
                VOICE is the official student feedback platform of BISU Balilihan Campus — a safe, organized space to raise concerns and spark change.
            </p>

            <div class="panel-features">
                <div class="feature-item">
                    <div class="feature-icon"><i class='bx bx-shield-quarter'></i></div>
                    <div class="feature-text">
                        <h4>Safe &amp; Confidential</h4>
                        <p>Your identity is protected. Submit with confidence.</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><i class='bx bx-timer'></i></div>
                    <div class="feature-text">
                        <h4>Track in Real-Time</h4>
                        <p>Follow the status of your submitted concerns live.</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><i class='bx bx-message-rounded-check'></i></div>
                    <div class="feature-text">
                        <h4>Direct to the Right People</h4>
                        <p>Complaints reach deans and admins instantly.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="panel-footer">
            © 2025 BISU Balilihan Campus — VOICE System
        </div>
    </div>

    <!-- ===== RIGHT FORM PANEL ===== -->
    <div class="right-panel">
        <div class="form-card">

            <div class="form-top">
                <h2>Create your account</h2>
                <p>Fill in the details below to get started. It only takes a minute.</p>
            </div>

            <!-- Step Indicator -->
            <div class="step-indicator" id="stepIndicator">
                <div class="step active" id="step-dot-1">
                    <div class="step-circle">1</div>
                    <span class="step-label">Personal</span>
                </div>
                <div class="step-line" id="line-1"></div>
                <div class="step" id="step-dot-2" style="opacity:0.45">
                    <div class="step-circle">2</div>
                    <span class="step-label">Academic</span>
                </div>
                <div class="step-line" id="line-2"></div>
                <div class="step" id="step-dot-3" style="opacity:0.45">
                    <div class="step-circle">3</div>
                    <span class="step-label">Account</span>
                </div>
            </div>

            <!-- Error Message -->
            <div class="error-msg" id="errorMsg">
                <i class='bx bx-error-circle'></i>
                <span id="errorText">Please fill in all required fields.</span>
            </div>

            <form action="registerprocess.php" method="POST" id="registerForm">

                <!-- STEP 1: Personal Info -->
                <div class="form-section active" id="section1">
                    <div class="section-title"><i class='bx bx-user-circle'></i> Personal Information</div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="first_name">First Name <span class="required-star">*</span></label>
                            <div class="input-wrapper">
                                <input type="text" id="first_name" name="first_name" placeholder="e.g. Juan" required>
                                <i class='bx bx-user icon-left'></i>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="last_name">Last Name <span class="required-star">*</span></label>
                            <div class="input-wrapper">
                                <input type="text" id="last_name" name="last_name" placeholder="e.g. Dela Cruz" required>
                                <i class='bx bx-user icon-left'></i>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="middle_name">Middle Name</label>
                        <div class="input-wrapper">
                            <input type="text" id="middle_name" name="middle_name" placeholder="Optional">
                            <i class='bx bx-user icon-left'></i>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="gender">Gender <span class="required-star">*</span></label>
                            <div class="input-wrapper">
                                <select id="gender" name="gender" required>
                                    <option value="" disabled selected>Select gender</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Prefer not to say</option>
                                </select>
                                <i class='bx bx-transgender icon-left'></i>
                                <i class='bx bx-chevron-down select-arrow'></i>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="contact_number">Contact Number <span class="required-star">*</span></label>
                            <div class="input-wrapper">
                                <input type="tel" id="contact_number" name="contact_number" placeholder="09XXXXXXXXX" inputmode="numeric" pattern="\d{11}" maxlength="11" autocomplete="tel" required>
                                <i class='bx bx-phone icon-left'></i>
                            </div>
                        </div>
                    </div>

                    <!-- ===== EMAIL FIELD WITH BISU DOMAIN RESTRICTION ===== -->
                    <div class="form-group">
                        <label for="email">BISU Email Address <span class="required-star">*</span></label>
                        <div class="input-wrapper">
                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="yourname@bisu.edu.ph"
                                required
                                autocomplete="email"
                            >
                            <i class='bx bx-envelope icon-left'></i>
                        </div>
                        <!-- Domain badge hint shown below the field -->
                        <div class="email-domain-badge">
                            <i class='bx bx-info-circle'></i>
                            Only <strong>@bisu.edu.ph</strong> institutional emails are accepted
                        </div>
                        <!-- Live inline feedback (shown as user types) -->
                        <div class="email-feedback" id="emailFeedback"></div>
                    </div>
                    <!-- ===== END EMAIL FIELD ===== -->

                    <div class="btn-row">
                        <button type="button" class="btn-next" onclick="nextStep(1)">
                            Continue <i class='bx bx-right-arrow-alt'></i>
                        </button>
                    </div>
                </div>

                <!-- STEP 2: Academic Info -->
                <div class="form-section" id="section2">
                    <div class="section-title"><i class='bx bx-book-open'></i> Academic Information</div>

                    <div class="form-group">
                        <label for="student_id">Student ID Number <span class="required-star">*</span></label>
                        <div class="input-wrapper">
                            <input type="text" id="student_id" name="student_id" placeholder="e.g. 2024-00001" required inputmode="numeric" pattern="\d{6}" minlength="6" maxlength="6">
                            <i class='bx bx-id-card icon-left'></i>
                        </div>
                        <p class="field-hint">Your official BISU student ID number.</p>
                    </div>

                    <div class="form-group">
                        <label for="course">Course / Program <span class="required-star">*</span></label>
                        <div class="input-wrapper">
                            <select id="course" name="course" required>
                                <option value="" disabled selected>Select your course</option>
                                <option value="BSIT">Bachelor of Science in Information Technology</option>
                                <option value="BSCS">Bachelor of Science in Computer Science</option>
                                <option value="BSELECT">Bachelor of Science in Electrical Technology</option>
                                <option value="BSELEX">Bachelor of Science in Electronics Technology</option>
                                <option value="BSFPT">Bachelor of Science in Food Preparation Technology</option>
                                <option value="BSCRIM">Bachelor of Science in Criminology</option>
                            </select>
                            <i class='bx bx-book icon-left'></i>
                            <i class='bx bx-chevron-down select-arrow'></i>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="year_level">Year Level <span class="required-star">*</span></label>
                            <div class="input-wrapper">
                                <select id="year_level" name="year_level" required>
                                    <option value="" disabled selected>Select year</option>
                                    <option value="1">1st Year</option>
                                    <option value="2">2nd Year</option>
                                    <option value="3">3rd Year</option>
                                    <option value="4">4th Year</option>
                                </select>
                                <i class='bx bx-calendar icon-left'></i>
                                <i class='bx bx-chevron-down select-arrow'></i>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="section">Section <span class="required-star">*</span></label>
                            <div class="input-wrapper">
                                <input type="text" id="section" name="section" placeholder="e.g. A" required>
                                <i class='bx bx-group icon-left'></i>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="school_year">School Year <span class="required-star">*</span></label>
                        <div class="input-wrapper">
                            <select id="school_year" name="school_year" required>
                                <option value="" disabled selected>Select school year</option>
                                <option value="2024-2025">2024 - 2025</option>
                                <option value="2025-2026" selected>2025 - 2026</option>
                                <option value="2026-2027">2026 - 2027</option>
                            </select>
                            <i class='bx bx-calendar-alt icon-left'></i>
                            <i class='bx bx-chevron-down select-arrow'></i>
                        </div>
                    </div>

                    <div class="btn-row">
                        <button type="button" class="btn-back" onclick="prevStep(2)">
                            <i class='bx bx-left-arrow-alt'></i> Back
                        </button>
                        <button type="button" class="btn-next" onclick="nextStep(2)">
                            Continue <i class='bx bx-right-arrow-alt'></i>
                        </button>
                    </div>
                </div>

                <!-- STEP 3: Account Setup -->
                <div class="form-section" id="section3">
                    <div class="section-title"><i class='bx bx-lock-alt'></i> Account Setup</div>

                    <div class="form-group">
                        <label for="username">Username <span class="required-star">*</span></label>
                        <div class="input-wrapper">
                            <input type="text" id="username" name="username" placeholder="Choose a username" required>
                            <i class='bx bx-at icon-left'></i>
                        </div>
                        <p class="field-hint">At least 5 characters. No spaces allowed.</p>
                    </div>

                    <div class="form-group">
                        <label for="password">Password <span class="required-star">*</span></label>
                        <div class="input-wrapper">
                            <input type="password" id="password" name="password" placeholder="Create a strong password" required>
                            <i class='bx bx-lock-alt icon-left'></i>
                            <i class='bx bx-hide toggle-password' id="togglePassword"></i>
                        </div>
                        <div class="password-strength" id="strengthContainer" style="display:none;">
                            <div class="strength-bar">
                                <div class="strength-seg" id="seg1"></div>
                                <div class="strength-seg" id="seg2"></div>
                                <div class="strength-seg" id="seg3"></div>
                                <div class="strength-seg" id="seg4"></div>
                            </div>
                            <span class="strength-label" id="strengthLabel"></span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password <span class="required-star">*</span></label>
                        <div class="input-wrapper">
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter your password" required>
                            <i class='bx bx-lock icon-left'></i>
                            <i class='bx bx-hide toggle-password' id="toggleConfirm"></i>
                        </div>
                        <p class="match-hint" id="matchHint"></p>
                    </div>

                    <div class="agreement-box">
                        <label>
                            <input type="checkbox" id="agree" name="agree" required>
                            I agree to the <a href="#">Terms and Conditions</a> and <a href="#">Privacy Policy</a> of VOICE – BISU Balilihan.
                        </label>
                    </div>

                    <div class="btn-row">
                        <button type="button" class="btn-back" onclick="prevStep(3)">
                            <i class='bx bx-left-arrow-alt'></i> Back
                        </button>
                        <button type="submit" name="register" value="1" class="btn-submit">
                            Create Account <i class='bx bx-check-circle'></i>
                        </button>
                    </div>
                </div>

            </form>

            <!-- Success State -->
            <div class="success-section" id="successSection">
                <div class="success-icon"><i class='bx bx-check'></i></div>
                <h3 class="success-title">Account Created!</h3>
                <p class="success-msg">Your student account has been successfully registered.<br>You can now log in to VOICE and submit your complaints or suggestions.</p>
                <a href="login.php" class="btn-go-login">Go to Login <i class='bx bx-log-in'></i></a>
            </div>

            <div class="login-link" id="loginLink">
                Already have an account? <a href="../login.php">Sign In</a>
            </div>

        </div>
    </div>

</div>

<script>
    let currentStep = 1;

    // ============================================================
    // BISU EMAIL VALIDATION
    // ============================================================
    const BISU_DOMAIN = '@bisu.edu.ph';

    /**
     * Returns true only if the email is a well-formed @bisu.edu.ph address.
     */
    function isValidBisuEmail(email) {
        if (!email) return false;
        // Must end with @bisu.edu.ph (case-insensitive)
        const lower = email.trim().toLowerCase();
        if (!lower.endsWith(BISU_DOMAIN)) return false;
        // Must also pass a standard email format check
        return /^[^\s@]+@bisu\.edu\.ph$/.test(lower);
    }

    /**
     * Updates the live inline feedback element below the email field.
     */
    function updateEmailFeedback(email) {
        const feedback = document.getElementById('emailFeedback');
        const input    = document.getElementById('email');

        if (!email) {
            feedback.className = 'email-feedback';
            input.classList.remove('input-valid', 'input-invalid');
            return;
        }

        if (isValidBisuEmail(email)) {
            feedback.className = 'email-feedback show ok';
            feedback.innerHTML = "<i class='bx bx-check-circle'></i> Valid BISU institutional email";
            input.classList.add('input-valid');
            input.classList.remove('input-invalid');
        } else {
            // Give a helpful, specific message
            const lower = email.trim().toLowerCase();
            let msg = "Email must end with <strong>@bisu.edu.ph</strong>";
            if (lower.includes('@') && !lower.endsWith(BISU_DOMAIN)) {
                msg = "Only <strong>@bisu.edu.ph</strong> addresses are allowed";
            }
            feedback.className = 'email-feedback show no';
            feedback.innerHTML = "<i class='bx bx-x-circle'></i> " + msg;
            input.classList.add('input-invalid');
            input.classList.remove('input-valid');
        }
    }

    // Live feedback as the user types
    document.getElementById('email').addEventListener('input', function () {
        updateEmailFeedback(this.value.trim());
    });

    // Also validate on blur (when field loses focus)
    document.getElementById('email').addEventListener('blur', function () {
        updateEmailFeedback(this.value.trim());
    });
    // ============================================================
    // END BISU EMAIL VALIDATION
    // ============================================================


    // ============================================================
    // STEP NAVIGATION
    // ============================================================
    function nextStep(from) {
        if (!validateStep(from)) return;
        goToStep(from + 1);
    }
    function prevStep(from) { goToStep(from - 1); }

    function goToStep(step) {
        hideError();
        document.querySelectorAll('.form-section').forEach(s => s.classList.remove('active'));
        const next = document.getElementById('section' + step);
        if (next) next.classList.add('active');
        updateDots(step);
        currentStep = step;
    }

    function updateDots(step) {
        for (let i = 1; i <= 3; i++) {
            const dot = document.getElementById('step-dot-' + i);
            dot.classList.remove('active', 'completed');
            dot.style.opacity = '1';
            if (i < step) {
                dot.classList.add('completed');
                dot.querySelector('.step-circle').innerHTML = "<i class='bx bx-check' style='font-size:15px'></i>";
            } else if (i === step) {
                dot.classList.add('active');
                dot.querySelector('.step-circle').textContent = i;
            } else {
                dot.style.opacity = '0.45';
                dot.querySelector('.step-circle').textContent = i;
            }
        }
        document.getElementById('line-1').classList.toggle('done', step > 1);
        document.getElementById('line-2').classList.toggle('done', step > 2);
    }

    function validateStep(step) {
        const section = document.getElementById('section' + step);

        // Check all required fields are filled
        const required = section.querySelectorAll('input[required], select[required]');
        let valid = true;
        required.forEach(inp => { if (!inp.value.trim()) valid = false; });
        if (!valid) { showError('Please fill in all required fields.'); return false; }

        // --- Step 1: validate BISU email ---
        if (step === 1) {
            const email = document.getElementById('email').value.trim();
            const contactNumber = document.getElementById('contact_number').value.trim();

            // Email is required
            if (!email) {
                showError('Please enter your BISU email address.');
                return false;
            }

            // Contact number is required and must contain 11 digits.
            if (!/^\d{11}$/.test(contactNumber)) {
                showError('Contact Number must contain exactly 11 digits.');
                document.getElementById('contact_number').focus();
                return false;
            }

            // Must be a valid @bisu.edu.ph address
            if (!isValidBisuEmail(email)) {
                showError('Only @bisu.edu.ph institutional email addresses are accepted.');
                document.getElementById('email').focus();
                return false;
            }
        }

        // --- Step 2: student ID must be exactly 6 digits ---
        if (step === 2) {
            const studentId = document.getElementById('student_id').value.trim();
            if (!/^\d{6}$/.test(studentId)) {
                showError('Student ID Number must be exactly 6 digits.');
                document.getElementById('student_id').focus();
                return false;
            }
        }

        // --- Step 3: password rules ---
        if (step === 3) {
            const pw  = document.getElementById('password').value;
            const cpw = document.getElementById('confirm_password').value;
            if (pw.length < 6)  { showError('Password must be at least 6 characters.'); return false; }
            if (pw !== cpw)     { showError('Passwords do not match.'); return false; }
            if (!document.getElementById('agree').checked) {
                showError('You must agree to the Terms and Conditions.');
                return false;
            }
        }

        return true;
    }

    // Keep student ID numeric and capped at 6 digits while typing.
    document.getElementById('student_id').addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '').slice(0, 6);
    });

    // Keep contact number numeric and capped at 11 digits while typing.
    document.getElementById('contact_number').addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '').slice(0, 11);
    });

    function showError(msg) {
        const el = document.getElementById('errorMsg');
        document.getElementById('errorText').textContent = msg;
        el.classList.add('show');
        el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
    function hideError() { document.getElementById('errorMsg').classList.remove('show'); }

    // ============================================================
    // PASSWORD TOGGLE
    // ============================================================
    document.getElementById('togglePassword').addEventListener('click', function () {
        const inp = document.getElementById('password');
        inp.type = inp.type === 'password' ? 'text' : 'password';
        this.classList.toggle('bx-show'); this.classList.toggle('bx-hide');
    });
    document.getElementById('toggleConfirm').addEventListener('click', function () {
        const inp = document.getElementById('confirm_password');
        inp.type = inp.type === 'password' ? 'text' : 'password';
        this.classList.toggle('bx-show'); this.classList.toggle('bx-hide');
    });

    // ============================================================
    // PASSWORD STRENGTH METER
    // ============================================================
    document.getElementById('password').addEventListener('input', function () {
        const val = this.value;
        const container = document.getElementById('strengthContainer');
        if (!val) { container.style.display = 'none'; return; }
        container.style.display = 'block';
        let score = 0;
        if (val.length >= 8)          score++;
        if (/[A-Z]/.test(val))        score++;
        if (/[0-9]/.test(val))        score++;
        if (/[^A-Za-z0-9]/.test(val)) score++;
        const colors = ['#ff4f4f', '#ff9f43', '#ffd32a', '#28c76f'];
        const labels = ['Weak', 'Fair', 'Good', 'Strong'];
        for (let i = 1; i <= 4; i++) {
            document.getElementById('seg' + i).style.background = i <= score ? colors[score - 1] : '#e2e8f4';
        }
        const lbl = document.getElementById('strengthLabel');
        lbl.textContent  = labels[score - 1] || '';
        lbl.style.color  = colors[score - 1] || '#aaa';
        checkMatch();
    });

    // ============================================================
    // PASSWORD MATCH HINT
    // ============================================================
    document.getElementById('confirm_password').addEventListener('input', checkMatch);
    function checkMatch() {
        const pw   = document.getElementById('password').value;
        const cpw  = document.getElementById('confirm_password').value;
        const hint = document.getElementById('matchHint');
        if (!cpw) { hint.className = 'match-hint'; return; }
        if (pw === cpw) {
            hint.textContent = '✓ Passwords match';
            hint.className   = 'match-hint ok';
        } else {
            hint.textContent = '✗ Passwords do not match';
            hint.className   = 'match-hint no';
        }
    }

    // ============================================================
    // FORM SUBMIT — final guard before PHP processes it
    // ============================================================
    document.getElementById('registerForm').addEventListener('submit', function (e) {
        // Double-check BISU email one more time on submit
        const email = document.getElementById('email').value.trim();
        if (!isValidBisuEmail(email)) {
            e.preventDefault();
            goToStep(1);                          // snap back to step 1
            showError('Only @bisu.edu.ph institutional email addresses are accepted.');
            document.getElementById('email').focus();
            return;
        }
        if (!validateStep(3)) e.preventDefault();
    });

    // Display backend validation errors after redirect.
    const serverStatus = <?php echo json_encode($status, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const serverMessage = <?php echo json_encode($msg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    if (serverStatus === 'error' && serverMessage) {
        goToStep(1);
        showError(serverMessage);
    }
</script>

</body>
</html>