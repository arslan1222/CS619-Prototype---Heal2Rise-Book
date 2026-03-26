<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();

// Get statistics
$stats = [];

// Total users
$sql = "SELECT COUNT(*) as count, status FROM users GROUP BY status";
$stmt = $db->query($sql);
$stats['users'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total NGOs
$sql = "SELECT COUNT(*) as count, status FROM ngos GROUP BY status";
$stmt = $db->query($sql);
$stats['ngos'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total cases
$sql = "SELECT COUNT(*) as count, status FROM cases GROUP BY status";
$stmt = $db->query($sql);
$stats['cases'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pending verifications
$sql = "SELECT COUNT(*) as pending_users FROM users WHERE status = 'Pending'";
$stmt = $db->query($sql);
$pending_users = $stmt->fetch(PDO::FETCH_ASSOC)['pending_users'];

$sql = "SELECT COUNT(*) as pending_ngos FROM ngos WHERE status = 'Pending'";
$stmt = $db->query($sql);
$pending_ngos = $stmt->fetch(PDO::FETCH_ASSOC)['pending_ngos'];

// Recent users
$sql = "SELECT * FROM users ORDER BY registration_date DESC LIMIT 5";
$stmt = $db->query($sql);
$recent_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent NGOs
$sql = "SELECT * FROM ngos ORDER BY registration_date DESC LIMIT 5";
$stmt = $db->query($sql);
$recent_ngos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include '../includes/header.php'; ?>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-custom text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">Total Users</h6>
                        <?php 
                        $total_users = array_sum(array_column($stats['users'], 'count'));
                        ?>
                        <h2 class="mb-0"><?php echo $total_users; ?></h2>
                    </div>
                    <i class="fas fa-users fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-custom text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">Total NGOs</h6>
                        <?php 
                        $total_ngos = array_sum(array_column($stats['ngos'], 'count'));
                        ?>
                        <h2 class="mb-0"><?php echo $total_ngos; ?></h2>
                    </div>
                    <i class="fas fa-hands-helping fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-custom text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">Pending Verifications</h6>
                        <h2 class="mb-0"><?php echo $pending_users + $pending_ngos; ?></h2>
                    </div>
                    <i class="fas fa-clock fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-custom text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">Total Cases</h6>
                        <?php 
                        $total_cases = array_sum(array_column($stats['cases'], 'count'));
                        ?>
                        <h2 class="mb-0"><?php echo $total_cases; ?></h2>
                    </div>
                    <i class="fas fa-folder-open fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recent Users</h5>
                <a href="users.php" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_users as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $user['status'] === 'Active' ? 'success' : 
                                                ($user['status'] === 'Pending' ? 'warning' : 'secondary');
                                        ?>">
                                            <?php echo $user['status']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d M', strtotime($user['registration_date'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recent NGOs</h5>
                <a href="ngos.php" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>NGO Name</th>
                                <th>Specialization</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_ngos as $ngo): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($ngo['ngo_name']); ?></td>
                                    <td><?php echo $ngo['specialization']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $ngo['status'] === 'Verified' ? 'success' : 
                                                ($ngo['status'] === 'Pending' ? 'warning' : 'secondary');
                                        ?>">
                                            <?php echo $ngo['status']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d M', strtotime($ngo['registration_date'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>