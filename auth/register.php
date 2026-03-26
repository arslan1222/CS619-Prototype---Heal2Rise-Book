<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

$type = $_GET['type'] ?? 'user';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    if ($type === 'user') {
        // User Registration
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $full_name = trim($_POST['full_name']);
        $age = $_POST['age'];
        $gender = $_POST['gender'];
        $contact = trim($_POST['contact']);
        $issue_type = $_POST['issue_type'];
        $issue_description = trim($_POST['issue_description']);
        
        // Validation
        if ($password !== $confirm_password) {
            $error = "Passwords do not match!";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters!";
        } else {
            // Check if username or email exists
            $check_sql = "SELECT id FROM users WHERE username = :username OR email = :email";
            $check_stmt = $db->prepare($check_sql);
            $check_stmt->execute(['username' => $username, 'email' => $email]);
            
            if ($check_stmt->rowCount() > 0) {
                $error = "Username or Email already exists!";
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert user
                $sql = "INSERT INTO users (username, email, password, full_name, age, gender, contact, 
                        issue_type, issue_description, status) 
                        VALUES (:username, :email, :password, :full_name, :age, :gender, :contact, 
                        :issue_type, :issue_description, 'Pending')";
                
                $stmt = $db->prepare($sql);
                $result = $stmt->execute([
                    'username' => $username,
                    'email' => $email,
                    'password' => $hashed_password,
                    'full_name' => $full_name,
                    'age' => $age,
                    'gender' => $gender,
                    'contact' => $contact,
                    'issue_type' => $issue_type,
                    'issue_description' => $issue_description
                ]);
                
                if ($result) {
                    $success = "Registration successful! Please wait for admin verification.";
                    header("refresh:3;url=login.php");
                } else {
                    $error = "Registration failed. Please try again.";
                }
            }
        }
    } elseif ($type === 'ngo') {
        // NGO Registration
        $ngo_name = trim($_POST['ngo_name']);
        $registration_no = trim($_POST['registration_no']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $contact_person = trim($_POST['contact_person']);
        $contact_number = trim($_POST['contact_number']);
        $address = trim($_POST['address']);
        $specialization = $_POST['specialization'];
        $description = trim($_POST['description']);
        $website = trim($_POST['website']);
        
        // Validation
        if ($password !== $confirm_password) {
            $error = "Passwords do not match!";
        } else {
            // Check if registration number or email exists
            $check_sql = "SELECT id FROM ngos WHERE registration_no = :reg_no OR email = :email";
            $check_stmt = $db->prepare($check_sql);
            $check_stmt->execute(['reg_no' => $registration_no, 'email' => $email]);
            
            if ($check_stmt->rowCount() > 0) {
                $error = "Registration number or Email already exists!";
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert NGO
                $sql = "INSERT INTO ngos (ngo_name, registration_no, email, password, contact_person, 
                        contact_number, address, specialization, description, website, status) 
                        VALUES (:ngo_name, :registration_no, :email, :password, :contact_person, 
                        :contact_number, :address, :specialization, :description, :website, 'Pending')";
                
                $stmt = $db->prepare($sql);
                $result = $stmt->execute([
                    'ngo_name' => $ngo_name,
                    'registration_no' => $registration_no,
                    'email' => $email,
                    'password' => $hashed_password,
                    'contact_person' => $contact_person,
                    'contact_number' => $contact_number,
                    'address' => $address,
                    'specialization' => $specialization,
                    'description' => $description,
                    'website' => $website
                ]);
                
                if ($result) {
                    $success = "NGO registration submitted! Please wait for verification.";
                    header("refresh:3;url=login.php");
                } else {
                    $error = "Registration failed. Please try again.";
                }
            }
        }
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="card">
            <div class="card-header bg-custom text-white">
                <h4 class="mb-0">
                    <?php echo $type === 'user' ? 'User Registration' : 'NGO Registration'; ?>
                </h4>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <?php if ($type === 'user'): ?>
                        <!-- User Registration Form -->
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Username</label>
                                <input type="text" name="username" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Email</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Password</label>
                                <input type="password" name="password" class="form-control" required minlength="6">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Confirm Password</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label>Full Name</label>
                            <input type="text" name="full_name" class="form-control" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label>Age</label>
                                <input type="number" name="age" class="form-control" min="1" max="120">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label>Gender</label>
                                <select name="gender" class="form-control">
                                    <option value="">Select</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label>Contact</label>
                                <input type="text" name="contact" class="form-control">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label>Issue Type</label>
                            <select name="issue_type" class="form-control" required>
                                <option value="">Select Issue Type</option>
                                <option value="Depression">Depression</option>
                                <option value="Family Issues">Family Issues</option>
                                <option value="Marital Issues">Marital Issues</option>
                                <option value="Hopelessness">Hopelessness</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label>Issue Description</label>
                            <textarea name="issue_description" class="form-control" rows="4" required></textarea>
                        </div>
                        
                    <?php else: ?>
                        <!-- NGO Registration Form -->
                        <div class="mb-3">
                            <label>NGO Name</label>
                            <input type="text" name="ngo_name" class="form-control" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Registration Number</label>
                                <input type="text" name="registration_no" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Email</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Password</label>
                                <input type="password" name="password" class="form-control" required minlength="6">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Confirm Password</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label>Contact Person</label>
                            <input type="text" name="contact_person" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label>Contact Number</label>
                            <input type="text" name="contact_number" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label>Address</label>
                            <textarea name="address" class="form-control" rows="3" required></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label>Specialization</label>
                            <select name="specialization" class="form-control" required>
                                <option value="">Select Specialization</option>
                                <option value="Mental Health">Mental Health</option>
                                <option value="Family Counseling">Family Counseling</option>
                                <option value="Women Empowerment">Women Empowerment</option>
                                <option value="Youth Support">Youth Support</option>
                                <option value="General">General</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="4"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label>Website</label>
                            <input type="url" name="website" class="form-control">
                        </div>
                    <?php endif; ?>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">Register</button>
                        <a href="login.php" class="btn btn-outline-secondary">Already have an account? Login</a>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="text-center mt-3">
            <p>Register as: 
                <a href="?type=user" class="<?php echo $type === 'user' ? 'fw-bold' : ''; ?> text-custom">User</a> | 
                <a href="?type=ngo" class="<?php echo $type === 'ngo' ? 'fw-bold' : ''; ?> text-custom">NGO</a>
            </p>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>