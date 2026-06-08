<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$user = requireAuth('student');
$db = db();

// Get student details
$stmt = $db->prepare('SELECT * FROM students WHERE id = ? LIMIT 1');
$stmt->execute([$user['id']]);
$student = $stmt->fetch();

$message = '';
$messageType = '';

// Handle profile updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_new_password'] ?? '';
    
    // Verify current password if a new password is provided
    if ($newPassword) {
        if (!password_verify($currentPassword, $student['password'])) {
            $message = 'Current password is incorrect.';
            $messageType = 'error';
        } elseif ($newPassword !== $confirmPassword) {
            $message = 'New passwords do not match.';
            $messageType = 'error';
        } elseif (strlen($newPassword) < 8) {
            $message = 'New password must be at least 8 characters.';
            $messageType = 'error';
        } else {
            // Update with new password
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $updateStmt = $db->prepare('UPDATE students SET name = ?, email = ?, password = ? WHERE id = ?');
            $result = $updateStmt->execute([$name, $email, $hashedPassword, $user['id']]);
            
            if ($result) {
                $message = 'Profile updated successfully.';
                $messageType = 'success';
                
                // Update session data
                $_SESSION['user']['name'] = $name;
                $_SESSION['user']['email'] = $email;
            } else {
                $message = 'Error updating profile.';
                $messageType = 'error';
            }
        }
    } else {
        // Update without changing password
        $updateStmt = $db->prepare('UPDATE students SET name = ?, email = ? WHERE id = ?');
        $result = $updateStmt->execute([$name, $email, $user['id']]);
        
        if ($result) {
            $message = 'Profile updated successfully.';
            $messageType = 'success';
            
            // Update session data
            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['email'] = $email;
        } else {
            $message = 'Error updating profile.';
            $messageType = 'error';
        }
    }
}

// Get registered courses
$regCoursesStmt = $db->prepare(
    'SELECT c.image_url, c.course_code, c.title, r.registration_date
     FROM registrations r
     JOIN courses c ON r.course_id = c.id
     WHERE r.student_id = ?
     ORDER BY r.registration_date DESC'
);
$regCoursesStmt->execute([$user['id']]);
$registeredCourses = $regCoursesStmt->fetchAll();

// Get completed courses
$compCoursesStmt = $db->prepare(
    'SELECT c.image_url, c.course_code, c.title, c.credit_hours, cc.completion_status
     FROM completed_courses cc
     JOIN courses c ON cc.course_id = c.id
     WHERE cc.student_id = ?
     ORDER BY cc.id DESC'
);
$compCoursesStmt->execute([$user['id']]);
$completedCourses = $compCoursesStmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>My Profile</title>
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="student-page">
  <main class="student-shell">
    <header class="student-header">
      <div class="student-header-top">
        <div class="student-brand">
          <h1 class="student-title">Student Portal</h1>
          <p class="student-subtitle">Student Course Registration System</p>
        </div>
        <div class="actions">
          <button class="btn-muted" id="logoutBtn" type="button">Logout</button>
        </div>
      </div>
      <nav class="student-nav" aria-label="Student Navigation">
        <a class="student-nav-link <?php echo $_SERVER['REQUEST_URI'] === '/student/dashboard.php' ? 'active' : ''; ?>" href="/student/dashboard.php">Dashboard</a>
        <a class="student-nav-link <?php echo $_SERVER['REQUEST_URI'] === '/student/profile.php' ? 'active' : ''; ?>" href="/student/profile.php">My Profile</a>
      </nav>
    </header>

    <?php if ($message): ?>
    <div class="message <?php echo $messageType; ?>">
      <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>

    <section class="card">
      <h2>Profile Information</h2>
      <form method="post" class="grid grid-2">
        <label>
          Student Number
          <input value="<?php echo htmlspecialchars($student['student_number']); ?>" readonly>
        </label>
        <div></div>
        <label>
          Full Name
          <input name="name" value="<?php echo htmlspecialchars($student['name']); ?>" required>
        </label>
        <label>
          Email
          <input name="email" type="email" value="<?php echo htmlspecialchars($student['email']); ?>" required>
        </label>
        <label>
          Current Password
          <input name="current_password" type="password" placeholder="Required only to change password">
        </label>
        <label>
          New Password
          <input name="new_password" type="password" placeholder="At least 8 characters">
        </label>
        <label>
          Confirm New Password
          <input name="confirm_new_password" type="password">
        </label>
        <div class="actions" style="align-items:end;">
          <button class="btn-primary" type="submit">Save Profile</button>
        </div>
      </form>
    </section>

    <section class="card" style="margin-top: 16px;">
      <h2>My Registered Courses</h2>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>Image</th>
              <th>Code</th>
              <th>Title</th>
              <th>Registered At</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($registeredCourses as $course): ?>
            <tr>
              <td><img src="<?php echo htmlspecialchars($course['image_url']); ?>" alt="" width="40" height="40"></td>
              <td><?php echo htmlspecialchars($course['course_code']); ?></td>
              <td><?php echo htmlspecialchars($course['title']); ?></td>
              <td><?php echo date('M j, Y', strtotime($course['registration_date'])); ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($registeredCourses)): ?>
            <tr>
              <td colspan="4">No registered courses found</td>
            </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="card" style="margin-top: 16px;">
      <h2>My Completed Courses</h2>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>Image</th>
              <th>Code</th>
              <th>Title</th>
              <th>Credit Hours</th>
              <th>Result</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($completedCourses as $course): ?>
            <tr>
              <td><img src="<?php echo htmlspecialchars($course['image_url']); ?>" alt="" width="40" height="40"></td>
              <td><?php echo htmlspecialchars($course['course_code']); ?></td>
              <td><?php echo htmlspecialchars($course['title']); ?></td>
              <td><?php echo (int)$course['credit_hours']; ?></td>
              <td>
                <span class="<?php echo $course['completion_status'] === 'passed' ? 'text-success' : 'text-danger'; ?>">
                  <?php echo ucfirst($course['completion_status']); ?>
                </span>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($completedCourses)): ?>
            <tr>
              <td colspan="5">No completed courses found</td>
            </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
  
  <script src="/assets/js/logout.js"></script>
</body>
</html>