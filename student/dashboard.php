<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$user = requireAuth('student');
$db = db();

// Get student details
$studentStmt = $db->prepare('SELECT * FROM students WHERE id = ? LIMIT 1');
$studentStmt->execute([$user['id']]);
$student = $studentStmt->fetch();

// Get enrolled courses
$enrolledCoursesStmt = $db->prepare(
    'SELECT c.id, c.course_code, c.title, c.description, c.image_url, c.credit_hours,
            r.registration_date
     FROM registrations r
     JOIN courses c ON r.course_id = c.id
     WHERE r.student_id = ?'
);
$enrolledCoursesStmt->execute([$user['id']]);
$enrolledCourses = $enrolledCoursesStmt->fetchAll();

// Handle course registration
$message = '';
$messageType = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_course_id'])) {
    $courseId = (int)$_POST['register_course_id'];
    
    // Check if already registered
    $checkStmt = $db->prepare('SELECT id FROM registrations WHERE student_id = ? AND course_id = ?');
    $checkStmt->execute([$user['id'], $courseId]);
    if ($checkStmt->fetch()) {
        $message = 'You are already registered for this course.';
        $messageType = 'error';
    } else {
        // Check prerequisites
        $prereqStmt = $db->prepare(
            'SELECT cp.prerequisite_course_id 
             FROM course_prerequisites cp 
             WHERE cp.course_id = ? 
             AND cp.prerequisite_course_id NOT IN (
                 SELECT cc.course_id 
                 FROM completed_courses cc 
                 WHERE cc.student_id = ?
             )'
        );
        $prereqStmt->execute([$courseId, $user['id']]);
        $missingPrereqs = $prereqStmt->fetchAll();
        
        if ($missingPrereqs) {
            $message = 'You have not completed all required prerequisites for this course.';
            $messageType = 'error';
        } else {
            // Register for course
            $insertStmt = $db->prepare('INSERT INTO registrations (student_id, course_id) VALUES (?, ?)');
            $result = $insertStmt->execute([$user['id'], $courseId]);
            
            if ($result) {
                $message = 'Successfully registered for course.';
                $messageType = 'success';
            } else {
                $message = 'Error registering for course.';
                $messageType = 'error';
            }
        }
    }
}

// Handle course search or get all available courses
$searchQuery = '';
$availableCourses = [];

if (isset($_GET['search'])) {
    $searchQuery = trim($_GET['search']);
    
    // Search courses by code or title
    $searchStmt = $db->prepare(
        'SELECT c.id, c.course_code, c.title, c.description, c.image_url, c.credit_hours, 
               c.capacity, COUNT(r.id) AS enrolled_students,
               (c.capacity - COUNT(r.id)) AS remaining_seats
        FROM courses c
        LEFT JOIN registrations r ON r.course_id = c.id
        WHERE (c.course_code LIKE ? OR c.title LIKE ?)
        AND c.id NOT IN (
            SELECT course_id FROM registrations WHERE student_id = ?
        )
        GROUP BY c.id, c.course_code, c.title, c.description, c.image_url, c.credit_hours, c.capacity
        ORDER BY c.course_code'
    );
    $searchTerm = "%{$searchQuery}%";
    $searchStmt->execute([$searchTerm, $searchTerm, $user['id']]);
    $availableCourses = $searchStmt->fetchAll();
} else {
    // Get available courses excluding already registered ones
    $availableCoursesStmt = $db->prepare(
        'SELECT c.id, c.course_code, c.title, c.description, c.image_url, c.credit_hours, c.capacity,
               (c.capacity - COUNT(r.id)) AS remaining_seats,
               GROUP_CONCAT(DISTINCT prereq.course_code ORDER BY prereq.course_code SEPARATOR ", ") AS prerequisites
        FROM courses c
        LEFT JOIN registrations r ON r.course_id = c.id
        LEFT JOIN course_prerequisites cp ON cp.course_id = c.id
        LEFT JOIN courses prereq ON prereq.id = cp.prerequisite_course_id
        WHERE c.id NOT IN (
            SELECT course_id FROM registrations WHERE student_id = ?
        )
        GROUP BY c.id, c.course_code, c.title, c.description, c.image_url, c.credit_hours, c.capacity
        ORDER BY c.course_code'
    );
    $availableCoursesStmt->execute([$user['id']]);
    $availableCourses = $availableCoursesStmt->fetchAll();
}
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Student Dashboard</title>
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="student-page">
  <main class="student-shell">
    <header class="student-header">
      <div class="student-header-top">
        <div class="student-brand">
          <h1 class="student-title">Student Dashboard</h1>
          <p class="student-subtitle">Welcome, <?php echo htmlspecialchars($student['name']); ?>!</p>
        </div>
        <div class="actions">
          <a class="btn-muted" href="/student/profile.php">Profile</a>
          <button class="btn-muted" id="logoutBtn" type="button">Logout</button>
        </div>
      </div>
    </header>

    <?php if ($message): ?>
    <div class="message <?php echo $messageType; ?>">
      <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>

    <div class="student-content">
      <section class="card student-section">
        <h2 class="section-title">My Enrolled Courses</h2>
        <?php if (empty($enrolledCourses)): ?>
          <p>You are not enrolled in any courses yet.</p>
        <?php else: ?>
          <div class="courses-grid">
            <?php foreach ($enrolledCourses as $course): ?>
              <div class="course-card">
                <div class="course-image-container">
                  <img src="<?php echo htmlspecialchars($course['image_url']); ?>" alt="<?php echo htmlspecialchars($course['title']); ?>" width="100%" style="height: 180px; object-fit: cover;">
                </div>
                <div class="course-info">
                  <h3><?php echo htmlspecialchars($course['course_code']); ?>: <?php echo htmlspecialchars($course['title']); ?></h3>
                  <p><?php echo htmlspecialchars(substr($course['description'], 0, 100)); ?>...</p>
                  <div class="course-meta">
                    <span>Credit Hours: <?php echo (int)$course['credit_hours']; ?></span>
                    <span>Registered: <?php echo date('M j, Y', strtotime($course['registration_date'])); ?></span>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <section class="card student-section">
        <h2 class="section-title">Browse & Register for Courses</h2>
        <form method="get" class="grid grid-2">
          <label>
            Search by code or title
            <input type="text" name="search" value="<?php echo htmlspecialchars($searchQuery); ?>" placeholder="CS101 or Database">
          </label>
          <div class="actions" style="align-items: end;">
            <button class="btn-primary" type="submit">Search</button>
            <a class="btn-muted" href="/student/dashboard.php">Reset</a>
          </div>
        </form>

        <?php if ($searchQuery && empty($availableCourses)): ?>
          <p style="margin-top: 1rem;">No courses found matching your search.</p>
        <?php elseif (!empty($availableCourses)): ?>
          <div class="courses-grid" style="margin-top: 1rem;">
            <?php foreach ($availableCourses as $course): ?>
              <div class="course-card">
                <div class="course-image-container">
                  <img src="<?php echo htmlspecialchars($course['image_url']); ?>" 
                       alt="<?php echo htmlspecialchars($course['title']); ?>" 
                       width="100%" 
                       style="height: 180px; object-fit: cover;">
                </div>
                <div class="course-info">
                  <h3><?php echo htmlspecialchars($course['course_code']); ?>: <?php echo htmlspecialchars($course['title']); ?></h3>
                  <p><?php echo htmlspecialchars(substr($course['description'], 0, 100)); ?>...</p>
                  <div class="course-meta">
                    <span>Credit Hours: <?php echo (int)$course['credit_hours']; ?></span>
                    <span>Seats Left: <?php echo (int)$course['remaining_seats']; ?></span>
                    <?php if ($course['prerequisites']): ?>
                      <span>Prerequisites: <?php echo htmlspecialchars($course['prerequisites']); ?></span>
                    <?php endif; ?>
                  </div>
                  <form method="post" style="margin-top: 1rem;">
                    <input type="hidden" name="register_course_id" value="<?php echo $course['id']; ?>">
                    <button type="submit" class="btn-primary" <?php echo $course['remaining_seats'] <= 0 ? 'disabled' : ''; ?>>
                      <?php echo $course['remaining_seats'] <= 0 ? 'Course Full' : 'Register'; ?>
                    </button>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        
        <?php if (empty($searchQuery) && empty($availableCourses)): ?>
          <p style="margin-top: 1rem;">No available courses to register.</p>
        <?php endif; ?>
      </section>
    </div>
  </main>

  <script src="/assets/js/logout.js"></script>
</body>
</html>