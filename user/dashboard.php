<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireUser();

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];

// Get user info
$user_sql = "SELECT * FROM users WHERE id = :id";
$user_stmt = $db->prepare($user_sql);
$user_stmt->execute(['id' => $user_id]);
$user = $user_stmt->fetch(PDO::FETCH_ASSOC);

// Get user's active cases
$cases_sql = "SELECT c.*, n.ngo_name, tm.full_name as team_member_name 
              FROM cases c 
              LEFT JOIN ngos n ON c.ngo_id = n.id 
              LEFT JOIN team_members tm ON c.assigned_team_member_id = tm.id 
              WHERE c.user_id = :user_id AND c.status != 'Closed' 
              ORDER BY c.assigned_date DESC";
$cases_stmt = $db->prepare($cases_sql);
$cases_stmt->execute(['user_id' => $user_id]);
$cases = $cases_stmt->fetchAll(PDO::FETCH_ASSOC);

// Count cases by status
$stats_sql = "SELECT status, COUNT(*) as count FROM cases WHERE user_id = :user_id GROUP BY status";
$stats_stmt = $db->prepare($stats_sql);
$stats_stmt->execute(['user_id' => $user_id]);
$stats = $stats_stmt->fetchAll(PDO::FETCH_ASSOC);

$status_counts = [];
foreach ($stats as $stat) {
    $status_counts[$stat['status']] = $stat['count'];
}
?>

<?php include '../includes/header.php'; ?>

<div class="row">
    <div class="col-md-3">
        <div class="card mb-4">
            <div class="card-body text-center">
                <div class="mb-3">
                    <i class="fas fa-user-circle fa-4x text-custom"></i>
                </div>
                <h5><?php echo htmlspecialchars($user['full_name']); ?></h5>
                <p class="text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                <span class="badge bg-<?php echo $user['status'] === 'Active' ? 'success' : 'warning'; ?>">
                    <?php echo $user['status']; ?>
                </span>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h6>Quick Stats</h6>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span>Open Cases</span>
                    <span class="badge bg-custom"><?php echo $status_counts['Open'] ?? 0; ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>In Progress</span>
                    <span class="badge bg-custom"><?php echo $status_counts['In Progress'] ?? 0; ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Resolved</span>
                    <span class="badge bg-custom"><?php echo $status_counts['Resolved'] ?? 0; ?></span>
                </div>
                <div class="d-flex justify-content-between">
                    <span>Total Cases</span>
                    <span class="badge bg-custom"><?php echo count($cases); ?></span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-9">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">My Cases</h5>
                <a href="cases.php" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="card-body">
                <?php if (empty($cases)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No active cases found.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Case ID</th>
                                    <th>Title</th>
                                    <th>NGO</th>
                                    <th>Assigned To</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cases as $case): ?>
                                    <tr>
                                        <td>#<?php echo $case['id']; ?></td>
                                        <td><?php echo htmlspecialchars($case['case_title']); ?></td>
                                        <td><?php echo htmlspecialchars($case['ngo_name']); ?></td>
                                        <td><?php echo $case['team_member_name'] ?? 'Not assigned'; ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $case['status'] === 'Open' ? 'primary' : 
                                                    ($case['status'] === 'In Progress' ? 'warning' : 
                                                    ($case['status'] === 'Resolved' ? 'success' : 'secondary')); 
                                            ?>">
                                                <?php echo $case['status']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d M Y', strtotime($case['assigned_date'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>