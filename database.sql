-- ฐานข้อมูลสำหรับระบบจัดการคลังข้อสอบ
-- สร้างฐานข้อมูล
CREATE DATABASE IF NOT EXISTS exam_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE exam_system;

-- ตาราง users สำหรับ admin
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin') DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ตาราง subjects สำหรับรายวิชา
CREATE TABLE subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_code VARCHAR(20) NOT NULL UNIQUE,
    subject_name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ตาราง topics สำหรับหัวข้อย่อยในแต่ละรายวิชา
CREATE TABLE topics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_id INT NOT NULL,
    topic_name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
);

-- ตาราง questions สำหรับข้อสอบ
CREATE TABLE questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    topic_id INT NOT NULL,
    question_text TEXT NOT NULL,
    option_a VARCHAR(255) NOT NULL,
    option_b VARCHAR(255) NOT NULL,
    option_c VARCHAR(255) NOT NULL,
    option_d VARCHAR(255) NOT NULL,
    correct_answer ENUM('A', 'B', 'C', 'D') NOT NULL,
    difficulty_level ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (topic_id) REFERENCES topics(id) ON DELETE CASCADE
);

-- ตาราง exam_sets สำหรับชุดข้อสอบที่สร้างขึ้น
CREATE TABLE exam_sets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    set_name VARCHAR(100) NOT NULL,
    subject_id INT NOT NULL,
    topic_id INT,
    question_count INT NOT NULL CHECK (question_count BETWEEN 1 AND 10),
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (topic_id) REFERENCES topics(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- ตาราง exam_questions สำหรับเก็บข้อสอบในแต่ละชุด
CREATE TABLE exam_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_set_id INT NOT NULL,
    question_id INT NOT NULL,
    question_order INT NOT NULL,
    FOREIGN KEY (exam_set_id) REFERENCES exam_sets(id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE,
    UNIQUE KEY unique_exam_question (exam_set_id, question_id)
);

-- เพิ่มข้อมูลเริ่มต้น
-- สร้าง admin user (password: admin123)
INSERT INTO users (username, password, full_name, role) VALUES 
('admin', '$2y$10$oee1OpOjhA0gdiMkb/sdZuDEY7K9C9fLsisOerPz8PQ5ktWl88kIK', 'ผู้ดูแลระบบ', 'admin');

-- หรือใช้คำสั่งนี้เพื่ออัปเดตรหัสผ่าน (หากมีข้อมูลอยู่แล้ว):
-- UPDATE users SET password = '$2y$10$7O.ztMZQtJ5YlBcxqp8hO.L5LE/Ej9S8W8jNVU5QGOxUOqLz6' WHERE username = 'admin';

-- เพิ่มรายวิชาตัวอย่าง
INSERT INTO subjects (subject_code, subject_name, description) VALUES 
('MATH101', 'คณิตศาสตร์พื้นฐาน', 'วิชาคณิตศาสตร์พื้นฐานสำหรับนักเรียนระดับมัธยมศึกษา'),
('ENG101', 'ภาษาอังกฤษพื้นฐาน', 'วิชาภาษาอังกฤษพื้นฐานสำหรับนักเรียนระดับมัธยมศึกษา'),
('SCI101', 'วิทยาศาสตร์ทั่วไป', 'วิชาวิทยาศาสตร์ทั่วไปสำหรับนักเรียนระดับมัธยมศึกษา');

-- เพิ่มหัวข้อย่อยตัวอย่าง
INSERT INTO topics (subject_id, topic_name, description) VALUES 
(1, 'พีชคณิต', 'การคำนวณทางพีชคณิตพื้นฐาน'),
(1, 'เรขาคณิต', 'การคำนวณพื้นที่และปริมาตร'),
(2, 'Grammar', 'ไวยากรณ์ภาษาอังกฤษพื้นฐาน'),
(2, 'Vocabulary', 'คำศัพท์ภาษาอังกฤษ'),
(3, 'ฟิสิกส์', 'หลักการฟิสิกส์พื้นฐาน'),
(3, 'เคมี', 'หลักการเคมีพื้นฐาน');

-- เพิ่มข้อสอบตัวอย่าง
INSERT INTO questions (topic_id, question_text, option_a, option_b, option_c, option_d, correct_answer, difficulty_level) VALUES 
(1, '2 + 3 = ?', '4', '5', '6', '7', 'B', 'easy'),
(1, '5 × 6 = ?', '25', '30', '35', '40', 'B', 'easy'),
(3, 'What is the past tense of "go"?', 'goed', 'went', 'gone', 'going', 'B', 'medium'),
(4, 'What does "beautiful" mean?', 'สวย', 'เก่า', 'ใหม่', 'เล็ก', 'A', 'easy');