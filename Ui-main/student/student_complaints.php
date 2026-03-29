<?php
require_once __DIR__ . '/../db_connection.php';

$complaintCategories = [];
try {
    $stmt = $pdo->query('SELECT name FROM complaint_categories WHERE is_active = 1 ORDER BY name ASC');
    $rows = $stmt->fetchAll();
    foreach ($rows as $row) {
        $complaintCategories[] = (string)$row['name'];
    }
} catch (PDOException $e) {
    // Keep fallback options below if DB fetch fails.
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>File a Complaint - VOICE</title>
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
    display: flex;
    justify-content: center; /* Centers the content block horizontally */
}

/* Wrapper to keep title and card aligned on the left */
.content-wrapper {
    width: 100%;
    max-width: 800px;
}

/* ===== FORM STYLES ===== */
.page-title {
    margin-bottom: 25px;
    color: #333;
    font-weight: 600;
    font-size: 24px;
    text-align: left; /* Aligned with the form's left edge */
}

.data-card {
    background: #fff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.03);
    width: 100%;
    border: 1px solid #eee;
}

.form-group { margin-bottom: 20px; }
.form-group label { display: block; font-size: 14px; font-weight: 500; color: #444; margin-bottom: 8px; }
.input-field { width: 100%; padding: 12px 15px; border: 1px solid #e5e7eb; border-radius: 8px; background: #f9fafb; font-size: 14px; outline: none; transition: 0.2s; }
.input-field:focus { border-color: #4F8CFF; background: #fff; box-shadow: 0 0 0 3px rgba(79,140,255,0.1); }

/* File Upload Styles */
.file-upload-wrapper {
    position: relative;
    border: 2px dashed #e5e7eb;
    border-radius: 8px;
    background: #f9fafb;
    padding: 30px;
    text-align: center;
    transition: 0.2s;
    cursor: pointer;
}

.file-upload-wrapper:hover {
    border-color: #4F8CFF;
    background: #f0f5ff;
}

.file-upload-wrapper i {
    font-size: 40px;
    color: #4F8CFF;
    margin-bottom: 10px;
}

.file-upload-wrapper p {
    font-size: 14px;
    color: #6b7280;
    margin-bottom: 5px;
}

.file-upload-wrapper span {
    font-size: 12px;
    color: #9ca3af;
}

.file-input {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    cursor: pointer;
}

.file-name-display {
    margin-top: 10px;
    font-size: 13px;
    color: #10b981;
    font-weight: 500;
    display: none;
}

/* Buttons and Checkbox */
.checkbox-group {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 25px;
}

.checkbox-group input {
    width: 16px;
    height: 16px;
    cursor: pointer;
}

.checkbox-group label {
    margin: 0;
    font-size: 14px;
    cursor: pointer;
}

.btn-blue { 
    padding: 12px 25px; 
    background: #4F8CFF; 
    color: #fff; 
    border-radius: 8px; 
    text-decoration: none; 
    font-size: 15px; 
    font-weight: 500; 
    cursor: pointer; 
    border: none; 
    transition: 0.2s;
}
.btn-blue:hover { background: #3b6fd1; }

</style>
</head>

<body>

<?php include 'student_topbar.php'; ?>

<?php include 'student_sidebar.php'; ?>

<div class="main">

    <div class="content-wrapper">
        <h2 class="page-title">File a Complaint</h2>
        
        <div class="data-card">
            <form action="process_complaint.php" method="POST" enctype="multipart/form-data">
                
                <div class="form-group">
                    <label>Complaint Category</label>
                    <select name="category" class="input-field" required>
                        <option value="" disabled selected>Select a category...</option>
                        <?php if (count($complaintCategories) > 0): ?>
                            <?php foreach ($complaintCategories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="facilities">Facilities & Maintenance (e.g., broken AC, dirty restrooms)</option>
                            <option value="academic">Academic Concern (e.g., grading issues, schedule conflicts)</option>
                            <option value="safety">Safety & Security</option>
                            <option value="admin">Administrative / Registrar</option>
                            <option value="other">Other</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Subject</label>
                    <input type="text" name="subject" class="input-field" placeholder="Brief summary of your complaint" required>
                </div>

                <div class="form-group">
                    <label>Full Description</label>
                    <textarea name="description" class="input-field" rows="6" placeholder="Please provide specific details like location, time, and people involved..." required></textarea>
                </div>

                <div class="form-group">
                    <label>Attach a Photo (Optional but recommended)</label>
                    <div class="file-upload-wrapper">
                        <i class='bx bx-cloud-upload'></i>
                        <p>Click to browse or drag and drop your image here</p>
                        <span>Supports JPG, PNG, JPEG (Max 5MB)</span>
                        <input type="file" name="evidence_photo" class="file-input" accept="image/*" id="photoInput" onchange="displayFileName()">
                    </div>
                    <div id="fileNameDisplay" class="file-name-display"><i class='bx bx-check-circle'></i> File selected: <span id="fileNameText"></span></div>
                </div>

                <div class="checkbox-group">
                    <input type="checkbox" name="is_anonymous" id="anon-comp" value="1">
                    <label for="anon-comp">Submit Anonymously (Your name will be hidden from the reviewer)</label>
                </div>

                <button type="submit" class="btn-blue">Submit Complaint</button>
            </form>
        </div>
    </div>

</div>

<script>
function displayFileName() {
    const input = document.getElementById('photoInput');
    const displayArea = document.getElementById('fileNameDisplay');
    const nameText = document.getElementById('fileNameText');

    if (input.files && input.files.length > 0) {
        nameText.textContent = input.files[0].name;
        displayArea.style.display = 'block';
    } else {
        displayArea.style.display = 'none';
    }
}
</script>

</body>
</html>