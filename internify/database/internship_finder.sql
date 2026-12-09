-- =====================================================================
-- Internify - Internship Finder System
-- Database : internship_finder
-- Import   : phpMyAdmin -> Import -> choose this file -> Go
--
-- SAFE TO IMPORT OVER AN EXISTING DATABASE:
--   * It never DROPs a table and never deletes your records.
--   * New tables are created only if they do not exist.
--   * New columns are added to your old tables only if they are missing.
-- Works on XAMPP (MariaDB) and MySQL 5.7 / 8.
-- =====================================================================
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS `internship_finder`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `internship_finder`;

-- ---------------------------------------------------------------------
-- 1. admins
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name`  VARCHAR(100) NOT NULL,
  `email`      VARCHAR(150) NOT NULL,
  `password`   VARCHAR(255) NOT NULL,
  `last_login` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. students   (id is the automatic Student ID)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `students` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name`     VARCHAR(100) NOT NULL,
  `email`         VARCHAR(150) NOT NULL,
  `mobile`        VARCHAR(15)  NOT NULL,
  `gender`        ENUM('Male','Female','Other') NOT NULL,
  `dob`           DATE NOT NULL,
  `college`       VARCHAR(150) NOT NULL,
  `course`        VARCHAR(60)  NOT NULL,
  `semester`      TINYINT UNSIGNED NOT NULL,
  `department`    VARCHAR(100) NOT NULL,
  `skills`        VARCHAR(255) NOT NULL,
  `pref_category` VARCHAR(50)  NOT NULL,
  `pref_location` VARCHAR(100) NOT NULL,
  `password`      VARCHAR(255) NOT NULL,
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `last_login`    DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_student_email` (`email`),
  KEY `idx_student_course` (`course`),
  KEY `idx_student_semester` (`semester`),
  KEY `idx_student_department` (`department`),
  KEY `idx_student_college` (`college`),
  KEY `idx_student_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. internships
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `internships` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`           VARCHAR(150) NOT NULL,
  `company`         VARCHAR(150) NOT NULL,
  `category`        VARCHAR(50)  NOT NULL,
  `location`        VARCHAR(100) NOT NULL,
  `type`            ENUM('Remote','Hybrid','On-site') NOT NULL,
  `stipend`         VARCHAR(60)  NOT NULL,
  `stipend_amount`  INT UNSIGNED NOT NULL DEFAULT 0,
  `duration`        VARCHAR(60)  NOT NULL,
  `description`     TEXT NOT NULL,
  `required_skills` VARCHAR(255) NOT NULL,
  `deadline`        DATE NOT NULL,
  `status`          ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_internship_category` (`category`),
  KEY `idx_internship_location` (`location`),
  KEY `idx_internship_deadline` (`deadline`),
  KEY `idx_internship_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. applications (only IDs are stored; one application per student per internship)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `applications` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id`    INT UNSIGNED NOT NULL,
  `internship_id` INT UNSIGNED NOT NULL,
  `status`        ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `applied_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_student_internship` (`student_id`,`internship_id`),
  KEY `idx_application_status` (`status`),
  KEY `idx_application_applied` (`applied_at`),
  CONSTRAINT `fk_app_student`    FOREIGN KEY (`student_id`)    REFERENCES `students`    (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_app_internship` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. login_logs  (STUDENT logins only: one row per login attempt)
--    status = 'success' or 'failed'. student_id is NULL for unknown emails.
--    History is kept even if the student is deleted (SET NULL).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `login_logs` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NULL DEFAULT NULL,
  `email`      VARCHAR(150) NOT NULL,
  `status`     ENUM('success','failed') NOT NULL,
  `ip_address` VARCHAR(45)  NOT NULL DEFAULT '',
  `user_agent` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_student` (`student_id`),
  KEY `idx_login_status_date` (`status`,`created_at`),
  KEY `idx_login_email_date` (`email`,`created_at`),
  CONSTRAINT `fk_login_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. admin_login_logs  (ADMIN logins are tracked separately from students)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin_login_logs` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id`   INT UNSIGNED NULL DEFAULT NULL,
  `email`      VARCHAR(150) NOT NULL,
  `status`     ENUM('success','failed') NOT NULL,
  `ip_address` VARCHAR(45)  NOT NULL DEFAULT '',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_alogin_admin` (`admin_id`),
  KEY `idx_alogin_email_date` (`email`,`created_at`),
  CONSTRAINT `fk_alogin_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. student_resumes  (one current resume per student; file is stored on disk)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `student_resumes` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id`    INT UNSIGNED NOT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `stored_name`   VARCHAR(80)  NOT NULL,
  `file_ext`      VARCHAR(5)   NOT NULL,
  `mime_type`     VARCHAR(120) NOT NULL,
  `file_size`     INT UNSIGNED NOT NULL,
  `uploaded_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_resume_student` (`student_id`),
  CONSTRAINT `fk_resume_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. notifications  (for students)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `title`      VARCHAR(150) NOT NULL,
  `message`    VARCHAR(500) NOT NULL,
  `type`       VARCHAR(20)  NOT NULL DEFAULT 'info',
  `link`       VARCHAR(200) NOT NULL DEFAULT '',
  `is_read`    TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_student_read` (`student_id`,`is_read`),
  KEY `idx_notif_created` (`created_at`),
  CONSTRAINT `fk_notif_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9. admin_activity_logs
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin_activity_logs` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id`    INT UNSIGNED NULL DEFAULT NULL,
  `admin_name`  VARCHAR(100) NOT NULL,
  `action`      VARCHAR(40)  NOT NULL,
  `entity_type` VARCHAR(30)  NOT NULL,
  `entity_id`   INT UNSIGNED NULL DEFAULT NULL,
  `description` VARCHAR(500) NOT NULL,
  `ip_address`  VARCHAR(45)  NOT NULL DEFAULT '',
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_log_admin` (`admin_id`),
  KEY `idx_log_action` (`action`),
  KEY `idx_log_created` (`created_at`),
  CONSTRAINT `fk_log_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 10. feedback  (students -> admin)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `feedback` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `subject`    VARCHAR(150) NOT NULL,
  `message`    TEXT NOT NULL,
  `rating`     TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `status`     ENUM('New','Reviewed','Resolved') NOT NULL DEFAULT 'New',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_feedback_student` (`student_id`),
  KEY `idx_feedback_status` (`status`),
  CONSTRAINT `fk_feedback_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 11. settings  (website information edited from Admin > Settings)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key`   VARCHAR(60) NOT NULL,
  `setting_value` TEXT NOT NULL,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `settings` (`setting_key`,`setting_value`) VALUES
('site_name',      'Internify'),
('site_tagline',   'Connecting talent with opportunity'),
('contact_email',  'support@internify.local'),
('contact_phone',  '+91 00000 00000'),
('contact_address','Ahmedabad, Gujarat, India'),
('footer_text',    'Internship Finder System (BCA college project)');

-- =====================================================================
-- UPGRADE SECTION - for databases created with the OLD version of this
-- project. Each step runs only when the column / index is missing, so it
-- is harmless on a fresh install and never touches existing data.
-- =====================================================================

-- students.last_login
SET @sql = (SELECT IF(COUNT(*) = 0,
  'ALTER TABLE `students` ADD COLUMN `last_login` DATETIME NULL DEFAULT NULL',
  'SELECT 1')
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'students' AND COLUMN_NAME = 'last_login');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- students index on college
SET @sql = (SELECT IF(COUNT(*) = 0,
  'ALTER TABLE `students` ADD KEY `idx_student_college` (`college`)',
  'SELECT 1')
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'students' AND INDEX_NAME = 'idx_student_college');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- students index on created_at
SET @sql = (SELECT IF(COUNT(*) = 0,
  'ALTER TABLE `students` ADD KEY `idx_student_created` (`created_at`)',
  'SELECT 1')
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'students' AND INDEX_NAME = 'idx_student_created');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- internships.status
SET @sql = (SELECT IF(COUNT(*) = 0,
  'ALTER TABLE `internships` ADD COLUMN `status` ENUM(''Active'',''Inactive'') NOT NULL DEFAULT ''Active''',
  'SELECT 1')
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'internships' AND COLUMN_NAME = 'status');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- internships.stipend_amount
SET @sql = (SELECT IF(COUNT(*) = 0,
  'ALTER TABLE `internships` ADD COLUMN `stipend_amount` INT UNSIGNED NOT NULL DEFAULT 0',
  'SELECT 1')
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'internships' AND COLUMN_NAME = 'stipend_amount');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- internships index on status
SET @sql = (SELECT IF(COUNT(*) = 0,
  'ALTER TABLE `internships` ADD KEY `idx_internship_status` (`status`)',
  'SELECT 1')
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'internships' AND INDEX_NAME = 'idx_internship_status');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- applications index on applied_at
SET @sql = (SELECT IF(COUNT(*) = 0,
  'ALTER TABLE `applications` ADD KEY `idx_application_applied` (`applied_at`)',
  'SELECT 1')
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'applications' AND INDEX_NAME = 'idx_application_applied');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- admins.last_login
SET @sql = (SELECT IF(COUNT(*) = 0,
  'ALTER TABLE `admins` ADD COLUMN `last_login` DATETIME NULL DEFAULT NULL',
  'SELECT 1')
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admins' AND COLUMN_NAME = 'last_login');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Fill stipend_amount for old rows such as 'Rs 8,000/month' (digits only, safe for CAST).
UPDATE `internships`
   SET `stipend_amount` = CAST(REPLACE(SUBSTRING_INDEX(REPLACE(`stipend`, '₹', ''), '/', 1), ',', '') AS UNSIGNED)
 WHERE `stipend_amount` = 0
   AND REPLACE(SUBSTRING_INDEX(REPLACE(`stipend`, '₹', ''), '/', 1), ',', '') REGEXP '^[0-9]+$';

-- =====================================================================
-- SAMPLE INTERNSHIPS - inserted ONLY when the internships table is empty.
-- Deadlines are relative to the import date so they never look expired.
-- =====================================================================
INSERT INTO `internships`
  (`title`,`company`,`category`,`location`,`type`,`stipend`,`stipend_amount`,`duration`,`description`,`required_skills`,`deadline`)
SELECT x.* FROM (
  SELECT 'Frontend Developer Intern' AS t, 'PixelCraft Studio' AS c, 'Development' AS cat, 'Ahmedabad' AS loc, 'Hybrid' AS ty,
         '₹8,000/month' AS st, 8000 AS sa, '3 Months' AS du,
         'Build responsive and creative websites using HTML, CSS and JavaScript.' AS de,
         'HTML, CSS, JavaScript, Bootstrap' AS sk, DATE_ADD(CURDATE(), INTERVAL 60 DAY) AS dl
  UNION ALL SELECT 'UI/UX Design Intern','Nova Design Labs','Design','Remote','Remote','₹10,000/month',10000,'2 Months',
         'Design beautiful interfaces and user journeys for digital products.','Figma, Wireframing, Creativity',DATE_ADD(CURDATE(), INTERVAL 45 DAY)
  UNION ALL SELECT 'Digital Marketing Intern','GrowthNest','Marketing','Mumbai','On-site','₹7,000/month',7000,'3 Months',
         'Work on social media campaigns, SEO and creative content.','SEO, Social Media, Communication',DATE_ADD(CURDATE(), INTERVAL 50 DAY)
  UNION ALL SELECT 'Python Developer Intern','CodeOrbit','Development','Remote','Remote','₹12,000/month',12000,'6 Months',
         'Help develop automation tools and backend services.','Python, SQL, Git',DATE_ADD(CURDATE(), INTERVAL 75 DAY)
  UNION ALL SELECT 'Content Writing Intern','StoryHive','Writing','Ahmedabad','Hybrid','₹6,000/month',6000,'2 Months',
         'Create engaging articles, blogs and brand storytelling.','English, Research, Blogging',DATE_ADD(CURDATE(), INTERVAL 40 DAY)
  UNION ALL SELECT 'Data Analyst Intern','InsightFlow','Analytics','Bengaluru','On-site','₹15,000/month',15000,'4 Months',
         'Analyze datasets and create meaningful reports and dashboards.','Excel, SQL, Data Visualization',DATE_ADD(CURDATE(), INTERVAL 90 DAY)
) AS x
WHERE NOT EXISTS (SELECT 1 FROM `internships` WHERE 1 = 1);

-- =====================================================================
-- DEMO DATA  (safe to import again: nothing is duplicated)
-- Admin login :  admin@internify.com   /  Admin@1234
-- Student login: any email below (example aarav.shah@demo.com) / Student@123
-- Change the admin password after the first login (Admin > Settings).
-- =====================================================================
INSERT IGNORE INTO `admins` (`full_name`,`email`,`password`) VALUES
('Admin','admin@internify.com','$2y$10$N8wTKZt.CQlvIuJBI9B9auUOwWRh8YXBm8y6oPrxcaGGz9m63TR9O');

-- more internships (added only if a row with the same title + company is missing)
INSERT INTO `internships`
  (`title`,`company`,`category`,`location`,`type`,`stipend`,`stipend_amount`,`duration`,`description`,`required_skills`,`deadline`,`status`)
SELECT x.* FROM (
  SELECT 'PHP Developer Intern' AS t,'WebNexus Technologies' AS c,'Development' AS cat,'Ahmedabad' AS loc,'On-site' AS ty,'₹9,000/month' AS st,9000 AS sa,'3 Months' AS du,
         'Develop and maintain PHP and MySQL web applications with the senior team.' AS de,'PHP, MySQL, JavaScript' AS sk,DATE_ADD(CURDATE(), INTERVAL 2 DAY) AS dl,'Active' AS stt
  UNION ALL SELECT 'Graphic Design Intern','ColorWave Creative','Design','Surat','Hybrid','₹6,500/month',6500,'2 Months','Create posters, social media creatives and brand material.','Photoshop, Illustrator, Creativity',DATE_ADD(CURDATE(), INTERVAL 20 DAY),'Active'
  UNION ALL SELECT 'SEO Executive Intern','RankUp Digital','Marketing','Remote','Remote','₹5,000/month',5000,'3 Months','Optimise websites for search engines and track keyword rankings.','SEO, Analytics, Content',DATE_ADD(CURDATE(), INTERVAL 35 DAY),'Active'
  UNION ALL SELECT 'Technical Content Writer','DevDocs India','Writing','Remote','Remote','Unpaid',0,'2 Months','Write tutorials and documentation for developer products.','English, Research, Technical Writing',DATE_ADD(CURDATE(), INTERVAL 28 DAY),'Active'
  UNION ALL SELECT 'Business Analyst Intern','FinEdge Solutions','Analytics','Mumbai','Hybrid','₹14,000/month',14000,'6 Months','Gather requirements and create reports for banking clients.','Excel, SQL, Communication',DATE_ADD(CURDATE(), INTERVAL 55 DAY),'Active'
  UNION ALL SELECT 'React Developer Intern','Appify Labs','Development','Bengaluru','Remote','₹15,000/month',15000,'4 Months','Build modern single-page applications with React.','React, JavaScript, Git',DATE_ADD(CURDATE(), INTERVAL 3 DAY),'Active'
  UNION ALL SELECT 'Social Media Intern','BrandBuzz','Marketing','Pune','On-site','₹5,500/month',5500,'2 Months','Plan and schedule content for Instagram and LinkedIn.','Canva, Social Media, Writing',DATE_ADD(CURDATE(), INTERVAL 15 DAY),'Inactive'
) AS x
WHERE NOT EXISTS (SELECT 1 FROM `internships` i2 WHERE i2.`title` = x.t AND i2.`company` = x.c);

-- demo students (password for all: Student@123)
INSERT IGNORE INTO `students`
  (`full_name`,`email`,`mobile`,`gender`,`dob`,`college`,`course`,`semester`,`department`,`skills`,`pref_category`,`pref_location`,`password`,`created_at`)
VALUES('Aarav Shah','aarav.shah@demo.com','9347712782','Male','2004-03-14','Gujarat University','BCA',3,'Computer Applications','HTML, CSS, PHP','Development','Ahmedabad','$2y$10$Usz6JJOuuLPFJ99U.z7.t.1ptzNFt/JlvdcBa1MQ4/e41rvBPz/pa',DATE_SUB(NOW(), INTERVAL 140 DAY)),
('Diya Patel','diya.patel@demo.com','9161973069','Female','2003-11-02','Gujarat University','BCA',5,'Computer Applications','Python, SQL, Excel','Analytics','Remote','$2y$10$Usz6JJOuuLPFJ99U.z7.t.1ptzNFt/JlvdcBa1MQ4/e41rvBPz/pa',DATE_SUB(NOW(), INTERVAL 118 DAY)),
('Rohan Mehta','rohan.mehta@demo.com','9423938499','Male','2002-07-21','LJ Institute','B.E / B.Tech',6,'Computer Engineering','Java, Git, React','Development','Bengaluru','$2y$10$Usz6JJOuuLPFJ99U.z7.t.1ptzNFt/JlvdcBa1MQ4/e41rvBPz/pa',DATE_SUB(NOW(), INTERVAL 100 DAY)),
('Isha Joshi','isha.joshi@demo.com','9698935572','Female','2004-01-09','Nirma University','BBA',3,'Marketing','SEO, Social Media, Canva','Marketing','Mumbai','$2y$10$Usz6JJOuuLPFJ99U.z7.t.1ptzNFt/JlvdcBa1MQ4/e41rvBPz/pa',DATE_SUB(NOW(), INTERVAL 86 DAY)),
('Kabir Desai','kabir.desai@demo.com','9051847156','Male','2003-05-30','Nirma University','MCA',2,'Computer Applications','Node.js, MongoDB, JavaScript','Development','Pune','$2y$10$Usz6JJOuuLPFJ99U.z7.t.1ptzNFt/JlvdcBa1MQ4/e41rvBPz/pa',DATE_SUB(NOW(), INTERVAL 70 DAY)),
('Meera Nair','meera.nair@demo.com','9077777868','Female','2004-09-18','HL College','B.Com',3,'Commerce','Excel, Tally, Communication','Analytics','Ahmedabad','$2y$10$Usz6JJOuuLPFJ99U.z7.t.1ptzNFt/JlvdcBa1MQ4/e41rvBPz/pa',DATE_SUB(NOW(), INTERVAL 55 DAY)),
('Vivaan Trivedi','vivaan.trivedi@demo.com','9881836553','Male','2002-12-25','LJ Institute','B.Sc (IT)',5,'Information Technology','C++, Linux, Networking','Development','Surat','$2y$10$Usz6JJOuuLPFJ99U.z7.t.1ptzNFt/JlvdcBa1MQ4/e41rvBPz/pa',DATE_SUB(NOW(), INTERVAL 42 DAY)),
('Anaya Kapoor','anaya.kapoor@demo.com','9575398922','Female','2003-04-12','Gujarat University','BCA',5,'Computer Applications','Figma, Photoshop, Creativity','Design','Remote','$2y$10$Usz6JJOuuLPFJ99U.z7.t.1ptzNFt/JlvdcBa1MQ4/e41rvBPz/pa',DATE_SUB(NOW(), INTERVAL 30 DAY)),
('Arjun Rana','arjun.rana@demo.com','9101071364','Male','2004-06-07','SAL Institute','Diploma',4,'Information Technology','HTML, JavaScript, Bootstrap','Development','Vadodara','$2y$10$Usz6JJOuuLPFJ99U.z7.t.1ptzNFt/JlvdcBa1MQ4/e41rvBPz/pa',DATE_SUB(NOW(), INTERVAL 21 DAY)),
('Sneha Iyer','sneha.iyer@demo.com','9392655486','Female','2003-08-15','Nirma University','MBA',2,'Marketing','Content Writing, Blogging, English','Writing','Delhi','$2y$10$Usz6JJOuuLPFJ99U.z7.t.1ptzNFt/JlvdcBa1MQ4/e41rvBPz/pa',DATE_SUB(NOW(), INTERVAL 12 DAY)),
('Yash Parmar','yash.parmar@demo.com','9625763863','Male','2004-02-27','HL College','BCA',3,'Computer Applications','PHP, MySQL, Git','Development','Ahmedabad','$2y$10$Usz6JJOuuLPFJ99U.z7.t.1ptzNFt/JlvdcBa1MQ4/e41rvBPz/pa',DATE_SUB(NOW(), INTERVAL 5 DAY)),
('Pooja Rathod','pooja.rathod@demo.com','9062275869','Female','2003-10-03','Gujarat University','BCA',5,'Computer Applications','Data Visualization, SQL','Analytics','Hyderabad','$2y$10$Usz6JJOuuLPFJ99U.z7.t.1ptzNFt/JlvdcBa1MQ4/e41rvBPz/pa',DATE_SUB(NOW(), INTERVAL 1 DAY));
-- demo applications
INSERT IGNORE INTO `applications` (`student_id`,`internship_id`,`status`,`applied_at`)
SELECT s.id, i.id, v.st, DATE_SUB(NOW(), INTERVAL v.mi MINUTE)
FROM (
SELECT 'aarav.shah@demo.com' AS em,'Frontend Developer Intern' AS tt,'Pending' AS st,31751 AS mi
  UNION ALL SELECT 'aarav.shah@demo.com' AS em,'Python Developer Intern' AS tt,'Pending' AS st,88274 AS mi
  UNION ALL SELECT 'diya.patel@demo.com' AS em,'Data Analyst Intern' AS tt,'Approved' AS st,40916 AS mi
  UNION ALL SELECT 'diya.patel@demo.com' AS em,'Business Analyst Intern' AS tt,'Approved' AS st,10486 AS mi
  UNION ALL SELECT 'rohan.mehta@demo.com' AS em,'Frontend Developer Intern' AS tt,'Rejected' AS st,102536 AS mi
  UNION ALL SELECT 'rohan.mehta@demo.com' AS em,'Python Developer Intern' AS tt,'Pending' AS st,76440 AS mi
  UNION ALL SELECT 'isha.joshi@demo.com' AS em,'Digital Marketing Intern' AS tt,'Pending' AS st,33704 AS mi
  UNION ALL SELECT 'isha.joshi@demo.com' AS em,'SEO Executive Intern' AS tt,'Pending' AS st,116739 AS mi
  UNION ALL SELECT 'isha.joshi@demo.com' AS em,'Technical Content Writer' AS tt,'Approved' AS st,101377 AS mi
  UNION ALL SELECT 'isha.joshi@demo.com' AS em,'Content Writing Intern' AS tt,'Approved' AS st,10588 AS mi
  UNION ALL SELECT 'kabir.desai@demo.com' AS em,'Frontend Developer Intern' AS tt,'Pending' AS st,58545 AS mi
  UNION ALL SELECT 'kabir.desai@demo.com' AS em,'Python Developer Intern' AS tt,'Pending' AS st,83774 AS mi
  UNION ALL SELECT 'kabir.desai@demo.com' AS em,'PHP Developer Intern' AS tt,'Approved' AS st,33369 AS mi
  UNION ALL SELECT 'meera.nair@demo.com' AS em,'Data Analyst Intern' AS tt,'Pending' AS st,47871 AS mi
  UNION ALL SELECT 'meera.nair@demo.com' AS em,'Business Analyst Intern' AS tt,'Pending' AS st,66863 AS mi
  UNION ALL SELECT 'meera.nair@demo.com' AS em,'UI/UX Design Intern' AS tt,'Pending' AS st,6188 AS mi
  UNION ALL SELECT 'vivaan.trivedi@demo.com' AS em,'Frontend Developer Intern' AS tt,'Pending' AS st,45625 AS mi
  UNION ALL SELECT 'vivaan.trivedi@demo.com' AS em,'Python Developer Intern' AS tt,'Approved' AS st,6346 AS mi
  UNION ALL SELECT 'anaya.kapoor@demo.com' AS em,'UI/UX Design Intern' AS tt,'Approved' AS st,16433 AS mi
  UNION ALL SELECT 'anaya.kapoor@demo.com' AS em,'Graphic Design Intern' AS tt,'Pending' AS st,36860 AS mi
  UNION ALL SELECT 'anaya.kapoor@demo.com' AS em,'Data Analyst Intern' AS tt,'Rejected' AS st,3365 AS mi
  UNION ALL SELECT 'arjun.rana@demo.com' AS em,'Frontend Developer Intern' AS tt,'Approved' AS st,1757 AS mi
  UNION ALL SELECT 'arjun.rana@demo.com' AS em,'Python Developer Intern' AS tt,'Approved' AS st,29497 AS mi
  UNION ALL SELECT 'sneha.iyer@demo.com' AS em,'Content Writing Intern' AS tt,'Rejected' AS st,8995 AS mi
  UNION ALL SELECT 'sneha.iyer@demo.com' AS em,'Technical Content Writer' AS tt,'Rejected' AS st,363 AS mi
  UNION ALL SELECT 'sneha.iyer@demo.com' AS em,'Graphic Design Intern' AS tt,'Approved' AS st,3385 AS mi
  UNION ALL SELECT 'yash.parmar@demo.com' AS em,'Frontend Developer Intern' AS tt,'Approved' AS st,1847 AS mi
  UNION ALL SELECT 'yash.parmar@demo.com' AS em,'Python Developer Intern' AS tt,'Rejected' AS st,4828 AS mi
  UNION ALL SELECT 'yash.parmar@demo.com' AS em,'PHP Developer Intern' AS tt,'Pending' AS st,411 AS mi
  UNION ALL SELECT 'pooja.rathod@demo.com' AS em,'Data Analyst Intern' AS tt,'Rejected' AS st,285 AS mi
  UNION ALL SELECT 'pooja.rathod@demo.com' AS em,'Business Analyst Intern' AS tt,'Rejected' AS st,699 AS mi
) AS v
JOIN `students` s ON s.email = v.em
JOIN `internships` i ON i.title = v.tt;
-- demo student login history (inserted only when login_logs is empty)
SET @first_run = (SELECT COUNT(*) = 0 FROM `login_logs`);
INSERT INTO `login_logs` (`student_id`,`email`,`status`,`ip_address`,`user_agent`,`created_at`)
SELECT s.id, s.email, v.st, '127.0.0.1', 'Demo data', DATE_SUB(NOW(), INTERVAL v.mi MINUTE)
FROM (
SELECT 'aarav.shah@demo.com' AS em,'success' AS st,85114 AS mi
  UNION ALL SELECT 'aarav.shah@demo.com' AS em,'success' AS st,30420 AS mi
  UNION ALL SELECT 'aarav.shah@demo.com' AS em,'success' AS st,54957 AS mi
  UNION ALL SELECT 'aarav.shah@demo.com' AS em,'success' AS st,84972 AS mi
  UNION ALL SELECT 'aarav.shah@demo.com' AS em,'success' AS st,179411 AS mi
  UNION ALL SELECT 'aarav.shah@demo.com' AS em,'success' AS st,66509 AS mi
  UNION ALL SELECT 'aarav.shah@demo.com' AS em,'success' AS st,103684 AS mi
  UNION ALL SELECT 'aarav.shah@demo.com' AS em,'success' AS st,53709 AS mi
  UNION ALL SELECT 'aarav.shah@demo.com' AS em,'success' AS st,196218 AS mi
  UNION ALL SELECT 'aarav.shah@demo.com' AS em,'failed' AS st,116768 AS mi
  UNION ALL SELECT 'aarav.shah@demo.com' AS em,'failed' AS st,189272 AS mi
  UNION ALL SELECT 'diya.patel@demo.com' AS em,'success' AS st,124597 AS mi
  UNION ALL SELECT 'diya.patel@demo.com' AS em,'success' AS st,9107 AS mi
  UNION ALL SELECT 'diya.patel@demo.com' AS em,'success' AS st,166491 AS mi
  UNION ALL SELECT 'diya.patel@demo.com' AS em,'success' AS st,143455 AS mi
  UNION ALL SELECT 'diya.patel@demo.com' AS em,'success' AS st,126097 AS mi
  UNION ALL SELECT 'diya.patel@demo.com' AS em,'success' AS st,102641 AS mi
  UNION ALL SELECT 'diya.patel@demo.com' AS em,'success' AS st,72408 AS mi
  UNION ALL SELECT 'diya.patel@demo.com' AS em,'success' AS st,72106 AS mi
  UNION ALL SELECT 'diya.patel@demo.com' AS em,'success' AS st,88489 AS mi
  UNION ALL SELECT 'diya.patel@demo.com' AS em,'success' AS st,73503 AS mi
  UNION ALL SELECT 'diya.patel@demo.com' AS em,'success' AS st,34628 AS mi
  UNION ALL SELECT 'diya.patel@demo.com' AS em,'success' AS st,37891 AS mi
  UNION ALL SELECT 'diya.patel@demo.com' AS em,'success' AS st,28912 AS mi
  UNION ALL SELECT 'diya.patel@demo.com' AS em,'failed' AS st,109493 AS mi
  UNION ALL SELECT 'rohan.mehta@demo.com' AS em,'success' AS st,580 AS mi
  UNION ALL SELECT 'rohan.mehta@demo.com' AS em,'success' AS st,27909 AS mi
  UNION ALL SELECT 'rohan.mehta@demo.com' AS em,'success' AS st,17652 AS mi
  UNION ALL SELECT 'rohan.mehta@demo.com' AS em,'success' AS st,112346 AS mi
  UNION ALL SELECT 'isha.joshi@demo.com' AS em,'success' AS st,112705 AS mi
  UNION ALL SELECT 'isha.joshi@demo.com' AS em,'success' AS st,28009 AS mi
  UNION ALL SELECT 'isha.joshi@demo.com' AS em,'success' AS st,46435 AS mi
  UNION ALL SELECT 'isha.joshi@demo.com' AS em,'success' AS st,111252 AS mi
  UNION ALL SELECT 'isha.joshi@demo.com' AS em,'success' AS st,86525 AS mi
  UNION ALL SELECT 'isha.joshi@demo.com' AS em,'success' AS st,21029 AS mi
  UNION ALL SELECT 'isha.joshi@demo.com' AS em,'failed' AS st,85451 AS mi
  UNION ALL SELECT 'kabir.desai@demo.com' AS em,'success' AS st,56247 AS mi
  UNION ALL SELECT 'kabir.desai@demo.com' AS em,'success' AS st,26024 AS mi
  UNION ALL SELECT 'kabir.desai@demo.com' AS em,'success' AS st,62678 AS mi
  UNION ALL SELECT 'kabir.desai@demo.com' AS em,'success' AS st,48010 AS mi
  UNION ALL SELECT 'kabir.desai@demo.com' AS em,'success' AS st,29328 AS mi
  UNION ALL SELECT 'kabir.desai@demo.com' AS em,'success' AS st,3090 AS mi
  UNION ALL SELECT 'kabir.desai@demo.com' AS em,'success' AS st,96850 AS mi
  UNION ALL SELECT 'kabir.desai@demo.com' AS em,'success' AS st,26626 AS mi
  UNION ALL SELECT 'kabir.desai@demo.com' AS em,'success' AS st,99387 AS mi
  UNION ALL SELECT 'kabir.desai@demo.com' AS em,'success' AS st,96785 AS mi
  UNION ALL SELECT 'kabir.desai@demo.com' AS em,'failed' AS st,16552 AS mi
  UNION ALL SELECT 'kabir.desai@demo.com' AS em,'failed' AS st,48050 AS mi
  UNION ALL SELECT 'meera.nair@demo.com' AS em,'success' AS st,14764 AS mi
  UNION ALL SELECT 'meera.nair@demo.com' AS em,'success' AS st,70788 AS mi
  UNION ALL SELECT 'meera.nair@demo.com' AS em,'success' AS st,49514 AS mi
  UNION ALL SELECT 'meera.nair@demo.com' AS em,'success' AS st,71074 AS mi
  UNION ALL SELECT 'meera.nair@demo.com' AS em,'success' AS st,30891 AS mi
  UNION ALL SELECT 'meera.nair@demo.com' AS em,'success' AS st,20787 AS mi
  UNION ALL SELECT 'meera.nair@demo.com' AS em,'success' AS st,74247 AS mi
  UNION ALL SELECT 'meera.nair@demo.com' AS em,'success' AS st,69993 AS mi
  UNION ALL SELECT 'vivaan.trivedi@demo.com' AS em,'success' AS st,36757 AS mi
  UNION ALL SELECT 'vivaan.trivedi@demo.com' AS em,'success' AS st,20364 AS mi
  UNION ALL SELECT 'vivaan.trivedi@demo.com' AS em,'success' AS st,48024 AS mi
  UNION ALL SELECT 'vivaan.trivedi@demo.com' AS em,'success' AS st,32428 AS mi
  UNION ALL SELECT 'vivaan.trivedi@demo.com' AS em,'success' AS st,1468 AS mi
  UNION ALL SELECT 'vivaan.trivedi@demo.com' AS em,'success' AS st,24963 AS mi
  UNION ALL SELECT 'vivaan.trivedi@demo.com' AS em,'failed' AS st,17989 AS mi
  UNION ALL SELECT 'anaya.kapoor@demo.com' AS em,'success' AS st,43552 AS mi
  UNION ALL SELECT 'anaya.kapoor@demo.com' AS em,'success' AS st,20987 AS mi
  UNION ALL SELECT 'anaya.kapoor@demo.com' AS em,'success' AS st,42500 AS mi
  UNION ALL SELECT 'anaya.kapoor@demo.com' AS em,'success' AS st,16213 AS mi
  UNION ALL SELECT 'anaya.kapoor@demo.com' AS em,'success' AS st,3105 AS mi
  UNION ALL SELECT 'anaya.kapoor@demo.com' AS em,'success' AS st,4552 AS mi
  UNION ALL SELECT 'anaya.kapoor@demo.com' AS em,'success' AS st,21801 AS mi
  UNION ALL SELECT 'anaya.kapoor@demo.com' AS em,'success' AS st,14609 AS mi
  UNION ALL SELECT 'anaya.kapoor@demo.com' AS em,'success' AS st,22239 AS mi
  UNION ALL SELECT 'anaya.kapoor@demo.com' AS em,'success' AS st,40944 AS mi
  UNION ALL SELECT 'anaya.kapoor@demo.com' AS em,'success' AS st,37441 AS mi
  UNION ALL SELECT 'anaya.kapoor@demo.com' AS em,'success' AS st,22268 AS mi
  UNION ALL SELECT 'anaya.kapoor@demo.com' AS em,'failed' AS st,36658 AS mi
  UNION ALL SELECT 'arjun.rana@demo.com' AS em,'success' AS st,30362 AS mi
  UNION ALL SELECT 'arjun.rana@demo.com' AS em,'success' AS st,18081 AS mi
  UNION ALL SELECT 'arjun.rana@demo.com' AS em,'success' AS st,9129 AS mi
  UNION ALL SELECT 'arjun.rana@demo.com' AS em,'success' AS st,7644 AS mi
  UNION ALL SELECT 'arjun.rana@demo.com' AS em,'failed' AS st,14488 AS mi
  UNION ALL SELECT 'arjun.rana@demo.com' AS em,'failed' AS st,17754 AS mi
  UNION ALL SELECT 'sneha.iyer@demo.com' AS em,'success' AS st,15926 AS mi
  UNION ALL SELECT 'sneha.iyer@demo.com' AS em,'success' AS st,16002 AS mi
  UNION ALL SELECT 'sneha.iyer@demo.com' AS em,'success' AS st,3010 AS mi
  UNION ALL SELECT 'sneha.iyer@demo.com' AS em,'success' AS st,154 AS mi
  UNION ALL SELECT 'sneha.iyer@demo.com' AS em,'success' AS st,13436 AS mi
  UNION ALL SELECT 'sneha.iyer@demo.com' AS em,'success' AS st,17951 AS mi
  UNION ALL SELECT 'sneha.iyer@demo.com' AS em,'success' AS st,3506 AS mi
  UNION ALL SELECT 'sneha.iyer@demo.com' AS em,'success' AS st,13445 AS mi
  UNION ALL SELECT 'sneha.iyer@demo.com' AS em,'success' AS st,14758 AS mi
  UNION ALL SELECT 'yash.parmar@demo.com' AS em,'success' AS st,5894 AS mi
  UNION ALL SELECT 'yash.parmar@demo.com' AS em,'success' AS st,14 AS mi
  UNION ALL SELECT 'yash.parmar@demo.com' AS em,'success' AS st,7865 AS mi
  UNION ALL SELECT 'yash.parmar@demo.com' AS em,'success' AS st,539 AS mi
  UNION ALL SELECT 'yash.parmar@demo.com' AS em,'success' AS st,7342 AS mi
  UNION ALL SELECT 'yash.parmar@demo.com' AS em,'success' AS st,5212 AS mi
  UNION ALL SELECT 'yash.parmar@demo.com' AS em,'success' AS st,2285 AS mi
  UNION ALL SELECT 'yash.parmar@demo.com' AS em,'success' AS st,1468 AS mi
  UNION ALL SELECT 'yash.parmar@demo.com' AS em,'success' AS st,3097 AS mi
  UNION ALL SELECT 'yash.parmar@demo.com' AS em,'success' AS st,3393 AS mi
  UNION ALL SELECT 'yash.parmar@demo.com' AS em,'success' AS st,2222 AS mi
  UNION ALL SELECT 'yash.parmar@demo.com' AS em,'failed' AS st,3145 AS mi
  UNION ALL SELECT 'yash.parmar@demo.com' AS em,'failed' AS st,6189 AS mi
  UNION ALL SELECT 'pooja.rathod@demo.com' AS em,'success' AS st,757 AS mi
  UNION ALL SELECT 'pooja.rathod@demo.com' AS em,'success' AS st,1909 AS mi
  UNION ALL SELECT 'pooja.rathod@demo.com' AS em,'success' AS st,2286 AS mi
  UNION ALL SELECT 'pooja.rathod@demo.com' AS em,'success' AS st,544 AS mi
  UNION ALL SELECT 'pooja.rathod@demo.com' AS em,'success' AS st,536 AS mi
  UNION ALL SELECT 'pooja.rathod@demo.com' AS em,'failed' AS st,893 AS mi
  UNION ALL SELECT 'pooja.rathod@demo.com' AS em,'failed' AS st,2235 AS mi
) AS v
JOIN `students` s ON s.email = v.em
WHERE @first_run = 1;

-- a demo login can never be older than the demo student's registration
UPDATE `login_logs` l JOIN `students` s ON s.id = l.student_id
   SET l.`created_at` = DATE_ADD(s.`created_at`, INTERVAL 1 HOUR)
 WHERE l.`user_agent` = 'Demo data' AND l.`created_at` < s.`created_at`;

-- last_login = newest successful login of each demo student
UPDATE `students` s
   SET s.`last_login` = (SELECT MAX(l.`created_at`) FROM `login_logs` l WHERE l.`student_id` = s.`id` AND l.`status` = 'success')
 WHERE s.`last_login` IS NULL AND s.`email` LIKE '%@demo.com';

-- notifications for demo students (only on first import)
SET @first_run = (SELECT COUNT(*) = 0 FROM `notifications` n JOIN `students` s ON s.id = n.student_id WHERE s.email LIKE '%@demo.com');
INSERT INTO `notifications` (`student_id`,`title`,`message`,`type`,`link`,`is_read`,`created_at`)
SELECT s.id, 'Welcome to Internify! 🎉', 'Complete your profile and upload your resume to get noticed by recruiters.', 'system', 'upload-resume.php', 1, s.created_at
FROM `students` s WHERE s.email LIKE '%@demo.com' AND @first_run = 1;
INSERT INTO `notifications` (`student_id`,`title`,`message`,`type`,`link`,`is_read`)
SELECT a.student_id, 'Application approved 🎉', CONCAT('Congratulations! Your application for "', i.title, '" at ', i.company, ' was approved.'), 'application', 'my-applications.php', 0
FROM `applications` a JOIN `internships` i ON i.id = a.internship_id JOIN `students` s ON s.id = a.student_id
WHERE a.status = 'Approved' AND s.email LIKE '%@demo.com' AND @first_run = 1;
INSERT INTO `notifications` (`student_id`,`title`,`message`,`type`,`link`,`is_read`)
SELECT a.student_id, 'Application update', CONCAT('Your application for "', i.title, '" at ', i.company, ' was not selected this time. Keep applying!'), 'application', 'my-applications.php', 0
FROM `applications` a JOIN `internships` i ON i.id = a.internship_id JOIN `students` s ON s.id = a.student_id
WHERE a.status = 'Rejected' AND s.email LIKE '%@demo.com' AND @first_run = 1;

-- feedback (only when the table is empty)
SET @first_run = (SELECT COUNT(*) = 0 FROM `feedback`);
INSERT INTO `feedback` (`student_id`,`subject`,`message`,`rating`,`status`,`created_at`)
SELECT s.id, v.sub, v.msg, v.rt, v.st, DATE_SUB(NOW(), INTERVAL v.d DAY)
FROM (
  SELECT 'aarav.shah@demo.com' AS em,'Search filters are great' AS sub,'The category and location filters helped me find a suitable internship quickly.' AS msg,5 AS rt,'Reviewed' AS st,20 AS d
  UNION ALL SELECT 'diya.patel@demo.com','Add more analytics roles','Please add more data analyst and business analyst openings for BCA students.',4,'New',9
  UNION ALL SELECT 'isha.joshi@demo.com','Resume upload problem','My DOCX resume was rejected once. After re-saving the file it worked fine.',3,'Resolved',15
  UNION ALL SELECT 'kabir.desai@demo.com','Nice dashboard','Profile completion and deadline alerts are very useful. Thank you!',5,'New',4
  UNION ALL SELECT 'arjun.rana@demo.com','Mobile layout','On my phone the tables need scrolling sideways. Everything else looks good.',4,'New',2
) AS v JOIN `students` s ON s.email = v.em
WHERE @first_run = 1;

-- admin activity log samples (only when the table is empty)
SET @first_run = (SELECT COUNT(*) = 0 FROM `admin_activity_logs`);
INSERT INTO `admin_activity_logs` (`admin_id`,`admin_name`,`action`,`entity_type`,`entity_id`,`description`,`ip_address`,`created_at`)
SELECT a.id, a.full_name, v.ac, v.et, NULL, v.ds, '127.0.0.1', DATE_SUB(NOW(), INTERVAL v.d DAY)
FROM (
  SELECT 'internship_add' AS ac,'internship' AS et,'Added internship "PHP Developer Intern" at WebNexus Technologies' AS ds,12 AS d
  UNION ALL SELECT 'internship_add','internship','Added internship "React Developer Intern" at Appify Labs',10
  UNION ALL SELECT 'student_add','student','Added student Yash Parmar',6
  UNION ALL SELECT 'application_status','application','Application #1 (Aarav Shah) changed Pending → Approved',5
  UNION ALL SELECT 'application_status','application','Application #4 (Diya Patel) changed Pending → Rejected',4
  UNION ALL SELECT 'internship_deactivate','internship','Deactivated internship "Social Media Intern"',3
  UNION ALL SELECT 'export','student','Exported students CSV (12 rows)',1
) AS v JOIN `admins` a ON a.email = 'admin@internify.com'
WHERE @first_run = 1;
