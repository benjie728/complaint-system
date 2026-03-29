<?php
// UI Only - Student Profile Page
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Profile - VOICE</title>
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

/* ===== PROFILE GRID ===== */
.profile-grid {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 25px;
}

.card {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    border: 1px solid #e5e7eb;
    box-shadow: 0 2px 10px rgba(0,0,0,0.02);
}

/* Profile Summary Card */
.profile-summary { text-align: center; }

.profile-avatar-wrapper {
    position: relative;
    width: 120px;
    height: 120px;
    margin: 0 auto 15px;
}

.profile-avatar-wrapper img {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #f9fafb;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}

.upload-input-hidden { display: none; }

.btn-change-photo {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: #e2e8f0;
    color: #475569;
    border: none;
    padding: 8px 16px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
    cursor: pointer;
    transition: 0.2s;
}

.btn-change-photo:hover {
    background: #cbd5e1;
}

.photo-hint {
    font-size: 11.5px;
    color: #6b7280;
    margin-top: 8px;
}

.profile-summary h3 { font-size: 18px; color: #1f2937; font-weight: 600; }
.profile-summary p.role { font-size: 13px; color: #4F8CFF; font-weight: 500; margin-bottom: 20px; }

.profile-details {
    text-align: left;
    margin-top: 20px;
    border-top: 1px solid #f0f0f0;
    padding-top: 20px;
}

.detail-item { margin-bottom: 15px; }
.detail-item label {
    display: block;
    font-size: 11px;
    text-transform: uppercase;
    color: #888;
    font-weight: 600;
    margin-bottom: 3px;
}

.detail-item p {
    font-size: 14px;
    color: #374151;
    display: flex;
    align-items: center;
    gap: 8px;
}

.detail-item i { color: #9ca3af; }

/* Forms */
.form-section { margin-bottom: 30px; }
.form-section-title {
    font-size: 16px;
    color: #1f2937;
    font-weight: 600;
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 1px solid #f0f0f0;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 15px;
}

.form-row.single-column {
    grid-template-columns: 1fr;
}

.form-group { display: flex; flex-direction: column; }
.form-group label { font-size: 13px; color: #374151; font-weight: 500; margin-bottom: 8px; }

.form-control {
    padding: 10px 15px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    font-size: 13px;
    font-family: 'Poppins', sans-serif;
    outline: none;
    transition: 0.2s;
    background: #f9fafb;
}

.form-control:focus { border-color: #4F8CFF; background: #fff; }
.form-control:disabled { background: #f3f4f6; color: #9ca3af; cursor: not-allowed; }

.btn-save {
    padding: 10px 20px;
    background: #4F8CFF;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
    cursor: pointer;
    transition: 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-save:hover { background: #3b6fd1; }

@media (max-width: 900px) {
    .profile-grid { grid-template-columns: 1fr; }
    .form-row { grid-template-columns: 1fr; }
}
</style>
</head>

<body>

<!-- TOPBAR -->
<?php include 'student_topbar.php'; ?>

<!-- SIDEBAR -->
<?php include 'student_sidebar.php'; ?>

<!-- MAIN CONTENT -->
<div class="main">
    <div class="dashboard-container">

        <h2 class="page-title">My Profile</h2>
        <p class="page-subtitle">Manage your account settings and personal information.</p>

        <div class="profile-grid">

            <!-- Left: Summary Card -->
            <div class="card">
                <div class="profile-summary">
                    <div class="profile-avatar-wrapper">
                        <img src="https://i.pravatar.cc/150?img=11" id="profileImagePreview" alt="Profile Picture">
                    </div>
                    <input type="file" id="profileUpload" class="upload-input-hidden" accept="image/*" onchange="previewImage(event)">
                    <button type="button" class="btn-change-photo" onclick="document.getElementById('profileUpload').click()">
                            <i class='bx bx-image-add'></i> Change Photo
                        </button>
                    <h3>Alex Johnson</h3>
                    <p class="role">Student, BS Computer Science</p>
                </div>

                <div class="profile-details">
                    <div class="detail-item">
                        <label>Student ID</label>
                        <p><i class='bx bx-id-card'></i> 2021-04958</p>
                    </div>
                    <div class="detail-item">
                        <label>Email Address</label>
                        <p><i class='bx bx-envelope'></i> alex.johnson@university.edu</p>
                    </div>
                </div>
            </div>

            <!-- Right: Edit Forms -->
            <div class="card">

                <div class="form-section">
                    <h3 class="form-section-title">Personal Information</h3>
                    <form onsubmit="event.preventDefault(); alert('Profile updated successfully!');">
                        <div class="form-row">
                            <div class="form-group">
                                <label><i class='bx bx-user'></i> First Name</label>
                                <input type="text" class="form-control" value="Alex" required>
                            </div>
                            <div class="form-group">
                                <label><i class='bx bx-user'></i> Last Name</label>
                                <input type="text" class="form-control" value="Johnson" required>
                            </div>
                        </div>
                        <div class="form-row single-column">
                            <div class="form-group">
                                <label><i class='bx bx-envelope'></i> Email Address</label>
                                <input type="email" class="form-control" value="alex.johnson@university.edu" disabled title="Email address cannot be changed here.">
                            </div>
                        </div>
                        <div class="form-row single-column">
                            <div class="form-group">
                                <label><i class='bx bx-buildings'></i> Course / Department</label>
                                <input type="text" class="form-control" value="BS Computer Science" disabled title="Contact your department office to update your course information.">
                            </div>
                        </div>
                        <button type="submit" class="btn-save"><i class='bx bx-save'></i> Save Changes</button>
                    </form>
                </div>

                <div class="form-section" style="margin-bottom: 0;">
                    <h3 class="form-section-title">Security & Password</h3>
                    <form onsubmit="event.preventDefault(); alert('Password updated successfully!');">
                        <div class="form-group" style="margin-bottom: 15px;">
                            <label>Current Password</label>
                            <input type="password" class="form-control" placeholder="Enter current password" required>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>New Password</label>
                                <input type="password" class="form-control" placeholder="Create new password" required>
                            </div>
                            <div class="form-group">
                                <label>Confirm New Password</label>
                                <input type="password" class="form-control" placeholder="Confirm new password" required>
                            </div>
                        </div>
                        <button type="submit" class="btn-save"><i class='bx bx-lock-alt'></i> Update Password</button>
                    </form>
                </div>

            </div>
        </div>

    </div>
</div>

<script>
function previewImage(event) {
    const file = event.target.files[0];
    if (!file) return;

    const reader = new window.FileReader();
    reader.onload = function() {
        document.getElementById('profileImagePreview').src = reader.result;
    };
    reader.readAsDataURL(file);
}
</script>

</body>
</html>