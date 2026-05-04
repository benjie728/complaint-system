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
.input-field:focus { border-color: #6d28d9; background: #fff; box-shadow: 0 0 0 3px rgba(109,40,217,0.1); }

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
    border-color: #6d28d9;
    background: #f5f3f7;
}

.file-upload-wrapper i {
    font-size: 40px;
    color: #6d28d9;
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
    background: #6d28d9; 
    color: #fff; 
    border-radius: 8px; 
    text-decoration: none; 
    font-size: 15px; 
    font-weight: 500; 
    cursor: pointer; 
    border: none; 
    transition: 0.2s;
}
.btn-blue:hover { background: #5d1fa0; }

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
                
                <!-- COMPLAINANT INFORMATION SECTION -->
                <fieldset style="border: 1px solid #e5e7eb; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
                    <legend style="font-weight: 600; color: #333; padding: 0 10px;">Complainant Information <span style="color: red;">*</span></legend>
                    
                    <div class="form-group">
                        <label>Name <span style="color: red;">*</span></label>
                        <input type="text" name="complainant_name" class="input-field" required>
                    </div>

                    <div class="form-group">
                        <label>Address <span style="color: red;">*</span></label>
                        <textarea name="complainant_address" class="input-field" rows="2" required></textarea>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label>Sex <span style="color: red;">*</span></label>
                            <select name="complainant_sex" class="input-field" required>
                                <option value="" disabled selected>-- Select --</option>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                                <option value="other">Other</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Age <span style="color: red;">*</span></label>
                            <input type="number" name="complainant_age" class="input-field" min="16" max="100" required>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label>Civil Status <span style="color: red;">*</span></label>
                            <select name="complainant_civil_status" class="input-field" required>
                                <option value="" disabled selected>-- Select --</option>
                                <option value="single">Single</option>
                                <option value="married">Married</option>
                                <option value="widowed">Widowed</option>
                                <option value="separated">Separated</option>
                                <option value="divorced">Divorced</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Contact Details <span style="color: red;">*</span></label>
                            <input type="text" name="complainant_contact_details" class="input-field" placeholder="Phone or Email" required>
                        </div>
                    </div>
                </fieldset>

                <!-- COMPLAINT TARGET SECTION -->
                <fieldset style="border: 1px solid #e5e7eb; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
                    <legend style="font-weight: 600; color: #333; padding: 0 10px;">Person/Office Complained Of <span style="color: red;">*</span></legend>
                    
                    <div class="form-group">
                        <label>Name of Person/Office Complained Of <span style="color: red;">*</span></label>
                        <input type="text" name="person_complained_of" class="input-field" placeholder="e.g., Dean John Doe, Registrar's Office" required>
                    </div>
                </fieldset>

                <!-- INCIDENT DETAILS SECTION -->
                <fieldset style="border: 1px solid #e5e7eb; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
                    <legend style="font-weight: 600; color: #333; padding: 0 10px;">Incident Details <span style="color: red;">*</span></legend>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label>Date of Incident <span style="color: red;">*</span></label>
                            <input type="date" name="date_of_incident" class="input-field" required>
                        </div>

                        <div class="form-group">
                            <label>Time of Incident</label>
                            <input type="time" name="time_of_incident" class="input-field">
                        </div>

                        <div class="form-group">
                            <label>Place of Incident <span style="color: red;">*</span></label>
                            <input type="text" name="place_of_incident" class="input-field" placeholder="e.g., Library, Classroom 201" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Complaint Category <span style="color: red;">*</span></label>
                        <select name="category" class="input-field" required>
                            <option value="" disabled selected>Select a category...</option>
                            <?php if (count($complaintCategories) > 0): ?>
                                <?php foreach ($complaintCategories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="facilities">Facilities</option>
                                <option value="academic">Academic Concerns</option>
                                <option value="safety">Security Issues</option>
                                <option value="admin">Administrative / Registrar</option>
                                <option value="other">Others</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Act/s Complained Of <span style="color: red;">*</span></label>
                        <textarea name="act_complained_of" class="input-field" rows="3" placeholder="Describe the specific act or behavior complained about" required></textarea>
                    </div>

                    <div class="form-group">
                        <label>Narrative Report of Complaint <span style="color: red;">*</span></label>
                        <textarea name="narrative_report" class="input-field" rows="5" placeholder="Provide a detailed account of the complaint" required></textarea>
                    </div>
                </fieldset>

                <!-- PROOF & EVIDENCE SECTION -->
                <fieldset style="border: 1px solid #e5e7eb; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
                    <legend style="font-weight: 600; color: #333; padding: 0 10px;">Proof of Complaint</legend>
                    
                    <div class="form-group">
                        <label>Documents/Evidence/Witnesses</label>
                        <textarea name="proof_of_complaint" class="input-field" rows="3" placeholder="List any documents, evidence, or witnesses"></textarea>
                    </div>
                </fieldset>

                <!-- DESIRED OUTCOME SECTION -->
                <fieldset style="border: 1px solid #e5e7eb; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
                    <legend style="font-weight: 600; color: #333; padding: 0 10px;">Complaint Outcome <span style="color: red;">*</span></legend>
                    
                    <div class="form-group">
                        <label>As a result of making this complaint, what outcome would you like to have / to expect? <span style="color: red;">*</span></label>
                        <textarea name="desired_outcome" class="input-field" rows="4" placeholder="Describe the desired outcome or resolution" required></textarea>
                    </div>
                </fieldset>

                <!-- SIGNATURE SECTION -->
                <fieldset style="border: 1px solid #e5e7eb; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
                    <legend style="font-weight: 600; color: #333; padding: 0 10px;">Signature</legend>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 40px;">
                        <div class="form-group">
                            <label>Signature over Printed Name of the Complainant</label>
                            <input type="text" name="signature" class="input-field" placeholder="Your full name">
                        </div>

                        <div class="form-group">
                            <label>Date</label>
                            <input type="date" name="signature_date" class="input-field">
                        </div>
                    </div>
                </fieldset>

                <!-- TERMS & AGREEMENT SECTION -->
                <fieldset style="border: 1px solid #e5e7eb; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
                    <legend style="font-weight: 600; color: #333; padding: 0 10px;">Terms of Agreement <span style="color: red;">*</span></legend>
                    
                    <p style="font-size: 13px; color: #666; margin-bottom: 15px; line-height: 1.6;">
                        Upon filling-up this form, I bind myself to stand on the truth of this complaint as a <strong>COMPLAINANT/AGGRIEVED PARTY</strong> on behalf of the public and the institution for legal proceedings may be required as provided by the existing laws.
                    </p>

                    <div class="checkbox-group" style="margin-bottom: 15px;">
                        <input type="checkbox" name="terms_agreement_accepted" id="terms-agree" value="1" required>
                        <label for="terms-agree">I agree that the provided information asked herein will be used by the University for whatever legal purpose it may serve. <span style="color: red;">*</span></label>
                    </div>

                    <div class="checkbox-group">
                        <input type="checkbox" name="is_anonymous" id="anon-comp" value="1">
                        <label for="anon-comp">Submit Anonymously (Your name will be hidden from the reviewer)</label>
                    </div>
                </fieldset>

                <button type="submit" class="btn-blue">Submit Complaint</button>
            </form>
        </div>
    </div>

</div>
</body>
</html>