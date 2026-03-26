<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireNGO();

$ngo_id = $_SESSION['ngo_id'];
$database = new Database();
$db = $database->getConnection();

$message = '';

// Get NGO details
$sql = "SELECT * FROM ngos WHERE id = :id";
$stmt = $db->prepare($sql);
$stmt->execute(['id' => $ngo_id]);
$ngo = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $ngo_name = trim($_POST['ngo_name']);
        $contact_person = trim($_POST['contact_person']);
        $contact_number = trim($_POST['contact_number']);
        $address = trim($_POST['address']);
        $specialization = $_POST['specialization'];
        $description = trim($_POST['description']);
        $website = trim($_POST['website']);
        
        // Check if NGO name already exists (except current NGO)
        $check_sql = "SELECT id FROM ngos WHERE ngo_name = :ngo_name AND id != :id";
        $check_stmt = $db->prepare($check_sql);
        $check_stmt->execute(['ngo_name' => $ngo_name, 'id' => $ngo_id]);
        
        if ($check_stmt->rowCount() > 0) {
            $message = '<div class="alert alert-danger">NGO name already exists!</div>';
        } else {
            $update_sql = "UPDATE ngos SET 
                          ngo_name = :ngo_name,
                          contact_person = :contact_person,
                          contact_number = :contact_number,
                          address = :address,
                          specialization = :specialization,
                          description = :description,
                          website = :website
                          WHERE id = :id";
            
            $update_stmt = $db->prepare($update_sql);
            if ($update_stmt->execute([
                'ngo_name' => $ngo_name,
                'contact_person' => $contact_person,
                'contact_number' => $contact_number,
                'address' => $address,
                'specialization' => $specialization,
                'description' => $description,
                'website' => $website,
                'id' => $ngo_id
            ])) {
                $message = '<div class="alert alert-success">Profile updated successfully!</div>';
                $_SESSION['ngo_name'] = $ngo_name;
                
                // Refresh NGO data
                $stmt->execute(['id' => $ngo_id]);
                $ngo = $stmt->fetch(PDO::FETCH_ASSOC);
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
        if (!password_verify($current_password, $ngo['password'])) {
            $message = '<div class="alert alert-danger">Current password is incorrect!</div>';
        } elseif ($new_password !== $confirm_password) {
            $message = '<div class="alert alert-danger">New passwords do not match!</div>';
        } elseif (strlen($new_password) < 6) {
            $message = '<div class="alert alert-danger">Password must be at least 6 characters!</div>';
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $update_sql = "UPDATE ngos SET password = :password WHERE id = :id";
            $update_stmt = $db->prepare($update_sql);
            if ($update_stmt->execute(['password' => $hashed_password, 'id' => $ngo_id])) {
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
                    <i class="fas fa-hands-helping fa-4x text-custom"></i>
                </div>
                <h4><?php echo htmlspecialchars($ngo['ngo_name']); ?></h4>
                <p class="text-muted"><?php echo $ngo['specialization']; ?></p>
                <span class="badge bg-<?php echo $ngo['status'] === 'Verified' ? 'success' : 'warning'; ?>">
                    <?php echo $ngo['status']; ?>
                </span>
                
                <hr>
                
                <div class="text-start">
                    <p><i class="fas fa-envelope"></i> <strong>Email:</strong> <?php echo htmlspecialchars($ngo['email']); ?></p>
                    <p><i class="fas fa-user"></i> <strong>Contact Person:</strong> <?php echo htmlspecialchars($ngo['contact_person']); ?></p>
                    <p><i class="fas fa-phone"></i> <strong>Contact:</strong> <?php echo htmlspecialchars($ngo['contact_number']); ?></p>
                    <?php if ($ngo['website']): ?>
                        <p><i class="fas fa-globe"></i> <strong>Website:</strong> 
                            <a href="<?php echo htmlspecialchars($ngo['website']); ?>" target="_blank">Visit Website</a>
                        </p>
                    <?php endif; ?>
                    <p><i class="fas fa-calendar"></i> <strong>Registered:</strong> <?php echo date('d M Y', strtotime($ngo['registration_date'])); ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <?php echo $message; ?>
        
        <!-- Profile Update Form -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0 text-custom">Update Profile Information</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>NGO Name</label>
                            <input type="text" name="ngo_name" class="form-control" 
                                   value="<?php echo htmlspecialchars($ngo['ngo_name']); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Contact Person</label>
                            <input type="text" name="contact_person" class="form-control" 
                                   value="<?php echo htmlspecialchars($ngo['contact_person']); ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Contact Number</label>
                            <input type="text" name="contact_number" class="form-control" 
                                   value="<?php echo htmlspecialchars($ngo['contact_number']); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Specialization</label>
                            <select name="specialization" class="form-control" required>
                                <option value="Mental Health" <?php echo $ngo['specialization'] === 'Mental Health' ? 'selected' : ''; ?>>Mental Health</option>
                                <option value="Family Counseling" <?php echo $ngo['specialization'] === 'Family Counseling' ? 'selected' : ''; ?>>Family Counseling</option>
                                <option value="Women Empowerment" <?php echo $ngo['specialization'] === 'Women Empowerment' ? 'selected' : ''; ?>>Women Empowerment</option>
                                <option value="Youth Support" <?php echo $ngo['specialization'] === 'Youth Support' ? 'selected' : ''; ?>>Youth Support</option>
                                <option value="General" <?php echo $ngo['specialization'] === 'General' ? 'selected' : ''; ?>>General</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label>Address</label>
                        <textarea name="address" class="form-control" rows="3" required><?php echo htmlspecialchars($ngo['address']); ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="4"><?php echo htmlspecialchars($ngo['description']); ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label>Website</label>
                        <input type="url" name="website" class="form-control" 
                               value="<?php echo htmlspecialchars($ngo['website']); ?>">
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
                </form>
            </div>
        </div>
        
        <!-- Change Password Form -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0 text-custom">Change Password</h5>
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