<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$user = requireAuth('admin');
$db = db();

$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'create_student') {
            $studentNumber = trim($_POST['student_number'] ?? '');
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            
            if ($studentNumber && $name && $email && strlen($password) >= 6) {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                try {
                    $stmt = $db->prepare(
                        'INSERT INTO students (student_number, name, email, password) 
                         VALUES (?, ?, ?, ?)'
                    );
                    $result = $stmt->execute([$studentNumber, $name, $email, $hashedPassword]);
                    
                    if ($result) {
                        $message = 'Student created successfully.';
                        $messageType = 'success';
                    } else {
                        $message = 'Error creating student.';
                        $messageType = 'error';
                    }
                } catch (Exception $e) {
                    $message = 'Error: Student number or email already exists.';
                    $messageType = 'error';
                }
            } else {
                $message = 'Please fill in all required fields with valid values.';
                $messageType = 'error';
            }
        }
        elseif ($_POST['action'] === 'enroll_student') {
            $studentId = (int)($_POST['student_id'] ?? 0);
            $courseId = (int)($_POST['course_id'] ?? 0);
            
            if ($studentId && $courseId) {
                // Check if already enrolled
                $checkStmt = $db->prepare(
                    'SELECT id FROM registrations 
                     WHERE student_id = ? AND course_id = ?'
                );
                $checkStmt->execute([$studentId, $courseId]);
                
                if ($checkStmt->fetch()) {
                    $message = 'Student is already enrolled in this course.';
                    $messageType = 'error';
                } else {
                    $stmt = $db->prepare(
                        'INSERT INTO registrations (student_id, course_id) 
                         VALUES (?, ?)'
                    );
                    $result = $stmt->execute([$studentId, $courseId]);
                    
                    if ($result) {
                        $message = 'Student enrolled successfully.';
                        $messageType = 'success';
                    } else {
                        $message = 'Error enrolling student.';
                        $messageType = 'error';
                    }
                }
            } else {
                $message = 'Please select both student and course.';
                $messageType = 'error';
            }
        }
        elseif ($_POST['action'] === 'set_completion') {
            $studentId = (int)($_POST['student_id'] ?? 0);
            $courseId = (int)($_POST['course_id'] ?? 0);
            $status = $_POST['status'] ?? '';
            
            if ($studentId && $courseId && in_array($status, ['passed', 'failed'])) {
                // Check if record already exists
                $checkStmt = $db->prepare(
                    'SELECT id FROM completed_courses 
                     WHERE student_id = ? AND course_id = ?'
                );
                $checkStmt->execute([$studentId, $courseId]);
                $existing = $checkStmt->fetch();
                
                if ($existing) {
                    $stmt = $db->prepare(
                        'UPDATE completed_courses 
                         SET completion_status = ? 
                         WHERE id = ?'
                    );
                    $result = $stmt->execute([$status, $existing['id']]);
                } else {
                    $stmt = $db->prepare(
                        'INSERT INTO completed_courses (student_id, course_id, completion_status) 
                         VALUES (?, ?, ?)'
                    );
                    $result = $stmt->execute([$studentId, $courseId, $status]);
                }
                
                if ($result) {
                    $message = 'Completion status updated successfully.';
                    $messageType = 'success';
                } else {
                    $message = 'Error updating completion status.';
                    $messageType = 'error';
                }
            } else {
                $message = 'Please select student, course and status.';
                $messageType = 'error';
            }
        }
    }
}

// Fetch students
$studentsStmt = $db->query(
    'SELECT s.*, 
            (SELECT COUNT(*) FROM registrations r WHERE r.student_id = s.id) AS registered_count
     FROM students s
     ORDER BY s.student_number'
);
$students = $studentsStmt->fetchAll();

// Fetch enrollments
$enrollmentsStmt = $db->query(
    'SELECT s.name AS student_name, s.email AS student_email,
            c.course_code, c.title AS course_title,
            r.registration_date
     FROM registrations r
     JOIN students s ON r.student_id = s.id
     JOIN courses c ON r.course_id = c.id
     ORDER BY r.registration_date DESC
     LIMIT 20'
);
$enrollments = $enrollmentsStmt->fetchAll();

// Fetch completions
$completionsStmt = $db->query(
    'SELECT s.name AS student_name, s.email AS student_email,
            c.course_code, c.title AS course_title,
            cc.completion_status
     FROM completed_courses cc
     JOIN students s ON cc.student_id = s.id
     JOIN courses c ON cc.course_id = c.id
     ORDER BY cc.id DESC
     LIMIT 20'
);
$completions = $completionsStmt->fetchAll();

// Fetch all courses for dropdowns
$coursesStmt = $db->query('SELECT id, course_code, title FROM courses ORDER BY course_code');
$courses = $coursesStmt->fetchAll();

// Fetch all students for dropdowns
$allStudentsStmt = $db->query('SELECT id, name, student_number FROM students ORDER BY name');
$allStudents = $allStudentsStmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Student Management</title>
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="admin-page">
  <main class="admin-shell">
    <header class="admin-header">
      <div class="admin-header-top">
        <div class="admin-brand">
          <h1 class="admin-title">Administration Panel</h1>
          <p class="admin-subtitle">Student Course Registration System</p>
        </div>
        <div class="actions">
          <button class="btn-muted" id="logoutBtn" type="button">Logout</button>
        </div>
      </div>
      <nav class="admin-nav" aria-label="Admin Navigation">
        <a class="admin-nav-link <?php echo $_SERVER['REQUEST_URI'] === '/admin/dashboard.php' ? 'active' : ''; ?>" href="/admin/dashboard.php">Dashboard</a>
        <a class="admin-nav-link <?php echo $_SERVER['REQUEST_URI'] === '/admin/courses.php' ? 'active' : ''; ?>" href="/admin/courses.php">Course Management</a>
        <a class="admin-nav-link <?php echo $_SERVER['REQUEST_URI'] === '/admin/prerequisites.php' ? 'active' : ''; ?>" href="/admin/prerequisites.php">Prerequisite Management</a>
        <a class="admin-nav-link <?php echo $_SERVER['REQUEST_URI'] === '/admin/students.php' ? 'active' : ''; ?>" href="/admin/students.php">Student Management</a>
      </nav>
    </header>

    <?php if ($message): ?>
    <div class="message <?php echo $messageType; ?>">
      <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>

    <div class="admin-content">
      <section class="card admin-section">
        <h2 class="section-title">Create New Student</h2>
        <form method="post" class="grid grid-2">
          <input type="hidden" name="action" value="create_student">
          <label>
            Student Number
            <input name="student_number" required>
          </label>
          <label>
            Full Name
            <input name="name" required>
          </label>
          <label>
            Email
            <input name="email" type="email" required>
          </label>
          <label>
            Password
            <input name="password" type="password" required>
          </label>
          <div class="actions" style="grid-column:1 / -1;">
            <button class="btn-primary" type="submit">Create Student</button>
          </div>
        </form>
      </section>

      <section class="card admin-section">
        <h2 class="section-title">Enroll Student In Course</h2>
        <form method="post" class="grid grid-2">
          <input type="hidden" name="action" value="enroll_student">
          <label>
            Student
            <select name="student_id" required>
              <option value="">Select a student</option>
              <?php foreach ($allStudents as $student): ?>
                <option value="<?php echo $student['id']; ?>">
                  <?php echo htmlspecialchars($student['student_number'] . ' - ' . $student['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>
            Course
            <select name="course_id" required>
              <option value="">Select a course</option>
              <?php foreach ($courses as $course): ?>
                <option value="<?php echo $course['id']; ?>">
                  <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['title']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <div class="actions" style="grid-column:1 / -1;">
            <button class="btn-primary" type="submit">Enroll Student</button>
          </div>
        </form>
      </section>

      <section class="card admin-section">
        <h2 class="section-title">Set Course Result (Pass/Fail)</h2>
        <p>When set to passed, prerequisites become satisfied for future registrations.</p>
        <form method="post" class="grid grid-2">
          <input type="hidden" name="action" value="set_completion">
          <label>
            Student
            <select name="student_id" required>
              <option value="">Select a student</option>
              <?php foreach ($allStudents as $student): ?>
                <option value="<?php echo $student['id']; ?>">
                  <?php echo htmlspecialchars($student['student_number'] . ' - ' . $student['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>
            Course
            <select name="course_id" required>
              <option value="">Select a course</option>
              <?php foreach ($courses as $course): ?>
                <option value="<?php echo $course['id']; ?>">
                  <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['title']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>
            Result
            <select name="status" required>
              <option value="passed">Passed</option>
              <option value="failed">Failed</option>
            </select>
          </label>
          <div class="actions" style="align-items:end;">
            <button class="btn-primary" type="submit">Save Result</button>
          </div>
        </form>
      </section>

      <section class="card admin-section">
        <h2 class="section-title">Students List</h2>
        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>#</th>
                <th>Name</th>
                <th>Email</th>
                <th>Registered Courses</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($students as $idx => $student): ?>
              <tr>
                <td><?php echo $idx + 1; ?></td>
                <td><?php echo htmlspecialchars($student['name']); ?></td>
                <td><?php echo htmlspecialchars($student['email']); ?></td>
                <td><?php echo (int)$student['registered_count']; ?></td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($students)): ?>
              <tr>
                <td colspan="4">No students found</td>
              </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <section class="card admin-section">
        <h2 class="section-title">Active Enrollments</h2>
        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>Student</th>
                <th>Course</th>
                <th>Date</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($enrollments as $enrollment): ?>
              <tr>
                <td>
                  <?php echo htmlspecialchars($enrollment['student_name']); ?><br>
                  <small><?php echo htmlspecialchars($enrollment['student_email']); ?></small>
                </td>
                <td>
                  <?php echo htmlspecialchars($enrollment['course_code']); ?><br>
                  <?php echo htmlspecialchars($enrollment['course_title']); ?>
                </td>
                <td><?php echo date('M j, Y', strtotime($enrollment['registration_date'])); ?></td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($enrollments)): ?>
              <tr>
                <td colspan="3">No enrollments found</td>
              </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <section class="card admin-section">
        <h2 class="section-title">Completed Courses</h2>
        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>Student</th>
                <th>Course</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($completions as $completion): ?>
              <tr>
                <td>
                  <?php echo htmlspecialchars($completion['student_name']); ?><br>
                  <small><?php echo htmlspecialchars($completion['student_email']); ?></small>
                </td>
                <td>
                  <?php echo htmlspecialchars($completion['course_code']); ?><br>
                  <?php echo htmlspecialchars($completion['course_title']); ?>
                </td>
                <td>
                  <span class="<?php echo $completion['completion_status'] === 'passed' ? 'text-success' : 'text-danger'; ?>">
                    <?php echo ucfirst($completion['completion_status']); ?>
                  </span>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($completions)): ?>
              <tr>
                <td colspan="3">No completions found</td>
              </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </main>
  
  <script src="/assets/js/logout.js"></script>
</body>
</html>