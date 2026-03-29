<?php
require_once __DIR__ . '/../db_connection.php';

$flashStatus = isset($_GET['status']) ? strtolower(trim((string)$_GET['status'])) : '';
$flashMessage = trim((string)($_GET['msg'] ?? ''));

if ($flashStatus === 'success' && $flashMessage === '') {
    $flashMessage = 'Suggestion submitted successfully.';
}

if (!in_array($flashStatus, ['success', 'error'], true)) {
    $flashStatus = '';
    $flashMessage = '';
}

$suggestionCategories = [];
try {
    $stmt = $pdo->query('SELECT name FROM suggestion_categories WHERE is_active = 1 ORDER BY name ASC');
    $rows = $stmt->fetchAll();
    foreach ($rows as $row) {
        $suggestionCategories[] = (string)$row['name'];
    }
} catch (PDOException $e) {
    // Keep fallback options below if DB fetch fails.
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Send a Suggestion - VOICE</title>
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
    justify-content: center; /* Centers the container horizontally */
}

/* Wrapper to keep title and card aligned */
.content-wrapper {
    width: 100%;
    max-width: 800px; /* Same width as the card */
}

/* ===== FORM STYLES ===== */
.page-title {
    margin-bottom: 25px;
    color: #333;
    font-weight: 600;
    font-size: 24px;
    text-align: left; /* Aligns with the left edge of the form */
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
.input-field:focus { border-color: #10b981; background: #fff; box-shadow: 0 0 0 3px rgba(16,185,129,0.1); }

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
    border-color: #10b981;
    background: #f0fdf4;
}

.file-upload-wrapper i {
    font-size: 40px;
    color: #10b981;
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

.btn-green { 
    padding: 12px 25px; 
    background: #10b981; 
    color: #fff; 
    border-radius: 8px; 
    text-decoration: none; 
    font-size: 15px; 
    font-weight: 500; 
    cursor: pointer; 
    border: none; 
    transition: 0.2s;
}
.btn-green:hover { background: #059669; }

.popup-card {
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: min(92vw, 460px);
    padding: 14px 16px;
    border-radius: 10px;
    border: 1px solid;
    background: #fff;
    box-shadow: 0 14px 30px rgba(17, 24, 39, 0.12);
    display: flex;
    align-items: flex-start;
    gap: 10px;
    z-index: 1200;
    animation: slideInCard 0.25s ease;
}

.popup-card i {
    font-size: 20px;
    margin-top: 1px;
}

.popup-card .popup-title {
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 2px;
}

.popup-card .popup-message {
    font-size: 13px;
    line-height: 1.4;
}

.popup-card button {
    margin-left: auto;
    background: transparent;
    border: none;
    color: inherit;
    cursor: pointer;
    font-size: 18px;
    line-height: 1;
}

.popup-card.success {
    border-color: #86efac;
    color: #166534;
    background: #f0fdf4;
}

.popup-card.error {
    border-color: #fecaca;
    color: #991b1b;
    background: #fef2f2;
}

@keyframes slideInCard {
    from {
        opacity: 0;
        transform: translate(-50%, calc(-50% - 10px));
    }
    to {
        opacity: 1;
        transform: translate(-50%, -50%);
    }
}

@media (max-width: 768px) {
    .popup-card {
        width: calc(100vw - 24px);
    }
}

</style>
</head>

<body>

<?php if ($flashStatus !== '' && $flashMessage !== ''): ?>
<div id="submitPopupCard" class="popup-card <?php echo htmlspecialchars($flashStatus, ENT_QUOTES, 'UTF-8'); ?>" role="alert" aria-live="polite">
    <i class='bx <?php echo $flashStatus === 'success' ? 'bx-check-circle' : 'bx-error-circle'; ?>'></i>
    <div>
        <div class="popup-title"><?php echo $flashStatus === 'success' ? 'Suggestion Submitted' : 'Submission Failed'; ?></div>
        <div class="popup-message"><?php echo htmlspecialchars($flashMessage, ENT_QUOTES, 'UTF-8'); ?></div>
    </div>
    <button type="button" aria-label="Close notification" onclick="dismissSubmitPopup()">&times;</button>
</div>
<?php endif; ?>

<?php include 'student_topbar.php'; ?>

<?php include 'student_sidebar.php'; ?>

<div class="main">

    <div class="content-wrapper">
        <h2 class="page-title">Send a Suggestion</h2>
        
        <div class="data-card">
            <form action="process_suggestion.php" method="POST" enctype="multipart/form-data">
                
                <div class="form-group">
                    <label>Area of Improvement</label>
                    <select name="category" class="input-field" required>
                        <option value="" disabled selected>Select an area...</option>
                        <?php if (count($suggestionCategories) > 0): ?>
                            <?php foreach ($suggestionCategories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="campus_life">Campus Life & Events</option>
                            <option value="facilities">Facilities & Infrastructure</option>
                            <option value="academics">Academics & Curriculum</option>
                            <option value="technology">Technology & Digital Services</option>
                            <option value="other">Other Ideas</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Idea Title</label>
                    <input type="text" name="subject" class="input-field" placeholder="E.g., Extend Library Operating Hours during Midterms" required>
                </div>

                <div class="form-group">
                    <label>Detailed Suggestion & Benefits</label>
                    <textarea name="description" class="input-field" rows="6" placeholder="Explain your idea clearly and how it will benefit the student body or the campus..." required></textarea>
                </div>

                <div class="form-group">
                    <label>Attach a Reference Photo/Sketch (Optional)</label>
                    <div class="file-upload-wrapper">
                        <i class='bx bx-cloud-upload'></i>
                        <p>Click to browse or drag and drop your image here</p>
                        <span>Supports JPG, PNG, JPEG (Max 5MB)</span>
                        <input type="file" name="reference_photo" class="file-input" accept="image/*" id="photoInput" onchange="displayFileName()">
                    </div>
                    <div id="fileNameDisplay" class="file-name-display"><i class='bx bx-check-circle'></i> File selected: <span id="fileNameText"></span></div>
                </div>

                <div class="checkbox-group">
                    <input type="checkbox" name="is_anonymous" id="anon-sugg" value="1">
                    <label for="anon-sugg">Submit Anonymously (Your name will be hidden from the administration)</label>
                </div>

                <button type="submit" class="btn-green">Submit Suggestion</button>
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

function dismissSubmitPopup() {
    const popup = document.getElementById('submitPopupCard');
    if (popup) {
        popup.remove();
    }
}

window.addEventListener('load', function () {
    const popup = document.getElementById('submitPopupCard');
    if (!popup) {
        return;
    }

    setTimeout(function () {
        if (popup.parentNode) {
            popup.remove();
        }
    }, 4500);
});
</script>

</body>
</html>