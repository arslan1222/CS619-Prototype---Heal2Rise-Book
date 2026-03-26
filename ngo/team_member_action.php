<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireNGO();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_team_member'])) {
    $database = new Database();
    $db = $database->getConnection();
    
    $ngo_id = $_SESSION['ngo_id'];
    $full_name = trim($_POST['full_name']);
    $designation = trim($_POST['designation'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    
    // Validate required fields
    if (empty($full_name)) {
        $_SESSION['error_message'] = "Full name is required!";
        header("Location: dashboard.php");
        exit();
    }
    
    // Check if team member with same email already exists for this NGO
    if (!empty($email)) {
        $check_sql = "SELECT id FROM team_members WHERE email = :email AND ngo_id = :ngo_id";
        $check_stmt = $db->prepare($check_sql);
        $check_stmt->execute(['email' => $email, 'ngo_id' => $ngo_id]);
        
        if ($check_stmt->rowCount() > 0) {
            $_SESSION['error_message'] = "A team member with this email already exists in your NGO!";
            header("Location: dashboard.php");
            exit();
        }
    }
    
    // Insert team member
    $sql = "INSERT INTO team_members (ngo_id, full_name, designation, specialization, email, contact, status) 
            VALUES (:ngo_id, :full_name, :designation, :specialization, :email, :contact, 'Active')";
    
    $stmt = $db->prepare($sql);
    if ($stmt->execute([
        'ngo_id' => $ngo_id,
        'full_name' => $full_name,
        'designation' => $designation,
        'specialization' => $specialization,
        'email' => $email,
        'contact' => $contact
    ])) {
        $_SESSION['success_message'] = "Team member added successfully!";
    } else {
        $_SESSION['error_message'] = "Failed to add team member. Please try again.";
    }
}

// Redirect back to dashboard
header("Location: dashboard.php");
exit();
?>