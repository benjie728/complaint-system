-- Database Schema Updates for Enhanced Complaint System

-- 1. ALTER complaints table to add new fields for approval workflow
ALTER TABLE complaints ADD COLUMN IF NOT EXISTS approval_status VARCHAR(50) DEFAULT 'pending' COMMENT 'pending, approved, rejected';
ALTER TABLE complaints ADD COLUMN IF NOT EXISTS admin_id INT NULL AFTER approval_status;
ALTER TABLE complaints ADD COLUMN IF NOT EXISTS admin_notes TEXT NULL AFTER admin_id;
ALTER TABLE complaints ADD COLUMN IF NOT EXISTS admin_reviewed_at TIMESTAMP NULL AFTER admin_notes;
ALTER TABLE complaints ADD COLUMN IF NOT EXISTS visibility_status VARCHAR(50) DEFAULT 'private' COMMENT 'private, public';

-- Add foreign key for admin_id if not exists
ALTER TABLE complaints ADD CONSTRAINT fk_complaints_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL;

-- 2. CREATE complaint_reactions table for tracking agree/disagree votes
CREATE TABLE IF NOT EXISTS complaint_reactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    complaint_id INT NOT NULL,
    student_id INT NOT NULL,
    reaction_type VARCHAR(20) NOT NULL COMMENT 'agree, disagree',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_reaction (complaint_id, student_id),
    FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES student_profiles(id) ON DELETE CASCADE,
    INDEX idx_complaint_id (complaint_id),
    INDEX idx_student_id (student_id)
);

-- 3. Add indexes for better performance
ALTER TABLE complaints ADD INDEX idx_approval_status (approval_status);
ALTER TABLE complaints ADD INDEX idx_visibility_status (visibility_status);
ALTER TABLE complaints ADD INDEX idx_admin_reviewed_at (admin_reviewed_at);
