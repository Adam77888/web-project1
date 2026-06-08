CREATE DATABASE IF NOT EXISTS student_registration CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE student_registration;

CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_number VARCHAR(30) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(20) NOT NULL UNIQUE,
    title VARCHAR(120) NOT NULL,
    description TEXT,
    image_url VARCHAR(255) NULL,
    credit_hours TINYINT UNSIGNED DEFAULT 3,
    capacity INT NOT NULL CHECK (capacity > 0),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS course_prerequisites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    prerequisite_course_id INT NOT NULL,
    UNIQUE KEY unique_prereq (course_id, prerequisite_course_id),
    CONSTRAINT fk_cp_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    CONSTRAINT fk_cp_prereq FOREIGN KEY (prerequisite_course_id) REFERENCES courses(id) ON DELETE CASCADE,
    CONSTRAINT chk_self_prereq CHECK (course_id <> prerequisite_course_id)
);

CREATE TABLE IF NOT EXISTS registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_registration (student_id, course_id),
    CONSTRAINT fk_reg_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_reg_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS completed_courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    completion_status ENUM('passed','failed','incomplete') NOT NULL DEFAULT 'passed',
    UNIQUE KEY unique_completed (student_id, course_id),
    CONSTRAINT fk_cc_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_cc_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    type VARCHAR(50) NOT NULL DEFAULT 'general',
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    INDEX idx_notifications_student_created (student_id, created_at),
    INDEX idx_notifications_student_read (student_id, is_read)
);

INSERT INTO students (student_number, name, email, password) VALUES
('20230001', 'Lina Ahmad', 'lina@student.local', '$2y$10$y7j6EFh.Jj8YScQv5k0kQ.jR9X0cTVRG8Nf8QB4k1fuuWQDFf5fSO'),
('20230002', 'Omar Khaled', 'omar@student.local', '$2y$10$y7j6EFh.Jj8YScQv5k0kQ.jR9X0cTVRG8Nf8QB4k1fuuWQDFf5fSO')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO admins (name, email, password) VALUES
('System Admin', 'admin@local', '$2y$10$y7j6EFh.Jj8YScQv5k0kQ.jR9X0cTVRG8Nf8QB4k1fuuWQDFf5fSO')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO courses (course_code, title, description, image_url, credit_hours, capacity) VALUES
('CS101', 'Introduction to Programming', 'Basic programming concepts and problem solving.', '/assets/images/courses/cs101.svg', 3, 40),
('CS102', 'Object-Oriented Programming', 'Classes, objects, and software design basics.', '/assets/images/courses/cs102.svg', 3, 35),
('CS201', 'Data Structures', 'Lists, stacks, queues, trees, and complexity.', '/assets/images/courses/cs201.svg', 3, 30),
('CS301', 'Database Systems', 'Relational databases, SQL, and normalization.', '/assets/images/courses/cs301.svg', 3, 25),
('CS302', 'Web Development', 'Building dynamic web applications.', '/assets/images/courses/cs302.svg', 3, 30)
ON DUPLICATE KEY UPDATE
    title = VALUES(title),
    description = VALUES(description),
    image_url = VALUES(image_url),
    credit_hours = VALUES(credit_hours),
    capacity = VALUES(capacity);

INSERT IGNORE INTO course_prerequisites (course_id, prerequisite_course_id)
SELECT c2.id, c1.id
FROM courses c1
JOIN courses c2 ON c1.course_code = 'CS101' AND c2.course_code = 'CS102';

INSERT IGNORE INTO course_prerequisites (course_id, prerequisite_course_id)
SELECT c2.id, c1.id
FROM courses c1
JOIN courses c2 ON c1.course_code = 'CS102' AND c2.course_code = 'CS201';

INSERT IGNORE INTO course_prerequisites (course_id, prerequisite_course_id)
SELECT c2.id, c1.id
FROM courses c1
JOIN courses c2 ON c1.course_code = 'CS201' AND c2.course_code = 'CS301';

INSERT IGNORE INTO course_prerequisites (course_id, prerequisite_course_id)
SELECT c2.id, c1.id
FROM courses c1
JOIN courses c2 ON c1.course_code = 'CS102' AND c2.course_code = 'CS302';

INSERT IGNORE INTO completed_courses (student_id, course_id, completion_status)
SELECT s.id, c.id, 'passed'
FROM students s
JOIN courses c ON s.email = 'lina@student.local' AND c.course_code = 'CS101';
