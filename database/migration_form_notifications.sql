-- =============================================================
-- WRC: Form routing + admin notification bell
-- Run once against the live database (MySQL has no
-- ADD COLUMN IF NOT EXISTS, so run this file only one time).
--
--   1) contact_submissions.form_source tells the admin which
--      public form produced each row so the Submissions screen
--      can route it to its own tab.
--   2) admin_notifications feeds the bell in the admin top bar.
-- =============================================================

-- 1) Form source column ---------------------------------------
ALTER TABLE contact_submissions
  ADD COLUMN form_source VARCHAR(32) NULL DEFAULT NULL AFTER inquiry_type;

-- Backfill existing rows from their fixed subject prefixes
-- (each public form posts a recognisable subject).
UPDATE contact_submissions SET form_source = 'feedback'
  WHERE form_source IS NULL AND rating IS NOT NULL;
UPDATE contact_submissions SET form_source = 'whistleblower'
  WHERE form_source IS NULL AND subject LIKE 'Whistleblower:%';
UPDATE contact_submissions SET form_source = 'volunteer'
  WHERE form_source IS NULL AND (subject = 'Volunteer Application' OR volunteer_interest = 1);
UPDATE contact_submissions SET form_source = 'internship'
  WHERE form_source IS NULL AND subject LIKE 'Internship Application%';
UPDATE contact_submissions SET form_source = 'job_apply'
  WHERE form_source IS NULL AND subject LIKE 'Job Application%';
UPDATE contact_submissions SET form_source = 'partner'
  WHERE form_source IS NULL AND subject = 'Partnership Inquiry';
UPDATE contact_submissions SET form_source = 'membership'
  WHERE form_source IS NULL AND subject = 'Membership Registration';
UPDATE contact_submissions SET form_source = 'donation'
  WHERE form_source IS NULL AND subject LIKE 'Donation Pledge%';
UPDATE contact_submissions SET form_source = 'contact'
  WHERE form_source IS NULL;

CREATE INDEX idx_cs_form_source ON contact_submissions (form_source);

-- 2) Admin notification bell -----------------------------------
CREATE TABLE IF NOT EXISTS admin_notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type VARCHAR(32) NOT NULL DEFAULT 'submission',
  title VARCHAR(255) NOT NULL,
  message VARCHAR(500) DEFAULT NULL,
  link VARCHAR(255) NOT NULL DEFAULT 'submissions.php',
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_an_unread (is_read),
  KEY idx_an_created (created_at)
) ENGINE=InnoDB;
