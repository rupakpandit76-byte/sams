<?php
/**
 * Login Page — Authentication form and processing
 */
require_once 'config.php';

// Already logged in? Redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit();
}

$error = '';

// Process login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    // Validate input
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT id, username, password, full_name, role, profile_image FROM admins WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Login successful — set session variables
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role']      = $user['role'];
                $_SESSION['profile_image'] = $user['profile_image'] ?? '';
                
                header('Location: ' . BASE_URL . '/dashboard.php');
                exit();
            } else {
                $error = 'Invalid username or password.';
            }
        } catch (PDOException $e) {
            $error = 'Database error. Please ensure MySQL is running.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script>
    // Set this tab as the active session tab
    sessionStorage.setItem("sams_tab_session", "active");
  </script>
  <meta name="description" content="Login to <?php echo e(APP_NAME); ?> — Student Attendance Management System">
  <title>Login — <?php echo e(APP_NAME); ?></title>
  <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/style.css">
</head>
<body>
  <div class="login-wrapper">
    <div class="login-card">
      <div class="login-logo">
        <div class="logo-icon">📋</div>
        <h1><?php echo e(APP_NAME); ?></h1>
        <p>Student Attendance Management System</p>
      </div>

      <?php if ($error): ?>
      <div class="alert alert-error">
        <span>❌</span>
        <span><?php echo e($error); ?></span>
      </div>
      <?php endif; ?>

      <form method="POST" action="" id="loginForm">
        <div class="form-group">
          <label class="form-label" for="username">Username</label>
          <input 
            type="text" 
            class="form-control" 
            id="username" 
            name="username" 
            placeholder="Enter your username"
            value="<?php echo e($_POST['username'] ?? ''); ?>"
            required
            autofocus
          >
        </div>

        <div class="form-group">
          <label class="form-label" for="password">Password</label>
          <input 
            type="password" 
            class="form-control" 
            id="password" 
            name="password" 
            placeholder="Enter your password"
            required
          >
        </div>

        <button type="submit" class="btn btn-primary" id="loginBtn">
          🔐 Sign In
        </button>
      </form>

      <div class="login-footer">
        <p>Don't have an account? <a href="signup.php" style="color: var(--primary); font-weight: 600; text-decoration: underline;">Sign up</a></p>
        <p style="margin-top: 10px;">Demo Credentials: <strong>admin</strong> / <strong>admin123</strong></p>
        <p style="margin-top: 4px;">or <strong>teacher</strong> / <strong>teacher123</strong></p>
      </div>
    </div>
  </div>
</body>
</html>
