-- ============================================================
-- College Management System - Database Schema
-- Version: 1.0
-- ============================================================

CREATE DATABASE IF NOT EXISTS college_ms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE college_ms;

-- ============================================================
-- 1. DEPARTMENTS
-- ============================================================
CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    code VARCHAR(20) NOT NULL UNIQUE,
    description TEXT,
    hod_name VARCHAR(150),
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_dept_status (status)
) ENGINE=InnoDB;

-- ============================================================
-- 2. USERS (central auth table)
-- ============================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','teacher','student') NOT NULL,
    status ENUM('active','inactive','suspended') DEFAULT 'active',
    profile_photo VARCHAR(500) DEFAULT NULL,
    last_login DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_role (role),
    INDEX idx_user_status (status),
    INDEX idx_user_email (email)
) ENGINE=InnoDB;

-- ============================================================
-- 3. STUDENTS
-- ============================================================
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    enrollment_no VARCHAR(50) NOT NULL UNIQUE,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    gender ENUM('male','female','other') NOT NULL,
    dob DATE NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(100),
    state VARCHAR(100),
    guardian_name VARCHAR(150),
    guardian_phone VARCHAR(20),
    department_id INT NOT NULL,
    semester INT DEFAULT 1,
    admission_year YEAR NOT NULL,
    blood_group VARCHAR(5),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT,
    INDEX idx_student_dept (department_id),
    INDEX idx_student_semester (semester),
    INDEX idx_student_enrollment (enrollment_no)
) ENGINE=InnoDB;

-- ============================================================
-- 4. TEACHERS
-- ============================================================
CREATE TABLE teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    employee_id VARCHAR(50) NOT NULL UNIQUE,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    gender ENUM('male','female','other') NOT NULL,
    dob DATE,
    phone VARCHAR(20),
    qualification VARCHAR(255),
    specialization VARCHAR(255),
    experience_years INT DEFAULT 0,
    department_id INT NOT NULL,
    designation VARCHAR(100),
    joining_date DATE,
    address TEXT,
    bio TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT,
    INDEX idx_teacher_dept (department_id),
    INDEX idx_teacher_empid (employee_id)
) ENGINE=InnoDB;

-- ============================================================
-- 5. COURSES
-- ============================================================
CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    code VARCHAR(30) NOT NULL UNIQUE,
    department_id INT NOT NULL,
    duration_years INT DEFAULT 4,
    total_semesters INT DEFAULT 8,
    description TEXT,
    eligibility TEXT,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT,
    INDEX idx_course_dept (department_id),
    INDEX idx_course_status (status)
) ENGINE=InnoDB;

-- ============================================================
-- 6. SUBJECTS
-- ============================================================
CREATE TABLE subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    code VARCHAR(30) NOT NULL UNIQUE,
    course_id INT NOT NULL,
    semester INT NOT NULL,
    credit_hours INT DEFAULT 3,
    type ENUM('theory','practical','elective') DEFAULT 'theory',
    teacher_id INT DEFAULT NULL,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL,
    INDEX idx_subject_course (course_id),
    INDEX idx_subject_semester (semester),
    INDEX idx_subject_teacher (teacher_id)
) ENGINE=InnoDB;

-- ============================================================
-- 7. ENROLLMENTS
-- ============================================================
CREATE TABLE enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    academic_year VARCHAR(20) NOT NULL,
    semester INT NOT NULL,
    status ENUM('active','completed','dropped','suspended') DEFAULT 'active',
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_enrollment (student_id, course_id, academic_year, semester),
    INDEX idx_enrollment_student (student_id),
    INDEX idx_enrollment_course (course_id)
) ENGINE=InnoDB;

-- ============================================================
-- 8. ATTENDANCE
-- ============================================================
CREATE TABLE attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    date DATE NOT NULL,
    status ENUM('present','absent','late','excused') NOT NULL DEFAULT 'present',
    marked_by INT DEFAULT NULL,
    remarks VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (marked_by) REFERENCES teachers(id) ON DELETE SET NULL,
    UNIQUE KEY unique_attendance (student_id, subject_id, date),
    INDEX idx_att_student (student_id),
    INDEX idx_att_subject (subject_id),
    INDEX idx_att_date (date)
) ENGINE=InnoDB;

-- ============================================================
-- 9. ASSIGNMENTS
-- ============================================================
CREATE TABLE assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    subject_id INT NOT NULL,
    teacher_id INT NOT NULL,
    file_path VARCHAR(500),
    due_date DATETIME NOT NULL,
    total_marks INT DEFAULT 100,
    status ENUM('active','closed','draft') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    INDEX idx_assign_subject (subject_id),
    INDEX idx_assign_teacher (teacher_id),
    INDEX idx_assign_due (due_date)
) ENGINE=InnoDB;

-- ============================================================
-- 10. SUBMISSIONS
-- ============================================================
CREATE TABLE submissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    assignment_id INT NOT NULL,
    student_id INT NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    marks_obtained INT DEFAULT NULL,
    grade VARCHAR(5) DEFAULT NULL,
    feedback TEXT,
    graded_at DATETIME DEFAULT NULL,
    status ENUM('submitted','graded','late','resubmitted') DEFAULT 'submitted',
    FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    UNIQUE KEY unique_submission (assignment_id, student_id),
    INDEX idx_sub_assignment (assignment_id),
    INDEX idx_sub_student (student_id)
) ENGINE=InnoDB;

-- ============================================================
-- 11. RESULTS / EXAMS
-- ============================================================
CREATE TABLE exams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    exam_type ENUM('midterm','final','internal','practical') NOT NULL,
    semester INT NOT NULL,
    academic_year VARCHAR(20) NOT NULL,
    start_date DATE,
    end_date DATE,
    status ENUM('upcoming','ongoing','completed','published') DEFAULT 'upcoming',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_exam_semester (semester),
    INDEX idx_exam_status (status)
) ENGINE=InnoDB;

CREATE TABLE results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    exam_id INT NOT NULL,
    marks_obtained DECIMAL(5,2) DEFAULT 0,
    total_marks DECIMAL(5,2) DEFAULT 100,
    grade VARCHAR(5),
    grade_point DECIMAL(3,2) DEFAULT 0,
    remarks VARCHAR(255),
    published TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    UNIQUE KEY unique_result (student_id, subject_id, exam_id),
    INDEX idx_result_student (student_id),
    INDEX idx_result_exam (exam_id)
) ENGINE=InnoDB;

-- ============================================================
-- 12. TIMETABLE
-- ============================================================
CREATE TABLE timetable (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_id INT NOT NULL,
    teacher_id INT NOT NULL,
    day_of_week ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    room VARCHAR(50),
    semester INT NOT NULL,
    course_id INT NOT NULL,
    academic_year VARCHAR(20),
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    INDEX idx_tt_day (day_of_week),
    INDEX idx_tt_teacher (teacher_id),
    INDEX idx_tt_course_sem (course_id, semester)
) ENGINE=InnoDB;

-- ============================================================
-- 13. NOTICES
-- ============================================================
CREATE TABLE notices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    type ENUM('general','academic','exam','event','urgent') DEFAULT 'general',
    target_audience ENUM('all','students','teachers','department') DEFAULT 'all',
    department_id INT DEFAULT NULL,
    file_path VARCHAR(500),
    is_public TINYINT(1) DEFAULT 0,
    published TINYINT(1) DEFAULT 1,
    publish_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    expiry_date DATETIME DEFAULT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_notice_type (type),
    INDEX idx_notice_public (is_public),
    INDEX idx_notice_publish (publish_date)
) ENGINE=InnoDB;

-- ============================================================
-- 14. MESSAGES
-- ============================================================
CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    subject VARCHAR(255),
    body TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    read_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_msg_sender (sender_id),
    INDEX idx_msg_receiver (receiver_id),
    INDEX idx_msg_read (is_read)
) ENGINE=InnoDB;

-- ============================================================
-- 15. STUDY MATERIALS
-- ============================================================
CREATE TABLE study_materials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    subject_id INT NOT NULL,
    teacher_id INT NOT NULL,
    file_path VARCHAR(500),
    file_type ENUM('pdf','doc','ppt','link','other') DEFAULT 'pdf',
    external_link VARCHAR(500),
    download_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    INDEX idx_sm_subject (subject_id),
    INDEX idx_sm_teacher (teacher_id)
) ENGINE=InnoDB;

-- ============================================================
-- 16. EVENTS
-- ============================================================
CREATE TABLE events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    event_date DATE NOT NULL,
    start_time TIME,
    end_time TIME,
    venue VARCHAR(200),
    type ENUM('academic','cultural','sports','seminar','workshop','other') DEFAULT 'academic',
    image_path VARCHAR(500),
    is_public TINYINT(1) DEFAULT 1,
    status ENUM('upcoming','ongoing','completed','cancelled') DEFAULT 'upcoming',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_event_date (event_date),
    INDEX idx_event_status (status)
) ENGINE=InnoDB;

-- ============================================================
-- 17. COMPLAINTS
-- ============================================================
CREATE TABLE complaints (
    id INT AUTO_INCREMENT PRIMARY KEY,
    complaint_no VARCHAR(50) NOT NULL UNIQUE,
    student_id INT NOT NULL,
    subject VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    category ENUM('academic','infrastructure','faculty','hostel','other') DEFAULT 'other',
    priority ENUM('low','medium','high','urgent') DEFAULT 'medium',
    status ENUM('pending','in_progress','resolved','rejected') DEFAULT 'pending',
    admin_response TEXT,
    resolved_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    INDEX idx_complaint_student (student_id),
    INDEX idx_complaint_status (status)
) ENGINE=InnoDB;

-- ============================================================
-- 18. ADMISSION APPLICATIONS
-- ============================================================
CREATE TABLE admission_applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_no VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(200) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    gender ENUM('male','female','other') DEFAULT 'male',
    dob DATE DEFAULT NULL,
    address TEXT,
    city VARCHAR(100),
    state VARCHAR(100),
    course_id INT NOT NULL,
    qualification VARCHAR(255),
    percentage DECIMAL(5,2),
    document_path VARCHAR(500),
    status ENUM('pending','approved','rejected','waitlisted') DEFAULT 'pending',
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE RESTRICT,
    INDEX idx_app_status (status)
) ENGINE=InnoDB;

-- ============================================================
-- 19. CONTACT MESSAGES (public contact form)
-- ============================================================
CREATE TABLE contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_contact_read (is_read)
) ENGINE=InnoDB;

-- ============================================================
-- 20. FEE RECORDS (no payment gateway)
-- ============================================================
CREATE TABLE fee_structure (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    semester INT NOT NULL,
    tuition_fee DECIMAL(10,2) DEFAULT 0,
    lab_fee DECIMAL(10,2) DEFAULT 0,
    library_fee DECIMAL(10,2) DEFAULT 0,
    other_fee DECIMAL(10,2) DEFAULT 0,
    total_fee DECIMAL(10,2) DEFAULT 0,
    academic_year VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    INDEX idx_fee_course (course_id)
) ENGINE=InnoDB;

CREATE TABLE fee_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    fee_structure_id INT NOT NULL,
    amount_paid DECIMAL(10,2) NOT NULL,
    payment_date DATE NOT NULL,
    payment_method ENUM('cash','cheque','bank_transfer','other') DEFAULT 'cash',
    receipt_no VARCHAR(50) NOT NULL UNIQUE,
    remarks VARCHAR(255),
    status ENUM('paid','partial','pending') DEFAULT 'paid',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (fee_structure_id) REFERENCES fee_structure(id) ON DELETE CASCADE,
    INDEX idx_fee_student (student_id)
) ENGINE=InnoDB;

-- ============================================================
-- 21. SETTINGS
-- ============================================================
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- INSERT DEFAULT DATA
-- ============================================================

-- Default Admin User (password: Admin@123)
INSERT INTO users (username, email, password, role, status) VALUES
('admin', 'admin@college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active');

-- Default Settings
INSERT INTO settings (setting_key, setting_value) VALUES
('college_name', 'Sunrise College of Technology'),
('college_short_name', 'SCT'),
('college_email', 'info@sunrisecollege.edu'),
('college_phone', '+91-9876543210'),
('college_address', '123 University Road, Knowledge City, India'),
('college_website', 'www.sunrisecollege.edu'),
('academic_year', '2025-2026'),
('current_semester', '2'),
('attendance_warning_percent', '75');

-- Default Departments
INSERT INTO departments (name, code, description, status) VALUES
('Computer Science & Engineering', 'CSE', 'Department of Computer Science and Engineering', 'active'),
('Electronics & Communication', 'ECE', 'Department of Electronics and Communication Engineering', 'active'),
('Mechanical Engineering', 'ME', 'Department of Mechanical Engineering', 'active'),
('Civil Engineering', 'CE', 'Department of Civil Engineering', 'active'),
('Electrical Engineering', 'EE', 'Department of Electrical Engineering', 'active'),
('Information Technology', 'IT', 'Department of Information Technology', 'active'),
('Mathematics', 'MATH', 'Department of Mathematics', 'active'),
('Physics', 'PHY', 'Department of Physics', 'active');

-- Default Courses
INSERT INTO courses (name, code, department_id, duration_years, total_semesters, description, eligibility, status) VALUES
('B.Tech Computer Science', 'BTCS', 1, 4, 8, 'Bachelor of Technology in Computer Science & Engineering', '10+2 with PCM, Min 60%', 'active'),
('B.Tech Electronics', 'BTEC', 2, 4, 8, 'Bachelor of Technology in Electronics & Communication', '10+2 with PCM, Min 60%', 'active'),
('B.Tech Mechanical', 'BTME', 3, 4, 8, 'Bachelor of Technology in Mechanical Engineering', '10+2 with PCM, Min 60%', 'active'),
('B.Tech Civil', 'BTCE', 4, 4, 8, 'Bachelor of Technology in Civil Engineering', '10+2 with PCM, Min 60%', 'active'),
('B.Tech Electrical', 'BTEE', 5, 4, 8, 'Bachelor of Technology in Electrical Engineering', '10+2 with PCM, Min 60%', 'active'),
('B.Tech Information Technology', 'BTIT', 6, 4, 8, 'Bachelor of Technology in Information Technology', '10+2 with PCM, Min 60%', 'active'),
('M.Tech Computer Science', 'MTCS', 1, 2, 4, 'Master of Technology in Computer Science', 'B.Tech/BE with Min 60%', 'active'),
('MCA', 'MCA', 1, 3, 6, 'Master of Computer Applications', 'BCA/B.Sc with Min 55%', 'active');

-- Sample Teachers (password: Teacher@123 for all)
INSERT INTO users (username, email, password, role, status) VALUES
('prof.sharma', 'sharma@college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'active'),
('prof.patel', 'patel@college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'active'),
('prof.singh', 'singh@college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'active'),
('prof.kumar', 'kumar@college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'active'),
('prof.gupta', 'gupta@college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'active');

INSERT INTO teachers (user_id, employee_id, first_name, last_name, gender, phone, qualification, specialization, experience_years, department_id, designation, joining_date, bio) VALUES
(2, 'TCH001', 'Rajesh', 'Sharma', 'male', '9876543201', 'Ph.D in Computer Science', 'Artificial Intelligence', 15, 1, 'Professor', '2010-07-15', 'Expert in AI and Machine Learning with numerous publications.'),
(3, 'TCH002', 'Priya', 'Patel', 'female', '9876543202', 'M.Tech in Electronics', 'VLSI Design', 10, 2, 'Associate Professor', '2014-08-01', 'Specialized in VLSI and embedded systems design.'),
(4, 'TCH003', 'Amandeep', 'Singh', 'male', '9876543203', 'Ph.D in Mechanical', 'Thermodynamics', 12, 3, 'Professor', '2012-01-10', 'Research focus on renewable energy and thermodynamics.'),
(5, 'TCH004', 'Vikram', 'Kumar', 'male', '9876543204', 'M.Tech in CSE', 'Data Science', 8, 1, 'Assistant Professor', '2016-06-20', 'Passionate about data science and cloud computing.'),
(6, 'TCH005', 'Sneha', 'Gupta', 'female', '9876543205', 'Ph.D in IT', 'Cybersecurity', 11, 6, 'Associate Professor', '2013-03-15', 'Expert in network security and ethical hacking.');

-- Sample Students (password: Student@123 for all)
INSERT INTO users (username, email, password, role, status) VALUES
('rahul.cs', 'rahul@student.college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'active'),
('anita.ec', 'anita@student.college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'active'),
('mohit.me', 'mohit@student.college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'active'),
('deepa.cs', 'deepa@student.college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'active'),
('sanjay.it', 'sanjay@student.college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'active');

INSERT INTO students (user_id, enrollment_no, first_name, last_name, gender, dob, phone, address, city, state, guardian_name, guardian_phone, department_id, semester, admission_year) VALUES
(7, 'SCT2024CS001', 'Rahul', 'Verma', 'male', '2004-05-15', '8765432101', '45 MG Road, Block A', 'New Delhi', 'Delhi', 'Suresh Verma', '9988776655', 1, 3, 2024),
(8, 'SCT2024EC001', 'Anita', 'Joshi', 'female', '2004-08-22', '8765432102', '12 Lake View Colony', 'Mumbai', 'Maharashtra', 'Rakesh Joshi', '9988776656', 2, 3, 2024),
(9, 'SCT2024ME001', 'Mohit', 'Agarwal', 'male', '2003-12-10', '8765432103', '78 Gandhi Nagar', 'Jaipur', 'Rajasthan', 'Ramesh Agarwal', '9988776657', 3, 5, 2023),
(10, 'SCT2024CS002', 'Deepa', 'Nair', 'female', '2004-03-28', '8765432104', '33 Hill Street', 'Bangalore', 'Karnataka', 'Mohan Nair', '9988776658', 1, 3, 2024),
(11, 'SCT2024IT001', 'Sanjay', 'Mehta', 'male', '2004-01-05', '8765432105', '56 Station Road', 'Ahmedabad', 'Gujarat', 'Dinesh Mehta', '9988776659', 6, 3, 2024);

-- Sample Subjects
INSERT INTO subjects (name, code, course_id, semester, credit_hours, type, teacher_id, status) VALUES
('Data Structures', 'CS201', 1, 3, 4, 'theory', 1, 'active'),
('Object Oriented Programming', 'CS202', 1, 3, 4, 'theory', 4, 'active'),
('Database Management Systems', 'CS203', 1, 3, 3, 'theory', 1, 'active'),
('Computer Networks', 'CS204', 1, 3, 3, 'theory', 4, 'active'),
('DS Lab', 'CS205', 1, 3, 2, 'practical', 1, 'active'),
('Digital Electronics', 'EC201', 2, 3, 4, 'theory', 2, 'active'),
('Signals & Systems', 'EC202', 2, 3, 3, 'theory', 2, 'active'),
('Engineering Mechanics', 'ME301', 3, 5, 4, 'theory', 3, 'active'),
('Thermodynamics', 'ME302', 3, 5, 3, 'theory', 3, 'active'),
('Web Technologies', 'IT201', 6, 3, 4, 'theory', 5, 'active'),
('Information Security', 'IT202', 6, 3, 3, 'theory', 5, 'active');

-- Sample Enrollments
INSERT INTO enrollments (student_id, course_id, academic_year, semester, status) VALUES
(1, 1, '2025-2026', 3, 'active'),
(2, 2, '2025-2026', 3, 'active'),
(3, 3, '2025-2026', 5, 'active'),
(4, 1, '2025-2026', 3, 'active'),
(5, 6, '2025-2026', 3, 'active');

-- Sample Notices
INSERT INTO notices (title, content, type, target_audience, is_public, published, created_by) VALUES
('Mid-Semester Examination Schedule', 'The mid-semester examinations will commence from March 15, 2026. Detailed schedule will be published soon. All students are advised to prepare accordingly.', 'exam', 'all', 1, 1, 1),
('Annual Sports Day', 'Annual Sports Day will be held on April 5, 2026. Registrations are open for all events. Contact your department sports coordinator.', 'event', 'all', 1, 1, 1),
('Library Timing Update', 'Library will remain open from 8 AM to 10 PM during exam period. Digital library access is available 24/7.', 'general', 'all', 1, 1, 1),
('Workshop on AI & ML', 'A two-day workshop on Artificial Intelligence and Machine Learning will be conducted by Prof. Sharma on March 20-21, 2026.', 'academic', 'students', 0, 1, 1),
('Attendance Warning Notice', 'Students with less than 75% attendance will not be allowed to appear in the final examinations. Check your attendance regularly.', 'urgent', 'students', 0, 1, 1);

-- Sample Events
INSERT INTO events (title, description, event_date, start_time, end_time, venue, type, is_public, status, created_by) VALUES
('Annual Tech Fest 2026', 'Two-day technology festival featuring coding competitions, hackathons, robotics challenges, and tech talks by industry experts.', '2026-04-15', '09:00:00', '18:00:00', 'Main Auditorium & Labs', 'academic', 1, 'upcoming', 1),
('Sports Day', 'Annual inter-department sports competition with track events, team sports, and individual championships.', '2026-04-05', '07:00:00', '17:00:00', 'College Sports Ground', 'sports', 1, 'upcoming', 1),
('Guest Lecture: Future of Computing', 'Distinguished lecture by Dr. Anil Kapoor from IIT Delhi on quantum computing and its applications.', '2026-03-25', '14:00:00', '16:00:00', 'Seminar Hall', 'seminar', 1, 'upcoming', 1);

-- Sample Timetable (CSE Semester 3)
INSERT INTO timetable (subject_id, teacher_id, day_of_week, start_time, end_time, room, semester, course_id, academic_year) VALUES
(1, 1, 'Monday', '09:00:00', '10:00:00', 'Room 301', 3, 1, '2025-2026'),
(2, 4, 'Monday', '10:00:00', '11:00:00', 'Room 301', 3, 1, '2025-2026'),
(3, 1, 'Monday', '11:30:00', '12:30:00', 'Room 301', 3, 1, '2025-2026'),
(4, 4, 'Tuesday', '09:00:00', '10:00:00', 'Room 301', 3, 1, '2025-2026'),
(1, 1, 'Tuesday', '10:00:00', '11:00:00', 'Room 301', 3, 1, '2025-2026'),
(5, 1, 'Tuesday', '14:00:00', '16:00:00', 'Lab 101', 3, 1, '2025-2026'),
(2, 4, 'Wednesday', '09:00:00', '10:00:00', 'Room 301', 3, 1, '2025-2026'),
(3, 1, 'Wednesday', '10:00:00', '11:00:00', 'Room 301', 3, 1, '2025-2026'),
(4, 4, 'Wednesday', '11:30:00', '12:30:00', 'Room 301', 3, 1, '2025-2026'),
(1, 1, 'Thursday', '09:00:00', '10:00:00', 'Room 301', 3, 1, '2025-2026'),
(2, 4, 'Thursday', '10:00:00', '11:00:00', 'Room 301', 3, 1, '2025-2026'),
(5, 1, 'Thursday', '14:00:00', '16:00:00', 'Lab 101', 3, 1, '2025-2026'),
(3, 1, 'Friday', '09:00:00', '10:00:00', 'Room 301', 3, 1, '2025-2026'),
(4, 4, 'Friday', '10:00:00', '11:00:00', 'Room 301', 3, 1, '2025-2026'),
(1, 1, 'Friday', '11:30:00', '12:30:00', 'Room 301', 3, 1, '2025-2026');

-- Sample Assignments
INSERT INTO assignments (title, description, subject_id, teacher_id, due_date, total_marks, status) VALUES
('Implement Binary Search Tree', 'Write a complete BST implementation with insert, delete, search, and traversal operations in C/C++.', 1, 1, '2026-03-15 23:59:59', 50, 'active'),
('OOP Design Patterns Project', 'Create a mini project demonstrating at least 3 design patterns (Singleton, Factory, Observer).', 2, 4, '2026-03-20 23:59:59', 100, 'active'),
('ER Diagram for Library System', 'Design a complete ER diagram for a library management system with at least 8 entities.', 3, 1, '2026-03-10 23:59:59', 30, 'active');

-- Sample Attendance  
INSERT INTO attendance (student_id, subject_id, date, status, marked_by) VALUES
(1, 1, '2026-02-24', 'present', 1),
(1, 2, '2026-02-24', 'present', 4),
(1, 3, '2026-02-24', 'present', 1),
(1, 1, '2026-02-25', 'present', 1),
(1, 4, '2026-02-25', 'absent', 4),
(1, 5, '2026-02-25', 'present', 1),
(1, 1, '2026-02-26', 'present', 1),
(1, 2, '2026-02-26', 'late', 4),
(1, 3, '2026-02-26', 'present', 1),
(4, 1, '2026-02-24', 'present', 1),
(4, 2, '2026-02-24', 'absent', 4),
(4, 3, '2026-02-24', 'present', 1),
(4, 1, '2026-02-25', 'present', 1),
(4, 4, '2026-02-25', 'present', 4);
