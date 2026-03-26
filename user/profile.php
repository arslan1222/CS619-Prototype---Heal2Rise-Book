<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireUser();

$user_id = $_SESSION['user_id'];
$database = new Database();
$db = $database->getConnection();

$message = '';

// Get user details
$sql = "SELECT * FROM users WHERE id = :id";
$stmt = $db->prepare($sql);
$stmt->execute(['id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $full_name = trim($_POST['full_name']);
        $age = $_POST['age'];
        $gender = $_POST['gender'];
        $contact = trim($_POST['contact']);
        $address = trim($_POST['address']);
        
        // Check if username/email already exists (except current user)
        if (!empty($_POST['email']) && $_POST['email'] !== $user['email']) {
            $check_sql = "SELECT id FROM users WHERE email = :email AND id != :id";
            $check_stmt = $db->prepare($check_sql);
            $check_stmt->execute(['email' => $_POST['email'], 'id' => $user_id]);
            
            if ($check_stmt->rowCount() > 0) {
                $message = '<div class="alert alert-danger">Email already exists!</div>';
            }
        }
        
        if (empty($message)) {
            $update_sql = "UPDATE users SET 
                          full_name = :full_name,
                          age = :age,
                          gender = :gender,
                          contact = :contact,
                          address = :address
                          WHERE id = :id";
            
            $update_stmt = $db->prepare($update_sql);
            if ($update_stmt->execute([
                'full_name' => $full_name,
                'age' => $age,
                'gender' => $gender,
                'contact' => $contact,
                'address' => $address,
                'id' => $user_id
            ])) {
                $message = '<div class="alert alert-success">Profile updated successfully!</div>';
                $_SESSION['user_name'] = $full_name;
                
                // Refresh user data
                $stmt->execute(['id' => $user_id]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $message = '<div class="alert alert-danger">Failed to update profile. Please try again.</div>';
            }
        }
    }
    
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Verify current password
        if (!password_verify($current_password, $user['password'])) {
            $message = '<div class="alert alert-danger">Current password is incorrect!</div>';
        } elseif ($new_password !== $confirm_password) {
            $message = '<div class="alert alert-danger">New passwords do not match!</div>';
        } elseif (strlen($new_password) < 6) {
            $message = '<div class="alert alert-danger">Password must be at least 6 characters!</div>';
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $update_sql = "UPDATE users SET password = :password WHERE id = :id";
            $update_stmt = $db->prepare($update_sql);
            if ($update_stmt->execute(['password' => $hashed_password, 'id' => $user_id])) {
                $message = '<div class="alert alert-success">Password changed successfully!</div>';
            } else {
                $message = '<div class="alert alert-danger">Failed to change password. Please try again.</div>';
            }
        }
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="row">
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-body text-center">
                <div class="mb-3">
                    <i class="fas fa-user-circle fa-4x text-custom"></i>
                </div>
                <h4><?php echo htmlspecialchars($user['full_name']); ?></h4>
                <p class="text-muted"><?php echo $user['email']; ?></p>
                <span class="badge bg-<?php echo $user['status'] === 'Active' ? 'success' : 
                    ($user['status'] === 'Verified' ? 'primary' : 'warning'); ?>">
                    <?php echo $user['status']; ?>
                </span>
                
                <hr>
                
                <div class="text-start">
                    <p><i class="fas fa-user"></i> <strong>Username:</strong> <?php echo htmlspecialchars($user['username']); ?></p>
                    <p><i class="fas fa-envelope"></i> <strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                    <p><i class="fas fa-birthday-cake"></i> <strong>Age:</strong> <?php echo $user['age'] ?: 'Not specified'; ?></p>
                    <p><i class="fas fa-venus-mars"></i> <strong>Gender:</strong> <?php echo $user['gender'] ?: 'Not specified'; ?></p>
                    <p><i class="fas fa-phone"></i> <strong>Contact:</strong> <?php echo htmlspecialchars($user['contact']); ?></p>
                    <p><i class="fas fa-heartbeat"></i> <strong>Issue Type:</strong> <?php echo $user['issue_type']; ?></p>
                    <p><i class="fas fa-calendar"></i> <strong>Registered:</strong> <?php echo date('d M Y', strtotime($user['registration_date'])); ?></p>
                    <p><i class="fas fa-sign-in-alt"></i> <strong>Last Login:</strong> <?php echo $user['last_login'] ? date('d M Y H:i', strtotime($user['last_login'])) : 'Never'; ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <?php echo $message; ?>
        
        <!-- Profile Update Form -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Update Profile Information</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Full Name</label>
                            <input type="text" name="full_name" class="form-control" 
                                   value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Username</label>
                            <input type="text" class="form-control" 
                                   value="<?php echo htmlspecialchars($user['username']); ?>" readonly>
                            <small class="text-muted">Username cannot be changed</small>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Age</label>
                            <input type="number" name="age" class="form-control" min="1" max="120"
                                   value="<?php echo $user['age']; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Gender</label>
                            <select name="gender" class="form-control">
                                <option value="">Select Gender</option>
                                <option value="Male" <?php echo $user['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo $user['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                                <option value="Other" <?php echo $user['gender'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label>Contact Number</label>
                        <input type="text" name="contact" class="form-control" 
                               value="<?php echo htmlspecialchars($user['contact']); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label>Address</label>
                        <textarea name="address" class="form-control" rows="3"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label>Issue Type</label>
                        <input type="text" class="form-control" 
                               value="<?php echo $user['issue_type']; ?>" readonly>
                        <small class="text-muted">Issue type cannot be changed. Contact support if needed.</small>
                    </div>
                    
                    <div class="mb-3">
                        <label>Issue Description</label>
                        <textarea class="form-control" rows="4" readonly><?php echo htmlspecialchars($user['issue_description']); ?></textarea>
                        <small class="text-muted">Issue description cannot be changed.</small>
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
                </form>
            </div>
        </div>
        
        <!-- Change Password Form -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Change Password</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label>Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>New Password</label>
                            <input type="password" name="new_password" class="form-control" required minlength="6">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                    </div>
                    
                    <button type="submit" name="change_password" class="btn btn-warning">Change Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>