<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

if (isLoggedIn()) {
    $userType = getUserType();
    if ($userType === 'admin') header("Location: ../admin/dashboard.php");
    elseif ($userType === 'ngo') header("Location: ../ngo/dashboard.php");
    else header("Location: ../user/dashboard.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $user_type = $_POST['user_type'];
    
    $database = new Database();
    $db = $database->getConnection();
    
    if ($user_type === 'admin') {
        $sql = "SELECT * FROM admins WHERE email = :email OR username = :email";
        $stmt = $db->prepare($sql);
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_name'] = $user['full_name'];
            header("Location: ../admin/dashboard.php");
            exit();
        } else {
            $error = "Invalid credentials!";
        }
    } elseif ($user_type === 'ngo') {
        $sql = "SELECT * FROM ngos WHERE email = :email AND status = 'Verified'";
        $stmt = $db->prepare($sql);
        $stmt->execute(['email' => $email]);
        $ngo = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($ngo && password_verify($password, $ngo['password'])) {
            $_SESSION['ngo_id'] = $ngo['id'];
            $_SESSION['ngo_name'] = $ngo['ngo_name'];
            $_SESSION['ngo_email'] = $ngo['email'];
            header("Location: ../ngo/dashboard.php");
            exit();
        } else {
            $error = "Invalid credentials or account not verified!";
        }
    } elseif ($user_type === 'user') {
        $sql = "SELECT * FROM users WHERE email = :email OR username = :email";
        $stmt = $db->prepare($sql);
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] === 'Pending') {
                $error = "Account pending verification. Please wait for admin approval.";
            } elseif ($user['status'] === 'Rejected') {
                $error = "Account has been rejected. Please contact support.";
            } elseif ($user['status'] === 'Inactive') {
                $error = "Account is inactive. Please contact support.";
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];
                
                // Update last login
                $update_sql = "UPDATE users SET last_login = NOW() WHERE id = :id";
                $update_stmt = $db->prepare($update_sql);
                $update_stmt->execute(['id' => $user['id']]);
                
                header("Location: ../user/dashboard.php");
                exit();
            }
        } else {
            $error = "Invalid credentials!";
        }
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="card">
            <div class="card-header bg-custom text-white">
                <h4 class="mb-0">Login to Heal2Rise Book</h4>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label>Email or Username</label>
                        <input type="text" name="email" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label>Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label>Login as</label>
                        <select name="user_type" class="form-control" required>
                            <option value="">Select User Type</option>
                            <option value="user">User</option>
                            <option value="ngo">NGO</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">Login</button>
                        <a href="register.php?type=user" class="btn btn-outline-secondary">New User? Register</a>
                        <a href="register.php?type=ngo" class="btn btn-outline-secondary">NGO Registration</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>