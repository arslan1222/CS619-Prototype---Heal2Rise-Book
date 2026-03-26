<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$database = new Database();
$db = $database->getConnection();

// Get stats for homepage
$user_count = $db->query("SELECT COUNT(*) as count FROM users WHERE status = 'Active'")->fetch()['count'];
$ngo_count = $db->query("SELECT COUNT(*) as count FROM ngos WHERE status = 'Verified'")->fetch()['count'];
$case_count = $db->query("SELECT COUNT(*) as count FROM cases WHERE status != 'Closed'")->fetch()['count'];
$success_count = $db->query("SELECT COUNT(*) as count FROM cases WHERE status = 'Resolved'")->fetch()['count'];
?>

<?php
$page_title = "Home - Heal2Rise Book";
include 'includes/header.php';
?>

<!-- Hero Section -->
<section class="py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold text-custom mb-4">Heal, Grow, and Rise Again</h1>
                <p class="lead mb-4">
                    Heal2Rise Book is a confidential web-based platform supporting individuals facing depression, 
                    hopelessness, or family/marital issues. We connect you with certified NGOs and provide 
                    continuous counseling and skill development.
                </p>
                <div class="d-flex gap-3">
                    <?php if (!isLoggedIn()): ?>
                        <a href="auth/register.php?type=user" class="btn btn-primary btn-lg px-4">
                            <i class="fas fa-user-plus"></i> Get Help Now
                        </a>
                        <a href="auth/register.php?type=ngo" class="btn btn-primary btn-lg px-4">
                            <i class="fas fa-hands-helping"></i> Register as NGO
                        </a>
                    <?php else: ?>
                        <?php $userType = getUserType(); ?>
                        <?php if ($userType === 'user'): ?>
                            <a href="user/dashboard.php" class="btn btn-primary btn-lg px-4">
                                <i class="fas fa-tachometer-alt"></i> Go to Dashboard
                            </a>
                        <?php elseif ($userType === 'ngo'): ?>
                            <a href="ngo/dashboard.php" class="btn btn-primary btn-lg px-4">
                                <i class="fas fa-tachometer-alt"></i> NGO Dashboard
                            </a>
                        <?php else: ?>
                            <a href="admin/dashboard.php" class="btn btn-primary btn-lg px-4">
                                <i class="fas fa-tachometer-alt"></i> Admin Panel
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-6">
                <img src="assets/images/healing-icon.avif" alt="Support System" class="img-fluid">
            </div>
        </div>
    </div>
</section>

<!-- Stats Section -->
<section class="stats-section py-5">
    <div class="container">
        <div class="row text-center">
            <div class="col-md-3">
                <div class="stat-item">
                    <h2 class="text-custom fw-bold"><?php echo $user_count; ?>+</h2>
                    <p>Active Users</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-item">
                    <h2 class="text-custom fw-bold"><?php echo $ngo_count; ?>+</h2>
                    <p>Verified NGOs</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-item">
                    <h2 class="text-custom fw-bold"><?php echo $case_count; ?>+</h2>
                    <p>Active Cases</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-item">
                    <h2 class="text-custom fw-bold"><?php echo $success_count; ?>+</h2>
                    <p>Success Stories</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>