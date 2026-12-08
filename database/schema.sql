-- GH-SCHOOL360 schema (MariaDB 10.4+ / MySQL 8). Money columns ending in _p are pesewas (GH₵ × 100).
SET NAMES utf8mb4;

CREATE TABLE settings (k VARCHAR(80) PRIMARY KEY, v TEXT NULL) ENGINE=InnoDB;

CREATE TABLE academic_years (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(20) NOT NULL UNIQUE,
  start_date DATE NOT NULL, end_date DATE NOT NULL, status ENUM('Planned','Active','Closed') NOT NULL DEFAULT 'Planned'
) ENGINE=InnoDB;

CREATE TABLE terms (
  id INT AUTO_INCREMENT PRIMARY KEY, year_id INT NOT NULL, name VARCHAR(20) NOT NULL,
  start_date DATE NOT NULL, end_date DATE NOT NULL, fee_due DATE NULL,
  status ENUM('Planned','Active','Closed') NOT NULL DEFAULT 'Planned',
  mid_break_from DATE NULL, mid_break_to DATE NULL,
  UNIQUE KEY (year_id, name), FOREIGN KEY (year_id) REFERENCES academic_years(id)
) ENGINE=InnoDB;

CREATE TABLE holidays (id INT AUTO_INCREMENT PRIMARY KEY, hdate DATE NOT NULL UNIQUE, name VARCHAR(120) NOT NULL) ENGINE=InnoDB;

CREATE TABLE levels (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(40) NOT NULL, code VARCHAR(6) NOT NULL UNIQUE,
  stage ENUM('Creche','Nursery','KG','Primary','JHS') NOT NULL, ord INT NOT NULL,
  min_age INT NOT NULL, max_age INT NOT NULL, is_final TINYINT(1) NOT NULL DEFAULT 0, capacity INT NOT NULL DEFAULT 35
) ENGINE=InnoDB;

CREATE TABLE staff (
  id INT AUTO_INCREMENT PRIMARY KEY, staff_no VARCHAR(20) NOT NULL UNIQUE,
  title VARCHAR(10) NOT NULL DEFAULT 'Mr.', first_name VARCHAR(60) NOT NULL, last_name VARCHAR(60) NOT NULL,
  sex ENUM('M','F') NOT NULL, dob DATE NULL, phone VARCHAR(15) NULL, email VARCHAR(120) NULL,
  job_title VARCHAR(120) NOT NULL, dept VARCHAR(60) NULL, qualification VARCHAR(120) NULL,
  employment ENUM('Permanent','Contract','Part-time','Volunteer','Owner') NOT NULL DEFAULT 'Permanent',
  ntc_licence VARCHAR(40) NULL, licence_expiry DATE NULL, ssnit_no VARCHAR(20) NULL,
  hired_on DATE NULL, salary_p BIGINT NOT NULL DEFAULT 0, status ENUM('Active','On Leave','Left') NOT NULL DEFAULT 'Active',
  address VARCHAR(200) NULL, card_printed_at DATETIME NULL, card_issued_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE classes (
  id INT AUTO_INCREMENT PRIMARY KEY, level_id INT NOT NULL, stream VARCHAR(4) NOT NULL DEFAULT 'A',
  name VARCHAR(40) NOT NULL UNIQUE, room VARCHAR(20) NULL, teacher_id INT NULL, capacity INT NOT NULL DEFAULT 35,
  active TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (level_id) REFERENCES levels(id), FOREIGN KEY (teacher_id) REFERENCES staff(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE subjects (
  id INT AUTO_INCREMENT PRIMARY KEY, code VARCHAR(8) NOT NULL UNIQUE, name VARCHAR(80) NOT NULL,
  is_core TINYINT(1) NOT NULL DEFAULT 1, examinable TINYINT(1) NOT NULL DEFAULT 1, active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;
CREATE TABLE subject_levels (subject_id INT NOT NULL, level_id INT NOT NULL, PRIMARY KEY (subject_id, level_id),
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE, FOREIGN KEY (level_id) REFERENCES levels(id)) ENGINE=InnoDB;

CREATE TABLE curriculum_topics (
  id INT AUTO_INCREMENT PRIMARY KEY, level_id INT NOT NULL, subject_id INT NOT NULL, term ENUM('Term 1','Term 2','Term 3') NOT NULL,
  strand VARCHAR(120) NOT NULL, topic VARCHAR(160) NOT NULL, indicator VARCHAR(30) NULL, outcome TEXT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (level_id, subject_id), FOREIGN KEY (level_id) REFERENCES levels(id), FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE grade_bands (
  id INT AUTO_INCREMENT PRIMARY KEY, scale ENUM('JHS','BASIC') NOT NULL,
  min_score DECIMAL(5,2) NOT NULL, max_score DECIMAL(5,2) NOT NULL, grade VARCHAR(4) NOT NULL, remark VARCHAR(40) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE houses (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(60) NOT NULL, colour VARCHAR(9) NOT NULL) ENGINE=InnoDB;

CREATE TABLE vehicles (
  id INT AUTO_INCREMENT PRIMARY KEY, reg_no VARCHAR(20) NOT NULL UNIQUE, make VARCHAR(60) NOT NULL, seats INT NOT NULL,
  driver_id INT NULL, insurance_expiry DATE NULL, roadworthy_expiry DATE NULL, next_service DATE NULL,
  status ENUM('Active','In Garage','Retired') NOT NULL DEFAULT 'Active', FOREIGN KEY (driver_id) REFERENCES staff(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE routes (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL, vehicle_id INT NULL, fee_p BIGINT NOT NULL DEFAULT 0,
  stops TEXT NULL, am_time VARCHAR(5) NULL, pm_time VARCHAR(5) NULL, active TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE guardians (
  id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(10) NOT NULL DEFAULT 'Mr.', first_name VARCHAR(60) NOT NULL, last_name VARCHAR(60) NOT NULL,
  sex ENUM('M','F') NOT NULL DEFAULT 'M', phone VARCHAR(15) NOT NULL UNIQUE, alt_phone VARCHAR(15) NULL, email VARCHAR(120) NULL,
  occupation VARCHAR(80) NULL, address VARCHAR(200) NULL, prefers ENUM('SMS','WhatsApp','Email') NOT NULL DEFAULT 'SMS', dob DATE NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE applications (
  id INT AUTO_INCREMENT PRIMARY KEY, ref VARCHAR(20) NOT NULL UNIQUE, year_id INT NOT NULL, level_id INT NOT NULL,
  first_name VARCHAR(60) NOT NULL, other_names VARCHAR(60) NULL, last_name VARCHAR(60) NOT NULL, sex ENUM('M','F') NOT NULL, dob DATE NOT NULL,
  prev_school VARCHAR(120) NULL, address VARCHAR(200) NULL, gps VARCHAR(20) NULL, allergies VARCHAR(200) NULL,
  g_title VARCHAR(10) NULL, g_first_name VARCHAR(60) NOT NULL, g_last_name VARCHAR(60) NOT NULL, g_phone VARCHAR(15) NOT NULL,
  g_email VARCHAR(120) NULL, g_relation VARCHAR(30) NULL, g_occupation VARCHAR(80) NULL,
  docs TEXT NULL, source ENUM('Online','Office') NOT NULL DEFAULT 'Office',
  status VARCHAR(30) NOT NULL DEFAULT 'Submitted', interview_at DATETIME NULL, track_token CHAR(32) NOT NULL,
  pupil_id INT NULL, class_id INT NULL, notes TEXT NULL, consent_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY (status), FOREIGN KEY (year_id) REFERENCES academic_years(id), FOREIGN KEY (level_id) REFERENCES levels(id)
) ENGINE=InnoDB;
CREATE TABLE application_history (
  id INT AUTO_INCREMENT PRIMARY KEY, application_id INT NOT NULL, status VARCHAR(30) NOT NULL, note VARCHAR(255) NULL,
  by_name VARCHAR(120) NOT NULL, at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pupils (
  id INT AUTO_INCREMENT PRIMARY KEY, pupil_no VARCHAR(20) NOT NULL UNIQUE,
  first_name VARCHAR(60) NOT NULL, other_names VARCHAR(60) NULL, last_name VARCHAR(60) NOT NULL, sex ENUM('M','F') NOT NULL, dob DATE NOT NULL,
  class_id INT NULL, next_class_id INT NULL, house_id INT NULL, route_id INT NULL, feeding TINYINT(1) NOT NULL DEFAULT 1,
  status ENUM('Active','Completed','Transferred','Withdrawn','Suspended') NOT NULL DEFAULT 'Active',
  admitted_on DATE NOT NULL, exit_date DATE NULL, nationality VARCHAR(40) NOT NULL DEFAULT 'Ghanaian', hometown VARCHAR(60) NULL,
  religion VARCHAR(40) NULL, address VARCHAR(200) NULL, gps VARCHAR(20) NULL, prev_school VARCHAR(120) NULL,
  application_id INT NULL, card_printed_at DATETIME NULL, card_issued_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (class_id, status), FOREIGN KEY (class_id) REFERENCES classes(id), FOREIGN KEY (house_id) REFERENCES houses(id) ON DELETE SET NULL,
  FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE pupil_guardians (
  pupil_id INT NOT NULL, guardian_id INT NOT NULL, relation VARCHAR(30) NOT NULL DEFAULT 'Parent',
  is_primary TINYINT(1) NOT NULL DEFAULT 0, emergency TINYINT(1) NOT NULL DEFAULT 1, can_pickup TINYINT(1) NOT NULL DEFAULT 1,
  restricted TINYINT(1) NOT NULL DEFAULT 0, consent_medical TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (pupil_id, guardian_id),
  FOREIGN KEY (pupil_id) REFERENCES pupils(id) ON DELETE CASCADE, FOREIGN KEY (guardian_id) REFERENCES guardians(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE enrolments (
  id INT AUTO_INCREMENT PRIMARY KEY, pupil_id INT NOT NULL, year_id INT NOT NULL, class_id INT NOT NULL,
  status ENUM('Active','Promoted','Repeated','Completed','Transferred','Withdrawn') NOT NULL DEFAULT 'Active', conditional TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY (pupil_id, year_id), FOREIGN KEY (pupil_id) REFERENCES pupils(id) ON DELETE CASCADE, FOREIGN KEY (year_id) REFERENCES academic_years(id), FOREIGN KEY (class_id) REFERENCES classes(id)
) ENGINE=InnoDB;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(60) NOT NULL UNIQUE, name VARCHAR(120) NOT NULL, role VARCHAR(20) NOT NULL,
  staff_id INT NULL, guardian_id INT NULL, pupil_id INT NULL, email VARCHAR(120) NULL,
  password_hash VARCHAR(255) NOT NULL, active TINYINT(1) NOT NULL DEFAULT 1, must_change TINYINT(1) NOT NULL DEFAULT 0,
  failed_logins INT NOT NULL DEFAULT 0, locked_until DATETIME NULL, last_login DATETIME NULL, last_seen DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL, FOREIGN KEY (guardian_id) REFERENCES guardians(id) ON DELETE SET NULL,
  FOREIGN KEY (pupil_id) REFERENCES pupils(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE exits (
  id INT AUTO_INCREMENT PRIMARY KEY, pupil_id INT NOT NULL, type ENUM('Transfer','Withdrawal') NOT NULL, reason VARCHAR(255) NOT NULL,
  exit_date DATE NOT NULL, destination VARCHAR(120) NULL, status ENUM('Clearance','Completed','Cancelled') NOT NULL DEFAULT 'Clearance',
  clr_academic TINYINT(1) NOT NULL DEFAULT 0, clr_finance TINYINT(1) NOT NULL DEFAULT 0, clr_library TINYINT(1) NOT NULL DEFAULT 0, clr_assets TINYINT(1) NOT NULL DEFAULT 0,
  balance_waived TINYINT(1) NOT NULL DEFAULT 0, cert_no VARCHAR(20) NULL, created_by INT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pupil_id) REFERENCES pupils(id)
) ENGINE=InnoDB;

CREATE TABLE timetable (
  id INT AUTO_INCREMENT PRIMARY KEY, class_id INT NOT NULL, day TINYINT NOT NULL, period VARCHAR(4) NOT NULL,
  subject_id INT NOT NULL, teacher_id INT NULL, room VARCHAR(20) NULL, UNIQUE KEY (class_id, day, period),
  FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE, FOREIGN KEY (subject_id) REFERENCES subjects(id), FOREIGN KEY (teacher_id) REFERENCES staff(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE substitutions (
  id INT AUTO_INCREMENT PRIMARY KEY, tt_id INT NOT NULL, sdate DATE NOT NULL, absent_id INT NOT NULL, cover_id INT NOT NULL, created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY (tt_id, sdate),
  FOREIGN KEY (tt_id) REFERENCES timetable(id) ON DELETE CASCADE, FOREIGN KEY (absent_id) REFERENCES staff(id) ON DELETE CASCADE, FOREIGN KEY (cover_id) REFERENCES staff(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE homework (
  id INT AUTO_INCREMENT PRIMARY KEY, class_id INT NOT NULL, subject_id INT NOT NULL, staff_id INT NULL, kind ENUM('Homework','Lesson note','Project') NOT NULL DEFAULT 'Homework',
  title VARCHAR(160) NOT NULL, details TEXT NULL, set_on DATE NOT NULL, due_on DATE NULL, status ENUM('Published','Draft') NOT NULL DEFAULT 'Published',
  FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE, FOREIGN KEY (subject_id) REFERENCES subjects(id)
) ENGINE=InnoDB;

CREATE TABLE registers (
  id INT AUTO_INCREMENT PRIMARY KEY, class_id INT NOT NULL, rdate DATE NOT NULL, term_id INT NULL,
  submitted_by INT NULL, submitted_at DATETIME NULL, UNIQUE KEY (class_id, rdate), FOREIGN KEY (class_id) REFERENCES classes(id)
) ENGINE=InnoDB;
CREATE TABLE register_marks (
  register_id INT NOT NULL, pupil_id INT NOT NULL, mark ENUM('P','A','L','E') NOT NULL, reason VARCHAR(120) NULL,
  PRIMARY KEY (register_id, pupil_id), KEY (pupil_id), FOREIGN KEY (register_id) REFERENCES registers(id) ON DELETE CASCADE, FOREIGN KEY (pupil_id) REFERENCES pupils(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE att_corrections (
  id INT AUTO_INCREMENT PRIMARY KEY, register_id INT NOT NULL, pupil_id INT NOT NULL, from_mark CHAR(1) NOT NULL, to_mark CHAR(1) NOT NULL,
  reason VARCHAR(255) NOT NULL, status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending', requested_by INT NOT NULL,
  decided_by INT NULL, decided_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (register_id) REFERENCES registers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE mark_sheets (
  id INT AUTO_INCREMENT PRIMARY KEY, term_id INT NOT NULL, class_id INT NOT NULL, subject_id INT NOT NULL,
  status ENUM('Draft','Teacher Submitted','Reviewed','Approved','Published','Locked') NOT NULL DEFAULT 'Draft',
  ca_max DECIMAL(6,2) NOT NULL, ca_weight DECIMAL(6,2) NOT NULL, ex_max DECIMAL(6,2) NOT NULL, ex_weight DECIMAL(6,2) NOT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY (term_id, class_id, subject_id), FOREIGN KEY (term_id) REFERENCES terms(id), FOREIGN KEY (class_id) REFERENCES classes(id), FOREIGN KEY (subject_id) REFERENCES subjects(id)
) ENGINE=InnoDB;
CREATE TABLE marks (
  sheet_id INT NOT NULL, pupil_id INT NOT NULL, ca DECIMAL(6,2) NULL, ex DECIMAL(6,2) NULL,
  PRIMARY KEY (sheet_id, pupil_id), FOREIGN KEY (sheet_id) REFERENCES mark_sheets(id) ON DELETE CASCADE, FOREIGN KEY (pupil_id) REFERENCES pupils(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE sheet_history (
  id INT AUTO_INCREMENT PRIMARY KEY, sheet_id INT NOT NULL, status VARCHAR(30) NOT NULL, note VARCHAR(255) NULL, by_name VARCHAR(120) NOT NULL,
  at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (sheet_id) REFERENCES mark_sheets(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE mark_amendments (
  id INT AUTO_INCREMENT PRIMARY KEY, sheet_id INT NOT NULL, pupil_id INT NOT NULL, comp CHAR(2) NOT NULL,
  from_val DECIMAL(6,2) NULL, to_val DECIMAL(6,2) NOT NULL, reason VARCHAR(255) NOT NULL, by_name VARCHAR(120) NOT NULL,
  at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (sheet_id) REFERENCES mark_sheets(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE ecd_ratings (
  term_id INT NOT NULL, pupil_id INT NOT NULL, domain VARCHAR(60) NOT NULL, rating VARCHAR(20) NOT NULL,
  PRIMARY KEY (term_id, pupil_id, domain), FOREIGN KEY (pupil_id) REFERENCES pupils(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE report_cards (
  id INT AUTO_INCREMENT PRIMARY KEY, term_id INT NOT NULL, pupil_id INT NOT NULL, class_id INT NOT NULL,
  status ENUM('Draft','Published') NOT NULL DEFAULT 'Draft', verify_code CHAR(10) NOT NULL UNIQUE,
  teacher_comment VARCHAR(255) NULL, head_comment VARCHAR(255) NULL, conduct VARCHAR(40) NULL, attitude VARCHAR(40) NULL, interest VARCHAR(80) NULL,
  att_days INT NULL, att_present INT NULL, average DECIMAL(5,1) NULL, position INT NULL, class_size INT NULL, published_at DATETIME NULL,
  UNIQUE KEY (term_id, pupil_id), FOREIGN KEY (pupil_id) REFERENCES pupils(id) ON DELETE CASCADE, FOREIGN KEY (term_id) REFERENCES terms(id)
) ENGINE=InnoDB;

CREATE TABLE promotions (
  id INT AUTO_INCREMENT PRIMARY KEY, year_id INT NOT NULL, pupil_id INT NOT NULL, class_id INT NOT NULL,
  average DECIMAL(5,1) NULL, attendance DECIMAL(5,1) NULL, system_rec VARCHAR(30) NOT NULL, teacher_rec VARCHAR(30) NULL, decision VARCHAR(30) NULL,
  status ENUM('Calculated','Teacher Recommended','Reviewed','Approved','Applied') NOT NULL DEFAULT 'Calculated', notes TEXT NULL,
  UNIQUE KEY (year_id, pupil_id), FOREIGN KEY (pupil_id) REFERENCES pupils(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Finance ----------
CREATE TABLE fee_items (
  id INT AUTO_INCREMENT PRIMARY KEY, term_id INT NOT NULL, category VARCHAR(40) NOT NULL, name VARCHAR(120) NOT NULL,
  amount_p BIGINT NOT NULL, optional TINYINT(1) NOT NULL DEFAULT 0, FOREIGN KEY (term_id) REFERENCES terms(id)
) ENGINE=InnoDB;
CREATE TABLE fee_item_levels (fee_item_id INT NOT NULL, level_id INT NOT NULL, PRIMARY KEY (fee_item_id, level_id),
  FOREIGN KEY (fee_item_id) REFERENCES fee_items(id) ON DELETE CASCADE, FOREIGN KEY (level_id) REFERENCES levels(id)) ENGINE=InnoDB;
CREATE TABLE scholarships (
  id INT AUTO_INCREMENT PRIMARY KEY, pupil_id INT NOT NULL, name VARCHAR(80) NOT NULL, kind ENUM('Percent','Fixed') NOT NULL,
  value DECIMAL(12,2) NOT NULL, applies_to VARCHAR(200) NOT NULL DEFAULT 'Tuition', term_id INT NULL, reason VARCHAR(255) NULL,
  status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending', requested_by INT NULL, approved_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (pupil_id) REFERENCES pupils(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE invoices (
  id INT AUTO_INCREMENT PRIMARY KEY, invoice_no VARCHAR(20) NOT NULL UNIQUE, pupil_id INT NOT NULL, term_id INT NOT NULL,
  type ENUM('Term','Other') NOT NULL DEFAULT 'Term', discount_p BIGINT NOT NULL DEFAULT 0, issued_on DATE NOT NULL, due_on DATE NULL,
  status ENUM('Open','Cancelled') NOT NULL DEFAULT 'Open', cancel_reason VARCHAR(255) NULL, created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY (pupil_id), KEY (term_id),
  FOREIGN KEY (pupil_id) REFERENCES pupils(id), FOREIGN KEY (term_id) REFERENCES terms(id)
) ENGINE=InnoDB;
CREATE TABLE invoice_items (
  id INT AUTO_INCREMENT PRIMARY KEY, invoice_id INT NOT NULL, category VARCHAR(40) NOT NULL, description VARCHAR(200) NOT NULL, amount_p BIGINT NOT NULL,
  FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE payments (
  id INT AUTO_INCREMENT PRIMARY KEY, receipt_no VARCHAR(24) NOT NULL UNIQUE, pupil_id INT NOT NULL, invoice_id INT NULL,
  amount_p BIGINT NOT NULL, method VARCHAR(30) NOT NULL, reference VARCHAR(60) NULL, payer VARCHAR(120) NULL, payer_phone VARCHAR(15) NULL,
  pay_date DATE NOT NULL, status ENUM('Pending','Successful','Manually Verified','Failed','Reversed') NOT NULL DEFAULT 'Successful',
  kind ENUM('payment','refund') NOT NULL DEFAULT 'payment', channel ENUM('Office','Portal') NOT NULL DEFAULT 'Office',
  recorded_by INT NULL, verified_by INT NULL, verified_at DATETIME NULL, reversal_reason VARCHAR(255) NULL, provider_token CHAR(32) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY (reference), KEY (pupil_id), KEY (pay_date),
  FOREIGN KEY (pupil_id) REFERENCES pupils(id), FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE closings (
  id INT AUTO_INCREMENT PRIMARY KEY, cdate DATE NOT NULL, cashier_id INT NOT NULL, tx_count INT NOT NULL,
  expected_cash_p BIGINT NOT NULL, non_cash_p BIGINT NOT NULL, counted_p BIGINT NOT NULL, variance_p BIGINT NOT NULL,
  note VARCHAR(255) NULL, status ENUM('Pending','Approved') NOT NULL DEFAULT 'Pending', approved_by INT NULL, approved_at DATETIME NULL,
  UNIQUE KEY (cdate, cashier_id)
) ENGINE=InnoDB;
CREATE TABLE expenses (
  id INT AUTO_INCREMENT PRIMARY KEY, edate DATE NOT NULL, category VARCHAR(60) NOT NULL, description VARCHAR(200) NOT NULL,
  payee VARCHAR(120) NULL, amount_p BIGINT NOT NULL, method VARCHAR(30) NOT NULL, reference VARCHAR(60) NULL,
  status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending', recorded_by INT NULL, approved_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- Communication ----------
CREATE TABLE templates (tkey VARCHAR(30) PRIMARY KEY, name VARCHAR(80) NOT NULL, body TEXT NOT NULL) ENGINE=InnoDB;
CREATE TABLE messages (
  id INT AUTO_INCREMENT PRIMARY KEY, channel ENUM('SMS','WhatsApp','Email','Portal') NOT NULL, audience VARCHAR(40) NOT NULL, audience_ref VARCHAR(40) NULL,
  subject VARCHAR(160) NULL, body TEXT NOT NULL, category VARCHAR(40) NOT NULL DEFAULT 'General', recipients INT NOT NULL DEFAULT 0,
  status ENUM('Awaiting Approval','Sent','Rejected') NOT NULL DEFAULT 'Sent', auto TINYINT(1) NOT NULL DEFAULT 0,
  created_by INT NULL, approved_by INT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE outbox (
  id INT AUTO_INCREMENT PRIMARY KEY, message_id INT NULL, channel VARCHAR(10) NOT NULL, recipient VARCHAR(120) NOT NULL, name VARCHAR(120) NULL,
  body TEXT NOT NULL, status ENUM('Queued','Sent','Failed') NOT NULL DEFAULT 'Queued', dedupe_key VARCHAR(120) NULL UNIQUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, sent_at DATETIME NULL, KEY (status)
) ENGINE=InnoDB;
CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, role VARCHAR(20) NULL, text VARCHAR(255) NOT NULL, link VARCHAR(160) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY (user_id), KEY (role)
) ENGINE=InnoDB;

-- ---------- Community, website ----------
CREATE TABLE events (
  id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(160) NOT NULL, kind VARCHAR(30) NOT NULL DEFAULT 'Event', start_date DATE NOT NULL, end_date DATE NULL,
  start_time VARCHAR(5) NULL, venue VARCHAR(120) NULL, audience VARCHAR(40) NOT NULL DEFAULT 'Whole school', description TEXT NULL,
  is_public TINYINT(1) NOT NULL DEFAULT 1, needs_consent TINYINT(1) NOT NULL DEFAULT 0, cost_p BIGINT NOT NULL DEFAULT 0, created_by INT NULL
) ENGINE=InnoDB;
CREATE TABLE event_consents (
  event_id INT NOT NULL, pupil_id INT NOT NULL, decision ENUM('Yes','No') NOT NULL, by_name VARCHAR(120) NOT NULL, at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (event_id, pupil_id), FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE posts (
  id INT AUTO_INCREMENT PRIMARY KEY, slug VARCHAR(160) NOT NULL UNIQUE, title VARCHAR(200) NOT NULL, summary VARCHAR(300) NULL, body TEXT NOT NULL,
  category VARCHAR(40) NOT NULL DEFAULT 'News', status ENUM('Draft','Published') NOT NULL DEFAULT 'Draft', published_at DATETIME NULL, created_by INT NULL
) ENGINE=InnoDB;
CREATE TABLE enquiries (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, phone VARCHAR(15) NULL, email VARCHAR(120) NULL, topic VARCHAR(60) NOT NULL,
  message TEXT NOT NULL, status ENUM('New','Answered','Closed') NOT NULL DEFAULT 'New', created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- Health & welfare ----------
CREATE TABLE health_profiles (
  pupil_id INT PRIMARY KEY, blood_group VARCHAR(4) NULL, allergies VARCHAR(255) NULL, conditions VARCHAR(255) NULL,
  nhis_no VARCHAR(20) NULL, nhis_expiry DATE NULL, emergency_notes VARCHAR(255) NULL, FOREIGN KEY (pupil_id) REFERENCES pupils(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE clinic_visits (
  id INT AUTO_INCREMENT PRIMARY KEY, pupil_id INT NOT NULL, vdate DATETIME NOT NULL, complaint VARCHAR(200) NOT NULL, action_taken VARCHAR(255) NOT NULL,
  medicine VARCHAR(120) NULL, outcome ENUM('Returned to class','Sent home','Referred to hospital','Resting') NOT NULL DEFAULT 'Returned to class',
  guardian_notified TINYINT(1) NOT NULL DEFAULT 0, recorded_by INT NULL, FOREIGN KEY (pupil_id) REFERENCES pupils(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE immunisations (
  id INT AUTO_INCREMENT PRIMARY KEY, pupil_id INT NOT NULL, vaccine VARCHAR(60) NOT NULL, due_on DATE NOT NULL, given_on DATE NULL, source VARCHAR(80) NULL,
  FOREIGN KEY (pupil_id) REFERENCES pupils(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE imm_reminders (
  id INT AUTO_INCREMENT PRIMARY KEY, pupil_id INT NOT NULL, vaccine VARCHAR(60) NOT NULL, due_on DATE NOT NULL, step INT NOT NULL,
  channels VARCHAR(60) NULL, why VARCHAR(60) NULL, result VARCHAR(120) NULL, sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (pupil_id, vaccine, due_on), FOREIGN KEY (pupil_id) REFERENCES pupils(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE nhis_reminders (
  id INT AUTO_INCREMENT PRIMARY KEY, pupil_id INT NOT NULL, days INT NOT NULL, channels VARCHAR(60) NULL, why VARCHAR(60) NULL,
  result VARCHAR(120) NULL, sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (pupil_id) REFERENCES pupils(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE med_plans (
  id INT AUTO_INCREMENT PRIMARY KEY, pupil_id INT NOT NULL, medicine VARCHAR(120) NOT NULL, dose VARCHAR(80) NOT NULL, schedule VARCHAR(120) NOT NULL,
  authorised_by VARCHAR(120) NULL, from_date DATE NOT NULL, to_date DATE NOT NULL, created_by INT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pupil_id) REFERENCES pupils(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE med_doses (
  id INT AUTO_INCREMENT PRIMARY KEY, plan_id INT NOT NULL, given_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, given_by INT NULL,
  FOREIGN KEY (plan_id) REFERENCES med_plans(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE welfare_cases (
  id INT AUTO_INCREMENT PRIMARY KEY, ref VARCHAR(20) NOT NULL UNIQUE, type ENUM('Welfare','Safeguarding','Discipline') NOT NULL, pupil_id INT NOT NULL,
  category VARCHAR(60) NOT NULL, concern TEXT NOT NULL, occurred_on DATE NOT NULL, risk ENUM('Low','Medium','High') NOT NULL DEFAULT 'Low',
  status ENUM('Reported','Under Review','Action Taken','Follow-up','Closed') NOT NULL DEFAULT 'Reported',
  reported_by INT NOT NULL, assigned_to INT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (pupil_id) REFERENCES pupils(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE case_actions (
  id INT AUTO_INCREMENT PRIMARY KEY, case_id INT NOT NULL, action_text TEXT NOT NULL, referral VARCHAR(120) NULL, guardian_notified TINYINT(1) NOT NULL DEFAULT 0,
  status_after VARCHAR(20) NOT NULL, by_name VARCHAR(120) NOT NULL, at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (case_id) REFERENCES welfare_cases(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Staff HR ----------
CREATE TABLE lic_reminders (
  id INT AUTO_INCREMENT PRIMARY KEY, staff_id INT NOT NULL, sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, days INT NOT NULL,
  channels VARCHAR(40) NULL, why VARCHAR(40) NULL, result VARCHAR(120) NULL, KEY (staff_id),
  FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE absence_requests (
  id INT AUTO_INCREMENT PRIMARY KEY, pupil_id INT NOT NULL, class_id INT NULL, from_date DATE NOT NULL, to_date DATE NOT NULL, reason VARCHAR(255) NOT NULL,
  status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending', requested_by INT NOT NULL, decided_by INT NULL, decided_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY (class_id, status),
  FOREIGN KEY (pupil_id) REFERENCES pupils(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE staff_attendance (
  id INT AUTO_INCREMENT PRIMARY KEY, sdate DATE NOT NULL, staff_id INT NOT NULL, mark CHAR(1) NOT NULL, recorded_by INT NULL,
  recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY (sdate, staff_id),
  FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE staff_leave (
  id INT AUTO_INCREMENT PRIMARY KEY, staff_id INT NOT NULL, type VARCHAR(30) NOT NULL, from_date DATE NOT NULL, to_date DATE NOT NULL,
  reason VARCHAR(255) NULL, status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending', decided_by INT NULL,
  FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Library & inventory ----------
CREATE TABLE books (
  id INT AUTO_INCREMENT PRIMARY KEY, isbn VARCHAR(20) NULL, title VARCHAR(200) NOT NULL, author VARCHAR(120) NULL, category VARCHAR(60) NULL,
  shelf VARCHAR(20) NULL, copies INT NOT NULL DEFAULT 1, lost_damaged INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;
CREATE TABLE loans (
  id INT AUTO_INCREMENT PRIMARY KEY, book_id INT NOT NULL, borrower_type ENUM('pupil','staff') NOT NULL, borrower_id INT NOT NULL,
  out_on DATE NOT NULL, due_on DATE NOT NULL, returned_on DATE NULL, return_condition VARCHAR(20) NULL, KEY (borrower_type, borrower_id),
  FOREIGN KEY (book_id) REFERENCES books(id)
) ENGINE=InnoDB;
CREATE TABLE stock_items (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, category VARCHAR(60) NOT NULL, unit VARCHAR(20) NOT NULL DEFAULT 'pcs', min_qty INT NOT NULL DEFAULT 0, location VARCHAR(60) NULL
) ENGINE=InnoDB;
CREATE TABLE stock_moves (
  id INT AUTO_INCREMENT PRIMARY KEY, item_id INT NOT NULL, direction ENUM('IN','OUT') NOT NULL, qty INT NOT NULL, mdate DATE NOT NULL,
  note VARCHAR(200) NULL, by_name VARCHAR(120) NOT NULL, FOREIGN KEY (item_id) REFERENCES stock_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Security ----------
CREATE TABLE login_attempts (
  id BIGINT AUTO_INCREMENT PRIMARY KEY, identifier_hash CHAR(64) NOT NULL, ip_hash CHAR(64) NOT NULL, success TINYINT(1) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY (identifier_hash, attempted_at), KEY (ip_hash, attempted_at)
) ENGINE=InnoDB;
CREATE TABLE audit_events (
  id BIGINT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, actor VARCHAR(160) NOT NULL, action VARCHAR(40) NOT NULL,
  entity VARCHAR(40) NOT NULL, entity_id VARCHAR(40) NULL, reason VARCHAR(255) NULL, before_json TEXT NULL, after_json TEXT NULL,
  ip_hash CHAR(64) NULL, prev_hash CHAR(64) NOT NULL, hash CHAR(64) NOT NULL, occurred_at DATETIME NOT NULL, KEY (entity, entity_id)
) ENGINE=InnoDB;
CREATE TABLE counters (name VARCHAR(40) PRIMARY KEY, n INT NOT NULL DEFAULT 0) ENGINE=InnoDB;

CREATE TABLE bday_wishes (
  id INT AUTO_INCREMENT PRIMARY KEY, kind ENUM('Pupil','Guardian','Staff') NOT NULL, person_id INT NOT NULL, yr SMALLINT NOT NULL,
  age SMALLINT NULL, channels VARCHAR(40) NOT NULL, why VARCHAR(60) NOT NULL, sent_by INT NULL, sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY one_a_year (kind, person_id, yr)
) ENGINE=InnoDB;
CREATE TABLE documents (
  id INT AUTO_INCREMENT PRIMARY KEY, owner_type ENUM('school','pupil','staff') NOT NULL DEFAULT 'school', owner_id INT NULL,
  name VARCHAR(120) NOT NULL, category VARCHAR(40) NOT NULL, reference VARCHAR(160) NULL, expiry DATE NULL, version INT NOT NULL DEFAULT 1,
  file_name VARCHAR(160) NULL, file_path VARCHAR(160) NULL, file_mime VARCHAR(60) NULL, file_size INT NULL,
  uploaded_by INT NULL, uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY (owner_type, owner_id)
) ENGINE=InnoDB;

-- house points ledger (standings are the sum) and clubs with their pupil members
CREATE TABLE house_points (
  id INT AUTO_INCREMENT PRIMARY KEY, house_id INT NOT NULL, points INT NOT NULL, reason VARCHAR(200) NOT NULL,
  awarded_by INT NULL, awarded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY (house_id),
  FOREIGN KEY (house_id) REFERENCES houses(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE clubs (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL UNIQUE, patron_id INT NULL, meets VARCHAR(40) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1, FOREIGN KEY (patron_id) REFERENCES staff(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE club_members (
  club_id INT NOT NULL, pupil_id INT NOT NULL, PRIMARY KEY (club_id, pupil_id), KEY (pupil_id),
  FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE, FOREIGN KEY (pupil_id) REFERENCES pupils(id) ON DELETE CASCADE
) ENGINE=InnoDB;
