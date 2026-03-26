<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include auth functions
require_once 'auth.php';

// Define base path for the project
define('BASE_PATH', '/heal2rise-book/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Heal2Rise Book - <?php echo $page_title ?? 'Welcome'; ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo BASE_PATH; ?>assets/css/style.css">
    <style>
        :root {
            --primary-color: #610505;
            --secondary-color: #166088;
            --accent-color: #ff6b6b;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
        }
        
        body {
            background-color: #f5f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .navbar-brand {
            font-weight: bold;
            color: var(--primary-color) !important;
        }
        
        .card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }

        .bg-custom {
            background: #610505;
            color: white;
        }

        .text-custom {
            color: #610505;
        }
        
        .btn-primary {
            background: #610505;
            color: white;
        }

        .btn-primary:hover {
            background: #701717;
            color: white;
        }
        .btn-primary:focus {
            background: #701717;
            color: white;
        }
        
        .status-pending { color: #ffc107; }
        .status-verified { color: #28a745; }
        .status-rejected { color: #dc3545; }
        .status-active { color: #17a2b8; }

    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="<?php echo BASE_PATH; ?>index.php">
                <i class="fas fa-heartbeat text-custom"></i> Heal2Rise Book
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto"></ul>
                
                <?php 
                // Check if user is logged in using function from auth.php
                if (isLoggedIn()): 
                    $userType = getUserType();
                ?>
                    <div class="dropdown">
                        <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> 
                            <?php 
                                if ($userType == 'admin') echo "Admin";
                                elseif ($userType == 'ngo') echo $_SESSION['ngo_name'] ?? "NGO";
                                else echo $_SESSION['user_name'] ?? "User";
                            ?>
                        </button>
                        <ul class="dropdown-menu">
                            <?php if ($userType == 'admin'): ?>
                                <li><a class="dropdown-item" href="<?php echo BASE_PATH; ?>admin/dashboard.php">Dashboard</a></li>
                                <li><a class="dropdown-item" href="<?php echo BASE_PATH; ?>admin/users.php">Users</a></li>
                                <li><a class="dropdown-item" href="<?php echo BASE_PATH; ?>admin/ngos.php">NGOs</a></li>
                                <li><hr class="dropdown-divider"></li>
                            <?php elseif ($userType == 'ngo'): ?>
                                <li><a class="dropdown-item" href="<?php echo BASE_PATH; ?>ngo/dashboard.php">Dashboard</a></li>
                                <li><a class="dropdown-item" href="<?php echo BASE_PATH; ?>ngo/profile.php">Profile</a></li>
                                <li><a class="dropdown-item" href="<?php echo BASE_PATH; ?>ngo/cases.php">Cases</a></li>
                                <li><hr class="dropdown-divider"></li>
                            <?php elseif ($userType == 'user'): ?>
                                <li><a class="dropdown-item" href="<?php echo BASE_PATH; ?>user/dashboard.php">Dashboard</a></li>
                                <li><a class="dropdown-item" href="<?php echo BASE_PATH; ?>user/profile.php">Profile</a></li>
                                <li><a class="dropdown-item" href="<?php echo BASE_PATH; ?>user/cases.php">My Cases</a></li>
                                <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item text-danger" href="<?php echo BASE_PATH; ?>auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <div class="d-flex gap-2">
                        <a href="<?php echo BASE_PATH; ?>auth/login.php" class="btn btn-primary">Login</a>
                        <div class="dropdown">
                            <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                Register
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="<?php echo BASE_PATH; ?>auth/register.php?type=user">As User</a></li>
                                <li><a class="dropdown-item" href="<?php echo BASE_PATH; ?>auth/register.php?type=ngo">As NGO</a></li>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    <div class="container mt-4">