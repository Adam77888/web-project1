<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$user = requireAuth('admin');
$db = db();

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'create') {
            // Create new course
            $code = strtoupper(trim($_POST['course_code'] ?? ''));
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $creditHours = (int)($_POST['credit_hours'] ?? 3);
            $capacity = (int)($_POST['capacity'] ?? 0);

            if ($code && $title && $capacity > 0 && $creditHours > 0) {
                // Handle image upload
                $imageUrl = '/assets/images/courses/default.svg';
                if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
                    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
                    $mimeType = mime_content_type($_FILES['image_file']['tmp_name']);
                    
                    if (in_array($mimeType, $allowedTypes)) {
                        $extension = str_replace('image/', '', $mimeType);
                        if ($extension === 'jpeg') $extension = 'jpg';
                        
                        $uploadDir = __DIR__ . '/../assets/uploads/courses';
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0775, true);
                        }
                        
                        $filename = 'course_' . bin2hex(random_bytes(10)) . '.' . $extension;
                        $destination = $uploadDir . '/' . $filename;
                        
                        if (move_uploaded_file($_FILES['image_file']['tmp_name'], $destination)) {
                            $imageUrl = '/assets/uploads/courses/' . $filename;
                        }
                    }
                }

                $stmt = $db->prepare('INSERT INTO courses (course_code, title, description, image_url, credit_hours, capacity) VALUES (?, ?, ?, ?, ?, ?)');
                $result = $stmt->execute([$code, $title, $description, $imageUrl, $creditHours, $capacity]);
                
                if ($result) {
                    $message = 'Course created successfully.';
                    $messageType = 'success';
                } else {
                    $message = 'Error creating course.';
                    $messageType = 'error';
                }
            } else {
                $message = 'Please fill in all required fields with valid values.';
                $messageType = 'error';
            }
        } 
        elseif ($_POST['action'] === 'update') {
            // Update existing course
            $id = (int)($_POST['id'] ?? 0);
            $code = strtoupper(trim($_POST['course_code'] ?? ''));
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $creditHours = (int)($_POST['credit_hours'] ?? 3);
            $capacity = (int)($_POST['capacity'] ?? 0);

            if ($id && $code && $title && $capacity > 0 && $creditHours > 0) {
                // Get current image to handle updates
                $currentStmt = $db->prepare('SELECT image_url FROM courses WHERE id = ? LIMIT 1');
                $currentStmt->execute([$id]);
                $current = $currentStmt->fetch();

                $imageUrl = $current['image_url'] ?? '/assets/images/courses/default.svg';
                
                // Handle image upload if provided
                if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
                    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
                    $mimeType = mime_content_type($_FILES['image_file']['tmp_name']);
                    
                    if (in_array($mimeType, $allowedTypes)) {
                        $extension = str_replace('image/', '', $mimeType);
                        if ($extension === 'jpeg') $extension = 'jpg';
                        
                        $uploadDir = __DIR__ . '/../assets/uploads/courses';
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0775, true);
                        }
                        
                        $filename = 'course_' . bin2hex(random_bytes(10)) . '.' . $extension;
                        $destination = $uploadDir . '/' . $filename;
                        
                        if (move_uploaded_file($_FILES['image_file']['tmp_name'], $destination)) {
                            // Delete old image if it's not the default
                            if ($current['image_url'] && strpos($current['image_url'], '/assets/uploads/courses/') === 0) {
                                $oldPath = __DIR__ . '/../..' . $current['image_url'];
                                if (file_exists($oldPath)) {
                                    unlink($oldPath);
                                }
                            }
                            
                            $imageUrl = '/assets/uploads/courses/' . $filename;
                        }
                    }
                }

                $stmt = $db->prepare('UPDATE courses SET course_code = ?, title = ?, description = ?, image_url = ?, credit_hours = ?, capacity = ? WHERE id = ?');
                $result = $stmt->execute([$code, $title, $description, $imageUrl, $creditHours, $capacity, $id]);
                
                if ($result) {
                    $message = 'Course updated successfully.';
                    $messageType = 'success';
                } else {
                    $message = 'Error updating course.';
                    $messageType = 'error';
                }
            } else {
                $message = 'Please fill in all required fields with valid values.';
                $messageType = 'error';
            }
        }
        elseif ($_POST['action'] === 'delete') {
            // Delete course
            $id = (int)($_POST['id'] ?? 0);
            
            if ($id) {
                // Get image to delete
                $stmt = $db->prepare('SELECT image_url FROM courses WHERE id = ? LIMIT 1');
                $stmt->execute([$id]);
                $course = $stmt->fetch();
                
                $stmt = $db->prepare('DELETE FROM courses WHERE id = ?');
                $result = $stmt->execute([$id]);
                
                if ($result) {
                    // Delete image file if it's not the default
                    if ($course && $course['image_url'] && strpos($course['image_url'], '/assets/uploads/courses/') === 0) {
                        $imagePath = __DIR__ . '/../..' . $course['image_url'];
                        if (file_exists($imagePath)) {
                            unlink($imagePath);
                        }
                    }
                    
                    $message = 'Course deleted successfully.';
                    $messageType = 'success';
                } else {
                    $message = 'Error deleting course.';
                    $messageType = 'error';
                }
            } else {
                $message = 'Course ID is required.';
                $messageType = 'error';
            }
        }
    }
}

// Fetch all courses
$stmt = $db->query(
    'SELECT c.id, c.course_code, c.title, c.description, c.image_url, c.credit_hours, c.capacity,
            COUNT(r.id) AS enrolled_count,
            (c.capacity - COUNT(r.id)) AS remaining_seats
     FROM courses c
     LEFT JOIN registrations r ON r.course_id = c.id
     GROUP BY c.id, c.course_code, c.title, c.description, c.image_url, c.credit_hours, c.capacity
     ORDER BY c.course_code'
);
$courses = $stmt->fetchAll();
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Course Management</title>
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
        <div class="flex-between">
          <h2 class="section-title">Manage Courses</h2>
          <button id="showAddFormBtn" class="btn-primary" type="button">+ Add New Course</button>
        </div>

        <!-- Add Course Form -->
        <form id="addCourseForm" class="grid gap" style="display:none;">
          <input type="hidden" name="action" value="create">
          
          <div class="grid grid-2">
            <label>
              Course Code *
              <input type="text" name="course_code" required placeholder="CS101">
            </label>
            <label>
              Credit Hours *
              <input type="number" name="credit_hours" min="1" max="10" value="3" required>
            </label>
          </div>
          
          <label>
            Title *
            <input type="text" name="title" required placeholder="Introduction to Computer Science">
          </label>
          
          <label>
            Capacity *
            <input type="number" name="capacity" min="1" max="1000" required placeholder="50">
          </label>
          
          <label>
            Description
            <textarea name="description" rows="3" placeholder="Course description"></textarea>
          </label>
          
          <label>
            Image
            <input type="file" name="image_file" accept="image/*">
          </label>
          
          <div class="actions">
            <button type="submit" class="btn-primary">Create Course</button>
            <button type="button" id="cancelAddBtn" class="btn-muted">Cancel</button>
          </div>
        </form>

        <!-- Edit Course Form -->
        <form id="editCourseForm" class="grid gap" style="display:none;">
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="id" id="edit_course_id" value="">
          
          <div class="grid grid-2">
            <label>
              Course Code *
              <input type="text" name="course_code" id="edit_course_code" required>
            </label>
            <label>
              Credit Hours *
              <input type="number" name="credit_hours" id="edit_credit_hours" min="1" max="10" required>
            </label>
          </div>
          
          <label>
            Title *
            <input type="text" name="title" id="edit_title" required>
          </label>
          
          <label>
            Capacity *
            <input type="number" name="capacity" id="edit_capacity" min="1" max="1000" required>
          </label>
          
          <label>
            Description
            <textarea name="description" id="edit_description" rows="3"></textarea>
          </label>
          
          <label>
            Current Image
            <div id="current_image_container"></div>
          </label>
          
          <label>
            New Image
            <input type="file" name="image_file" accept="image/*">
          </label>
          
          <div class="actions">
            <button type="submit" class="btn-primary">Update Course</button>
            <button type="button" id="cancelEditBtn" class="btn-muted">Cancel</button>
          </div>
        </form>

        <!-- Courses Table -->
        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>Code</th>
                <th>Title</th>
                <th>Hours</th>
                <th>Capacity</th>
                <th>Enrolled</th>
                <th>Remaining</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($courses as $course): ?>
              <tr>
                <td><?php echo htmlspecialchars($course['course_code']); ?></td>
                <td>
                  <div style="display:flex;align-items:center;gap:1rem;">
                    <img src="<?php echo htmlspecialchars($course['image_url']); ?>" alt="" width="40" height="40" style="border-radius:4px;">
                    <?php echo htmlspecialchars($course['title']); ?>
                  </div>
                </td>
                <td><?php echo (int)$course['credit_hours']; ?></td>
                <td><?php echo (int)$course['capacity']; ?></td>
                <td><?php echo (int)$course['enrolled_count']; ?></td>
                <td class="<?php echo $course['remaining_seats'] <= 5 ? 'text-danger' : ''; ?>">
                  <?php echo (int)$course['remaining_seats']; ?>
                </td>
                <td>
                  <button type="button" class="btn-icon edit-btn" data-id="<?php echo $course['id']; ?>" title="Edit">
                    <svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"></path>
                    </svg>
                  </button>
                  <form method="post" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this course?');">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?php echo $course['id']; ?>">
                    <button type="submit" class="btn-icon text-danger" title="Delete">
                      <svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 6h18"></path>
                        <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
                        <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
                      </svg>
                    </button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($courses)): ?>
              <tr>
                <td colspan="7">No courses found</td>
              </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </main>

  <script>
    // Show/hide forms
    document.getElementById('showAddFormBtn').addEventListener('click', function() {
      document.getElementById('addCourseForm').style.display = 'grid';
      document.getElementById('editCourseForm').style.display = 'none';
    });
    
    document.getElementById('cancelAddBtn').addEventListener('click', function() {
      document.getElementById('addCourseForm').style.display = 'none';
    });
    
    document.getElementById('cancelEditBtn').addEventListener('click', function() {
      document.getElementById('editCourseForm').style.display = 'none';
    });

    // Edit button functionality
    document.querySelectorAll('.edit-btn').forEach(button => {
      button.addEventListener('click', function() {
        const courseId = this.getAttribute('data-id');
        
        // Find the course data (in a real app, you'd fetch this from the server)
        const row = this.closest('tr');
        const code = row.cells[0].textContent.trim();
        const titleText = row.querySelector('td:nth-child(2) div').textContent.trim();
        const title = titleText.substring(titleText.indexOf('\n')+1); // Extract title after image
        const hours = row.cells[2].textContent.trim();
        const capacity = row.cells[3].textContent.trim();
        
        document.getElementById('edit_course_id').value = courseId;
        document.getElementById('edit_course_code').value = code;
        document.getElementById('edit_title').value = title;
        document.getElementById('edit_credit_hours').value = hours;
        document.getElementById('edit_capacity').value = capacity;
        
        // Set current image
        const imgSrc = row.querySelector('img').src;
        document.getElementById('current_image_container').innerHTML = 
          '<img src="' + imgSrc + '" alt="Current Image" width="100" style="margin-bottom: 10px;">';
        
        document.getElementById('addCourseForm').style.display = 'none';
        document.getElementById('editCourseForm').style.display = 'grid';
      });
    });
  </script>
  <script src="/assets/js/logout.js"></script>
</body>
</html>