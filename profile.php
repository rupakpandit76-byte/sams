<?php
/**
 * Profile Page — Update user information and profile picture
 */
$pageTitle = 'My Profile';
require_once 'config.php';
requireLogin();

$db = getDB();
$userId = $_SESSION['user_id'];
$errors = [];

// Fetch current user data
$stmt = $db->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    setFlash('error', 'User not found.');
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit();
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = trim($_POST['role'] ?? '');
    
    // Validation
    if (empty($fullName)) $errors[] = 'Full name is required.';
    if (empty($role)) $errors[] = 'Role is required.';
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    
    $profileImage = $user['profile_image'];
    
    // Handle image upload
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/images/profiles/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $fileTmp = $_FILES['profile_image']['tmp_name'];
        $fileName = $_FILES['profile_image']['name'];
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (!in_array($fileExt, $allowedExts)) {
            $errors[] = 'Invalid image format. Allowed formats: JPG, PNG, GIF, WEBP.';
        } else {
            // Generate unique filename
            $newFileName = 'user_' . $userId . '_' . time() . '.' . $fileExt;
            $uploadPath = $uploadDir . $newFileName;
            
            if (move_uploaded_file($fileTmp, $uploadPath)) {
                // Delete old image if exists
                if (!empty($profileImage) && file_exists(__DIR__ . '/' . $profileImage)) {
                    unlink(__DIR__ . '/' . $profileImage);
                }
                $profileImage = 'images/profiles/' . $newFileName;
            } else {
                $errors[] = 'Failed to upload image.';
            }
        }
    }
    
    // Update if no errors
    if (empty($errors)) {
        try {
            $updateStmt = $db->prepare("
                UPDATE admins 
                SET full_name = ?, email = ?, phone = ?, role = ?, profile_image = ?
                WHERE id = ?
            ");
            $updateStmt->execute([
                $fullName,
                $email ?: null,
                $phone ?: null,
                $role,
                $profileImage,
                $userId
            ]);
            
            // Update session data
            $_SESSION['full_name'] = $fullName;
            $_SESSION['role'] = $role;
            $_SESSION['profile_image'] = $profileImage; // Store in session for header access
            
            setFlash('success', 'Profile updated successfully!');
            // Refresh page to show new data
            header('Location: ' . BASE_URL . '/profile.php');
            exit();
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
    
    // Repopulate form with failed submission data
    $user['full_name'] = $fullName;
    $user['email'] = $email;
    $user['phone'] = $phone;
    $user['role'] = $role;
}

require_once 'includes/header.php';
?>

<div class="content-card" style="max-width: 600px; margin: 0 auto;">
  <div class="card-header">
    <h3>👤 Edit Profile</h3>
  </div>
  <div class="card-body">
    <?php if ($errors): ?>
    <div class="alert alert-error">
      <span>❌</span>
      <div>
        <?php foreach ($errors as $err): ?>
        <div><?php echo e($err); ?></div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data">
      
      <div style="text-align: center; margin-bottom: 24px;">
        <div style="position: relative; display: inline-block;">
          <?php if (!empty($user['profile_image'])): ?>
            <img src="<?php echo BASE_URL . '/' . e($user['profile_image']); ?>" 
                 style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 3px solid var(--border); box-shadow: var(--shadow-sm);">
          <?php else: ?>
            <div style="width: 100px; height: 100px; border-radius: 50%; background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 2rem; font-weight: bold; border: 3px solid var(--border); box-shadow: var(--shadow-sm);">
              <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
            </div>
          <?php endif; ?>
        </div>
        <div style="margin-top: 12px;">
          <label class="btn btn-outline btn-sm" style="cursor: pointer;">
            📷 Change Picture
            <input type="file" name="profile_image" accept="image/png, image/jpeg, image/gif, image/webp" style="display: none;">
            <span style="display: block; font-size: 0.75rem; margin-top: 4px; color: var(--text-light);"></span>
          </label>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="username">Username (Cannot be changed)</label>
        <input type="text" class="form-control" id="username" value="<?php echo e($user['username']); ?>" disabled style="background: var(--bg); opacity: 0.7;">
      </div>

      <div class="form-group">
        <label class="form-label" for="full_name">Full Name *</label>
        <input type="text" class="form-control" id="full_name" name="full_name" 
               value="<?php echo e($user['full_name']); ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label" for="role">Role *</label>
        <input type="text" class="form-control" id="role" name="role" 
               placeholder="e.g. Teacher, Admin" value="<?php echo e($user['role']); ?>" required>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="email">Email</label>
          <input type="email" class="form-control" id="email" name="email" 
                 value="<?php echo e($user['email']); ?>">
        </div>
        <div class="form-group">
          <label class="form-label" for="phone">Phone</label>
          <input type="text" class="form-control" id="phone" name="phone" 
                 maxlength="10" value="<?php echo e($user['phone']); ?>">
        </div>
      </div>

      <div style="margin-top: 16px;">
        <button type="submit" class="btn btn-primary" style="width: 100%;">💾 Save Profile</button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
