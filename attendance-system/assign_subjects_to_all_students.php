<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';

$pdo = get_db();

$createSql = "
    CREATE TABLE IF NOT EXISTS student_subjects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id VARCHAR(10) NOT NULL,
        subject_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_student_subject (student_id, subject_id),
        CONSTRAINT fk_student_subject_student FOREIGN KEY (student_id)
            REFERENCES students(student_id)
            ON UPDATE CASCADE
            ON DELETE CASCADE,
        CONSTRAINT fk_student_subject_subject FOREIGN KEY (subject_id)
            REFERENCES subjects(id)
            ON UPDATE CASCADE
            ON DELETE CASCADE,
        INDEX idx_student_subject_student (student_id),
        INDEX idx_student_subject_subject (subject_id)
    )
";
$pdo->exec($createSql);

$insertSql = "
    INSERT IGNORE INTO student_subjects (student_id, subject_id)
    SELECT s.student_id, sub.id
    FROM students s
    JOIN subjects sub ON 1 = 1
    WHERE s.status = 'Active'
";
$inserted = $pdo->exec($insertSql);

echo 'Inserted subject assignments: ' . (int) $inserted . PHP_EOL;
