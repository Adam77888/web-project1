<?php 
require_once __DIR__ . '/includes/bootstrap.php';

// Check if already logged in
if (currentUser()) {
    $target = (currentUser()['role'] ?? '') === 'admin' ? '/admin/dashboard.php' : '/student/dashboard.php';
    header('Location: ' . $target);
    exit;
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $db = db();
        
        // Check student login
        $stmt = $db->prepare('SELECT id, name, email, password FROM students WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $student = $stmt->fetch();

        if ($student && password_verify($password, $student['password'])) {
            $_SESSION['user'] = [
                'id' => (int)$student['id'],
                'name' => $student['name'],
                'email' => $student['email'],
                'role' => 'student',
            ];
            
            header('Location: /student/dashboard.php');
            exit;
        }

        // Check admin login
        $stmt = $db->prepare('SELECT id, name, email, password FROM admins WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['user'] = [
                'id' => (int)$admin['id'],
                'name' => $admin['name'],
                'email' => $admin['email'],
                'role' => 'admin',
            ];
            
            header('Location: /admin/dashboard.php');
            exit;
        }
        
        $error_message = 'Invalid email or password. Please try again.';
    } else {
        $error_message = 'Email and password are required.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Student Registration Login</title>
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
  <div class="login-wrapper">
    <div class="card login-card">
      <h1>Student Course Registration</h1>
      <p>Use your assigned student or admin credentials.</p>
      
      <?php if ($error_message): ?>
      <div id="message" class="message error"><?php echo htmlspecialchars($error_message); ?></div>
      <?php endif; ?>
      
      <form method="POST" class="grid">
        <label>
          Email
          <input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required placeholder="email">
        </label>
        <label>
          Password
          <input type="password" name="password" required placeholder="password">
        </label>
        <button class="btn-primary" type="submit">Login</button>
      </form>
    </div>
  </div>
</body>
</html>