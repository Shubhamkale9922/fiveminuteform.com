-- ============================================================
-- fiveminuteform.in — Database Schema
-- Version: 1.0
-- ============================================================

CREATE DATABASE IF NOT EXISTS fiveminuteform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE fiveminuteform;

-- ============================================================
-- USERS TABLE (Visitors who create accounts)
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100),
  phone VARCHAR(15) UNIQUE NOT NULL,
  email VARCHAR(100),
  city VARCHAR(100),
  state VARCHAR(100),
  profile_photo VARCHAR(255),
  otp VARCHAR(6),
  otp_expires_at DATETIME,
  is_active TINYINT DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- ADMINS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(100) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  is_active TINYINT DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default admin: admin@fiveminuteform.in / Admin@123
INSERT INTO admins (name, email, password_hash) VALUES 
('Super Admin', 'admin@fiveminuteform.in', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- ============================================================
-- WORKERS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS workers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  phone VARCHAR(15) UNIQUE NOT NULL,
  email VARCHAR(100),
  password_hash VARCHAR(255) NOT NULL,
  city VARCHAR(100),
   completed_orders INT DEFAULT 0,
  is_active TINYINT DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default worker: worker@fiveminuteform.in / Worker@123
INSERT INTO workers (name, phone, email, password_hash, city) VALUES 
('Demo Worker', '9999999999', 'worker@fiveminuteform.in', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mumbai');

-- ============================================================
-- FORMS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS forms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  short_description VARCHAR(500),
  description TEXT,
  category ENUM('government','private','local','bank','railway','defence','education') DEFAULT 'government',
  eligibility TEXT,
  required_documents TEXT,
  age_min INT,
  age_max INT,
  official_fee DECIMAL(10,2) DEFAULT 0,
  system_fee DECIMAL(10,2) DEFAULT 150,
  application_start DATE,
  last_date DATE,
  official_website VARCHAR(500),
  form_link VARCHAR(500),
  thumbnail VARCHAR(255),
  whatsapp_message TEXT,
  tags VARCHAR(500),
  total_applications INT DEFAULT 0,
  is_active TINYINT DEFAULT 1,
  is_featured TINYINT DEFAULT 0,
  created_by INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL
);

-- ============================================================
-- SLOTS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS slots (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slot_date DATE NOT NULL,
  slot_time TIME NOT NULL,
  slot_label VARCHAR(100),
  max_capacity INT DEFAULT 10,
  booked_count INT DEFAULT 0,
  is_available TINYINT DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- ORDERS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_number VARCHAR(20) UNIQUE,
  user_id INT NOT NULL,
  form_id INT NOT NULL,
  slot_id INT,
  priority_days INT DEFAULT 5,
  official_fee DECIMAL(10,2) DEFAULT 0,
  system_fee DECIMAL(10,2) DEFAULT 150,
  total_amount DECIMAL(10,2) NOT NULL,
  payment_status ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
  payment_id VARCHAR(255),
  payment_method VARCHAR(50),
  payment_at DATETIME,
  order_status ENUM('pending','payment_done','assigned','in_progress','submitted','completed','cancelled') DEFAULT 'pending',
  worker_id INT,
  worker_assigned_at DATETIME,
  admin_notes TEXT,
  user_notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (form_id) REFERENCES forms(id),
  FOREIGN KEY (slot_id) REFERENCES slots(id),
  FOREIGN KEY (worker_id) REFERENCES workers(id)
);

-- ============================================================
-- DOCUMENTS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS documents (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  order_id INT,
  doc_type VARCHAR(100) NOT NULL,
  original_name VARCHAR(255),
  file_path VARCHAR(500) NOT NULL,
  file_size INT,
  is_verified TINYINT DEFAULT 0,
  uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
);

-- ============================================================
-- WORKER SUBMISSIONS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS worker_submissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  worker_id INT NOT NULL,
  submission_number VARCHAR(100),
  submission_proof VARCHAR(500),
  notes TEXT,
  submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id),
  FOREIGN KEY (worker_id) REFERENCES workers(id)
);

-- ============================================================
-- NOTIFICATIONS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  title VARCHAR(255) NOT NULL,
  message TEXT NOT NULL,
  type ENUM('order','form','general','alert') DEFAULT 'general',
  reference_id INT,
  is_read TINYINT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================================
-- FORM INTERESTS (Alert me when form opens)
-- ============================================================
CREATE TABLE IF NOT EXISTS form_interests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  form_id INT NOT NULL,
  notified TINYINT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_interest (user_id, form_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (form_id) REFERENCES forms(id) ON DELETE CASCADE
);

-- ============================================================
-- SITE SETTINGS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS settings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(100) UNIQUE NOT NULL,
  setting_value TEXT,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO settings (setting_key, setting_value) VALUES
('site_name', '5MinuteForm'),
('site_tagline', 'Government Forms Made Easy'),
('whatsapp_number', '919876543210'),
('whatsapp_message', 'Hello! I want to fill a government form. Please help me.'),
('razorpay_key_id', 'rzp_test_xxxxxxxxxxxxxxxx'),
('razorpay_key_secret', 'xxxxxxxxxxxxxxxxxxxxxxxx'),
('fast2sms_key', 'YOUR_FAST2SMS_API_KEY'),
('system_fee_default', '150'),
('maintenance_mode', '0'),
('total_forms_served', '0');

-- ============================================================
-- SAMPLE FORMS DATA
-- ============================================================
INSERT INTO forms (title, short_description, description, category, eligibility, required_documents, age_min, age_max, official_fee, system_fee, application_start, last_date, official_website, whatsapp_message, tags, is_active, is_featured) VALUES

('SSC CGL 2025 Online Application', 'Staff Selection Commission Combined Graduate Level Examination 2025', 
'The Staff Selection Commission (SSC) CGL 2025 examination is for recruitment to various posts in Ministries, Departments, and Organizations of the Government of India. This is one of the most prestigious central government examinations in India.',
'government',
'Bachelor\'s degree from any recognized university. Age: 18-32 years. Indian Citizenship required.',
'10th Marksheet, 12th Marksheet, Graduation Certificate, Aadhaar Card, Passport Photo, Signature',
18, 32, 100, 150, '2025-01-01', '2025-12-31', 'https://ssc.nic.in', 
'Hello! I want to apply for *SSC CGL 2025*. Please guide me through the process.',
'SSC,CGL,Government Job,Central Government', 1, 1),

('UPSC Civil Services 2025', 'Union Public Service Commission Civil Services Examination 2025',
'The Civil Services Examination (CSE) is a nationwide competitive examination in India conducted by the Union Public Service Commission (UPSC) for recruitment to various Civil Services of the Government of India.',
'government',
'Bachelor\'s degree from a recognized university. Age: 21-32 years (General). Must be Indian Citizen.',
'Graduation Certificate, Aadhaar Card, Caste Certificate (if applicable), Passport Photo, Signature, Domicile Certificate',
21, 32, 100, 150, '2025-02-01', '2025-03-31', 'https://upsc.gov.in',
'Hello! I want to apply for *UPSC Civil Services 2025*. Please help me fill the form.',
'UPSC,IAS,IPS,Civil Services,IFS', 1, 1),

('Railway NTPC 2025 Application', 'RRB Non-Technical Popular Categories Recruitment 2025',
'Railway Recruitment Board (RRB) NTPC 2025 recruitment for Junior Clerk cum Typist, Accounts Clerk cum Typist, Junior Time Keeper, Trains Clerk, Commercial cum Ticket Clerk and various other posts.',
'railway',
'12th Pass / Graduation depending on post. Age: 18-33 years. Must be Indian Citizen.',
'10th Marksheet, 12th Marksheet, Aadhaar Card, Caste Certificate (if SC/ST/OBC), Passport Photo, Signature',
18, 33, 0, 150, '2025-03-01', '2025-09-30', 'https://indianrailways.gov.in',
'Hello! I want to apply for *Railway NTPC 2025*. Please assist me with the application.',
'Railway,NTPC,RRB,Government Job', 1, 1),

('SBI PO 2025 Online Form', 'State Bank of India Probationary Officers Recruitment 2025',
'SBI PO 2025 is one of the most sought-after banking exams in India. The State Bank of India recruits Probationary Officers every year through a rigorous 3-phase selection process.',
'bank',
'Graduation in any discipline from a recognized University. Age: 21-30 years.',
'Graduation Certificate, 10th & 12th Marksheets, Aadhaar Card, Passport Photo, Signature, Bank Account Details',
21, 30, 750, 150, '2025-04-01', '2025-08-31', 'https://sbi.co.in/careers',
'Hello! I want to apply for *SBI PO 2025*. Please help me with the application form.',
'SBI,PO,Banking,Bank Job', 1, 1),

('IBPS Clerk 2025 Application', 'Institute of Banking Personnel Selection Clerk Recruitment',
'IBPS Clerk 2025 notification is expected to be released for recruitment of clerks in various public sector banks across India. This is a great opportunity for banking aspirants.',
'bank',
'Graduation from recognized university. Age: 20-28 years. Computer knowledge required.',
'Graduation Certificate, 10th & 12th Marksheets, Aadhaar Card, Passport Photo, Signature',
20, 28, 850, 150, '2025-05-01', '2025-10-31', 'https://ibps.in',
'Hello! I want to apply for *IBPS Clerk 2025*. Please help me fill the application.',
'IBPS,Clerk,Banking,Bank Job', 1, 0),

('Army GD Agniveer 2025', 'Indian Army Agnipath Scheme - Agniveer General Duty Recruitment',
'Agnipath Scheme - Indian Army Agniveer GD 2025 recruitment for General Duty soldiers. This is a 4-year service scheme with multiple benefits and future opportunities.',
'defence',
'10th Pass with 45% marks. Age: 17.5 to 21 years. Height 170cm (General), Weight 50kg.',
'10th Marksheet, Aadhaar Card, Domicile Certificate, Caste Certificate, Character Certificate, Passport Photo',
18, 21, 0, 150, '2025-01-15', '2025-11-30', 'https://joinindianarmy.nic.in',
'Hello! I want to apply for *Army Agniveer 2025*. Please help me with the registration.',
'Army,Agniveer,Defence,Military', 1, 1),

('PM Kisan Samman Nidhi Registration', 'Pradhan Mantri Kisan Samman Nidhi Yojana Registration',
'PM-KISAN is a Central Sector scheme with 100% funding from Government of India. Under this scheme, income support of ₹6000/- per year is provided to all farmer families.',
'government',
'All small and marginal farmers with cultivable land. Must not be an income taxpayer.',
'Aadhaar Card, Land Records/Khasra, Bank Passbook, Passport Photo',
18, 75, 0, 100, '2025-01-01', '2025-12-31', 'https://pmkisan.gov.in',
'Hello! I want to register for *PM Kisan Samman Nidhi*. Please help me complete the registration.',
'PM Kisan,Farmer,Yojana,Agriculture,Government Scheme', 1, 0),

('Driving License Online Application', 'Motor Vehicle Department - Driving License Application',
'Apply for a new driving license, renewal, or duplicate driving license through the official Sarathi portal. Valid for LMV (Light Motor Vehicle) and other categories.',
'local',
'Age: 18 years for LMV, 20 years for commercial vehicles. Must pass written test.',
'Aadhaar Card, Proof of Address, Age Proof, Passport Photo, Signature, Medical Certificate',
18, 60, 200, 100, '2025-01-01', '2025-12-31', 'https://sarathi.parivahan.gov.in',
'Hello! I want to apply for a *Driving License*. Please help me with the online application.',
'Driving License,DL,Sarathi,Transport', 1, 0);

-- ============================================================
-- SAMPLE SLOTS (Nearby days for immediate booking)
-- ============================================================
INSERT INTO slots (slot_date, slot_time, slot_label, max_capacity) VALUES
(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '09:00:00', 'Early Morning', 10),
(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:00:00', 'Late Morning', 10),
(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '14:00:00', 'Afternoon', 10),
(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '09:00:00', 'Early Morning', 10),
(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '10:00:00', 'Late Morning', 10),
(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '14:00:00', 'Afternoon', 10),
(DATE_ADD(CURDATE(), INTERVAL 3 DAY), '09:00:00', 'Early Morning', 10),
(DATE_ADD(CURDATE(), INTERVAL 3 DAY), '10:00:00', 'Late Morning', 10),
(DATE_ADD(CURDATE(), INTERVAL 3 DAY), '14:00:00', 'Afternoon', 10),
(DATE_ADD(CURDATE(), INTERVAL 4 DAY), '09:00:00', 'Early Morning', 10),
(DATE_ADD(CURDATE(), INTERVAL 4 DAY), '14:00:00', 'Afternoon', 10),
(DATE_ADD(CURDATE(), INTERVAL 5 DAY), '09:00:00', 'Early Morning', 10),
(DATE_ADD(CURDATE(), INTERVAL 5 DAY), '14:00:00', 'Afternoon', 10);
