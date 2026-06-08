<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$user = requireAuth('admin');
$db = db();

// Fetch dashboard statistics
$statsStmt = $db->query(
    'SELECT 
        (SELECT COUNT(*) FROM students) AS total_students,
        (SELECT COUNT(*) FROM courses) AS total_courses,
        (SELECT COUNT(*) FROM registrations) AS total_registrations,
        (SELECT COUNT(*) FROM registrations) AS pending_registrations'  // Removed status filter since column doesn't exist
);
$stats = $statsStmt->fetch();

// Fetch students overview
$studentsStmt = $db->query(
    'SELECT s.id, s.name, s.email, 
            (SELECT COUNT(*) FROM registrations r WHERE r.student_id = s.id) AS registered_courses
     FROM students s
     ORDER BY s.name
     LIMIT 5'
);
$students = $studentsStmt->fetchAll();

// Fetch recent registrations
$registrationsStmt = $db->query(
    'SELECT s.name AS student_name, s.email AS student_email, 
            c.title AS course_title, r.registration_date as created_at
     FROM registrations r
     JOIN students s ON r.student_id = s.id
     JOIN courses c ON r.course_id = c.id
     ORDER BY r.registration_date DESC
     LIMIT 5'
);
$registrations = $registrationsStmt->fetchAll();

// Fetch course report
$reportStmt = $db->query(
    'SELECT c.course_code, c.title, 
            COUNT(r.id) AS registrations_count, 
            c.capacity,
            (c.capacity - COUNT(r.id)) AS seats_left
     FROM courses c
     LEFT JOIN registrations r ON r.course_id = c.id
     GROUP BY c.id, c.course_code, c.title, c.capacity
     ORDER BY c.course_code
     LIMIT 5'
);
$reports = $reportStmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin Dashboard</title>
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

    <div id="message"></div>

    <div class="admin-content">
      <section class="grid grid-4" id="dashboardCards">
        <div class="card stat-card">
          <h3>Total Students</h3>
          <p class="stat-number"><?php echo (int)$stats['total_students']; ?></p>
        </div>
        <div class="card stat-card">
          <h3>Total Courses</h3>
          <p class="stat-number"><?php echo (int)$stats['total_courses']; ?></p>
        </div>
        <div class="card stat-card">
          <h3>Total Registrations</h3>
          <p class="stat-number"><?php echo (int)$stats['total_registrations']; ?></p>
        </div>
        <div class="card stat-card">
          <h3>Total Registrations</h3>  <!-- Changed since we removed the pending filter -->
          <p class="stat-number"><?php echo (int)$stats['pending_registrations']; ?></p>
        </div>
      </section>

      <section class="card admin-section">
        <h2 class="section-title">Students Overview</h2>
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
                <td><?php echo (int)$student['registered_courses']; ?></td>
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
        <h2 class="section-title">Recent Registrations</h2>
        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>Student</th>
                <th>Email</th>
                <th>Course</th>
                <th>Date</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($registrations as $reg): ?>
              <tr>
                <td><?php echo htmlspecialchars($reg['student_name']); ?></td>
                <td><?php echo htmlspecialchars($reg['student_email']); ?></td>
                <td><?php echo htmlspecialchars($reg['course_title']); ?></td>
                <td><?php echo date('M j, Y', strtotime($reg['created_at'])); ?></td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($registrations)): ?>
              <tr>
                <td colspan="4">No registrations found</td>
              </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <section class="card admin-section">
        <h2 class="section-title">Course Registration Report</h2>
        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>Course</th>
                <th>Registrations</th>
                <th>Capacity</th>
                <th>Seats Left</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($reports as $report): ?>
              <tr>
                <td>
                  <strong><?php echo htmlspecialchars($report['course_code']); ?></strong>
                  <?php echo htmlspecialchars($report['title']); ?>
                </td>
                <td><?php echo (int)$report['registrations_count']; ?></td>
                <td><?php echo (int)$report['capacity']; ?></td>
                <td class="<?php echo $report['seats_left'] <= 5 ? 'text-danger' : ''; ?>">
                  <?php echo (int)$report['seats_left']; ?>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($reports)): ?>
              <tr>
                <td colspan="4">No reports found</td>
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