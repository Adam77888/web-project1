<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$user = requireAuth('admin');
$db = db();

$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $courseId = (int)($_POST['course_id'] ?? 0);
        $prerequisiteId = (int)($_POST['prerequisite_course_id'] ?? 0);
        
        if ($courseId && $prerequisiteId) {
            // Prevent circular prerequisites
            $checkStmt = $db->prepare(
                'SELECT COUNT(*) FROM course_prerequisites 
                 WHERE course_id = ? AND prerequisite_course_id = ?'
            );
            $checkStmt->execute([$courseId, $prerequisiteId]);
            if ($checkStmt->fetchColumn() > 0) {
                $message = 'This prerequisite relationship already exists.';
                $messageType = 'error';
            } else {
                $insertStmt = $db->prepare(
                    'INSERT INTO course_prerequisites (course_id, prerequisite_course_id) 
                     VALUES (?, ?)'
                );
                $result = $insertStmt->execute([$courseId, $prerequisiteId]);
                
                if ($result) {
                    $message = 'Prerequisite added successfully.';
                    $messageType = 'success';
                } else {
                    $message = 'Error adding prerequisite.';
                    $messageType = 'error';
                }
            }
        } else {
            $message = 'Please select both course and prerequisite.';
            $messageType = 'error';
        }
    } 
    elseif (isset($_POST['action']) && $_POST['action'] === 'remove') {
        $courseId = (int)($_POST['course_id'] ?? 0);
        $prerequisiteId = (int)($_POST['prerequisite_course_id'] ?? 0);
        
        if ($courseId && $prerequisiteId) {
            $deleteStmt = $db->prepare(
                'DELETE FROM course_prerequisites 
                 WHERE course_id = ? AND prerequisite_course_id = ?'
            );
            $result = $deleteStmt->execute([$courseId, $prerequisiteId]);
            
            if ($result) {
                $message = 'Prerequisite removed successfully.';
                $messageType = 'success';
            } else {
                $message = 'Error removing prerequisite.';
                $messageType = 'error';
            }
        }
    }
}

// Fetch all courses for the dropdown
$coursesStmt = $db->query('SELECT id, course_code, title FROM courses ORDER BY course_code');
$courses = $coursesStmt->fetchAll();

// Fetch all existing prerequisites
$prereqsStmt = $db->query(
    'SELECT cp.course_id, c.course_code, c.title,
            cp.prerequisite_course_id, p.course_code AS prerequisite_code, p.title AS prerequisite_title
     FROM course_prerequisites cp
     JOIN courses c ON cp.course_id = c.id
     JOIN courses p ON cp.prerequisite_course_id = p.id
     ORDER BY c.course_code, p.course_code'
);
$prerequisites = $prereqsStmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Prerequisite Management</title>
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
        <h2 class="section-title">Add Prerequisite</h2>
        <p>Select course and its prerequisite.</p>
        <form method="post" class="grid grid-2">
          <input type="hidden" name="action" value="add">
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
            Prerequisite Course
            <select name="prerequisite_course_id" required>
              <option value="">Select a prerequisite</option>
              <?php foreach ($courses as $course): ?>
                <option value="<?php echo $course['id']; ?>">
                  <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['title']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <div class="actions" style="grid-column:1 / -1;">
            <button class="btn-primary" type="submit">Add Prerequisite</button>
          </div>
        </form>
      </section>

      <section class="card admin-section">
        <h2 class="section-title">Current Prerequisites</h2>
        <div class="table-wrap" style="margin-top:12px;">
          <table class="table">
            <thead>
              <tr>
                <th>Course</th>
                <th>Requires</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($prerequisites as $prereq): ?>
              <tr>
                <td><?php echo htmlspecialchars($prereq['course_code'] . ' - ' . $prereq['title']); ?></td>
                <td><?php echo htmlspecialchars($prereq['prerequisite_code'] . ' - ' . $prereq['prerequisite_title']); ?></td>
                <td>
                  <form method="post" style="display:inline;" onsubmit="return confirm('Are you sure you want to remove this prerequisite?');">
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="course_id" value="<?php echo $prereq['course_id']; ?>">
                    <input type="hidden" name="prerequisite_course_id" value="<?php echo $prereq['prerequisite_course_id']; ?>">
                    <button class="btn-danger" type="submit">Remove</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
              
              <?php if (empty($prerequisites)): ?>
              <tr>
                <td colspan="3">No prerequisites defined</td>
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
