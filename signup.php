<?php
/**
 * Sign Up Page — Registration form and processing
 */
require_once 'config.php';

// Already logged in? Redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit();
}

$error = '';
$success = '';

// Process signup form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'teacher'; // Default to teacher
    
    // Validate input
    if (empty($fullName) || empty($username) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        try {
            $db = getDB();
            
            // Check if username already exists
            $checkStmt = $db->prepare("SELECT COUNT(*) FROM admins WHERE username = ?");
            $checkStmt->execute([$username]);
            
            if ($checkStmt->fetchColumn() > 0) {
                $error = 'Username already taken. Please choose another.';
            } else {
                // Hash the password
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                
                // Insert new user
                $stmt = $db->prepare("INSERT INTO admins (username, password, full_name, role) VALUES (?, ?, ?, ?)");
                $stmt->execute([$username, $hashedPassword, $fullName, $role]);
                
                $success = 'Account created successfully! You can now sign in.';
            }
        } catch (PDOException $e) {
            $error = 'Database error. Please try again.';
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
  <meta name="description" content="Sign Up to <?php echo e(APP_NAME); ?> — Student Attendance Management System">
  <title>Sign Up — <?php echo e(APP_NAME); ?></title>
  <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/style.css">
</head>
<body>
  <div class="login-wrapper">
    <div class="login-card" style="max-width: 480px;">
      <div class="login-logo" style="margin-bottom: 24px;">
        <div class="logo-icon" style="width: 54px; height: 54px; font-size: 1.5rem; margin-bottom: 10px;">📋</div>
        <h1>Create Account</h1>
        <p>Join <?php echo e(APP_NAME); ?> to manage attendance</p>
      </div>

      <?php if ($error): ?>
      <div class="alert alert-error">
        <span>❌</span>
        <span><?php echo e($error); ?></span>
      </div>
      <?php endif; ?>
      
      <?php if ($success): ?>
      <div class="alert alert-success">
        <span>✅</span>
        <span><?php echo e($success); ?></span>
      </div>
      <?php endif; ?>

      <form method="POST" action="" id="signupForm">
        <div class="form-group">
          <label class="form-label" for="full_name">Full Name</label>
          <input 
            type="text" 
            class="form-control" 
            id="full_name" 
            name="full_name" 
            placeholder="e.g. John Doe"
            value="<?php echo e($_POST['full_name'] ?? ''); ?>"
            required
            autofocus
          >
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="username">Username</label>
            <input 
              type="text" 
              class="form-control" 
              id="username" 
              name="username" 
              placeholder="Choose a username"
              value="<?php echo e($_POST['username'] ?? ''); ?>"
              required
            >
          </div>
          <div class="form-group">
            <label class="form-label" for="role">Role</label>
            <input 
              type="text" 
              class="form-control" 
              id="role" 
              name="role" 
              placeholder="e.g. Teacher, Admin"
              value="<?php echo e($_POST['role'] ?? ''); ?>"
              required
            >
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="password">Password</label>
            <input 
              type="password" 
              class="form-control" 
              id="password" 
              name="password" 
              placeholder="Min 6 characters"
              required
            >
          </div>

          <div class="form-group">
            <label class="form-label" for="confirm_password">Confirm Password</label>
            <input 
              type="password" 
              class="form-control" 
              id="confirm_password" 
              name="confirm_password" 
              placeholder="Repeat password"
              required
            >
          </div>
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; font-size: 0.95rem; margin-top: 8px;">
          ✍️ Create Account
        </button>
      </form>

      <div class="login-footer">
        <p>Already have an account? <a href="login.php" style="color: var(--primary); font-weight: 600; text-decoration: underline;">Sign in</a></p>
      </div>
    </div>
  </div>
</body>
</html>
