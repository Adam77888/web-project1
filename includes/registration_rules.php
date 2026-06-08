<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function missingPrerequisites(DbConnection $db, int $studentId, int $courseId): array
{
    $stmt = $db->prepare(
        'SELECT prereq.id, prereq.course_code, prereq.title
         FROM course_prerequisites cp
         JOIN courses prereq ON prereq.id = cp.prerequisite_course_id
         LEFT JOIN completed_courses cc
            ON cc.course_id = cp.prerequisite_course_id
           AND cc.student_id = ?
           AND cc.completion_status = "passed"
         WHERE cp.course_id = ?
           AND cc.id IS NULL
         ORDER BY prereq.course_code'
    );

    $stmt->execute([$studentId, $courseId]);
    return $stmt->fetchAll();
}

function registrationCount(DbConnection $db, int $courseId): int
{
    $stmt = $db->prepare('SELECT COUNT(*) AS total FROM registrations WHERE course_id = ?');
    $stmt->execute([$courseId]);
    $row = $stmt->fetch();
    return (int)($row['total'] ?? 0);
}
