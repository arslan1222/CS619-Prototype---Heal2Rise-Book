<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();

$ngo_id = $_GET['id'] ?? 0;

if (!$ngo_id) {
    header("Location: ngos.php");
    exit();
}

// Get NGO details
$ngo_sql = "SELECT ngo_name FROM ngos WHERE id = :id";
$ngo_stmt = $db->prepare($ngo_sql);
$ngo_stmt->execute(['id' => $ngo_id]);
$ngo = $ngo_stmt->fetch(PDO::FETCH_ASSOC);

if (!$ngo) {
    header("Location: ngos.php");
    exit();
}

// Get NGO cases
$sql = "SELECT c.*, u.full_name as user_name, u.email as user_email,
               tm.full_name as team_member_name
        FROM cases c
        LEFT JOIN users u ON c.user_id = u.id
        LEFT JOIN team_members tm ON c.assigned_team_member_id = tm.id
        WHERE c.ngo_id = :ngo_id
        ORDER BY 
            CASE c.status
                WHEN 'Open' THEN 1
                WHEN 'In Progress' THEN 2
                WHEN 'Under Review' THEN 3
                WHEN 'Resolved' THEN 4
                ELSE 5
            END,
            c.assigned_date DESC";
$stmt = $db->prepare($sql);
$stmt->execute(['ngo_id' => $ngo_id]);
$cases = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats_sql = "SELECT status, COUNT(*) as count FROM cases WHERE ngo_id = :ngo_id GROUP BY status";
$stats_stmt = $db->prepare($stats_sql);
$stats_stmt->execute(['ngo_id' => $ngo_id]);
$case_stats = $stats_stmt->fetchAll(PDO::FETCH_ASSOC);

$status_counts = [
    'Open' => 0,
    'In Progress' => 0,
    'Under Review' => 0,
    'Resolved' => 0,
    'Closed' => 0
];
foreach ($case_stats as $stat) {
    $status_counts[$stat['status']] = $stat['count'];
}
?>

<?php 
$page_title = "NGO Cases - " . htmlspecialchars($ngo['ngo_name']);
include '../includes/header.php'; 
?>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3><i class="fas fa-folder-open"></i> NGO Cases</h3>
                        <p class="mb-0"><?php echo htmlspecialchars($ngo['ngo_name']); ?></p>
                    </div>
                    <div>
                        <a href="view_ngo.php?id=<?php echo $ngo_id; ?>" class="btn btn-light">
                            <i class="fas fa-arrow-left"></i> Back to NGO
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-2">
        <div class="card text-center">
            <div class="card-body">
                <h6 class="text-muted">Total Cases</h6>
                <h3 class="text-primary"><?php echo count($cases); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-center">
            <div class="card-body">
                <h6 class="text-muted">Open</h6>
                <h3 class="text-warning"><?php echo $status_counts['Open']; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-center">
            <div class="card-body">
                <h6 class="text-muted">In Progress</h6>
                <h3 class="text-info"><?php echo $status_counts['In Progress']; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-center">
            <div class="card-body">
                <h6 class="text-muted">Under Review</h6>
                <h3 class="text-secondary"><?php echo $status_counts['Under Review']; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-center">
            <div class="card-body">
                <h6 class="text-muted">Resolved</h6>
                <h3 class="text-success"><?php echo $status_counts['Resolved']; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-center">
            <div class="card-body">
                <h6 class="text-muted">Closed</h6>
                <h3 class="text-dark"><?php echo $status_counts['Closed']; ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Cases List</h5>
        <small class="text-muted">Showing <?php echo count($cases); ?> cases</small>
    </div>
    
    <div class="card-body">
        <?php if (empty($cases)): ?>
            <div class="alert alert-info text-center py-5">
                <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                <h5>No Cases Found</h5>
                <p class="text-muted">This NGO doesn't have any assigned cases yet.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Case ID</th>
                            <th>User</th>
                            <th>Title</th>
                            <th>Severity</th>
                            <th>Assigned To</th>
                            <th>Status</th>
                            <th>Assigned Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cases as $case): ?>
                            <tr>
                                <td>#<?php echo $case['id']; ?></td>
                                <td>
                                    <div><?php echo htmlspecialchars($case['user_name']); ?></div>
                                    <small class="text-muted"><?php echo htmlspecialchars($case['user_email']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($case['case_title']); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $case['severity'] === 'Critical' ? 'danger' :
                                            ($case['severity'] === 'High' ? 'warning' :
                                            ($case['severity'] === 'Medium' ? 'info' : 'secondary'));
                                    ?>">
                                        <?php echo $case['severity']; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php echo $case['team_member_name'] ?: 'Not assigned'; ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $case['status'] === 'Open' ? 'primary' :
                                            ($case['status'] === 'In Progress' ? 'warning' :
                                            ($case['status'] === 'Resolved' ? 'success' : 'info'));
                                    ?>">
                                        <?php echo $case['status']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('d M Y', strtotime($case['assigned_date'])); ?></td>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle" 
                                                data-bs-toggle="dropdown">
                                            Actions
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li>
                                                <a class="dropdown-item" href="#" data-bs-toggle="modal" 
                                                   data-bs-target="#viewCaseModal<?php echo $case['id']; ?>">
                                                    <i class="fas fa-eye"></i> View Details
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item" href="edit_case.php?id=<?php echo $case['id']; ?>">
                                                    <i class="fas fa-edit"></i> Edit Case
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item" href="case_progress.php?id=<?php echo $case['id']; ?>">
                                                    <i class="fas fa-chart-line"></i> View Progress
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                    
                                    <!-- View Case Modal -->
                                    <div class="modal fade" id="viewCaseModal<?php echo $case['id']; ?>">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Case Details - #<?php echo $case['id']; ?></h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <h6>User Information</h6>
                                                            <p><strong>Name:</strong> <?php echo htmlspecialchars($case['user_name']); ?></p>
                                                            <p><strong>Email:</strong> <?php echo htmlspecialchars($case['user_email']); ?></p>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <h6>Case Information</h6>
                                                            <p><strong>Title:</strong> <?php echo htmlspecialchars($case['case_title']); ?></p>
                                                            <p><strong>Status:</strong> 
                                                                <span class="badge bg-<?php 
                                                                    echo $case['status'] === 'Open' ? 'primary' :
                                                                        ($case['status'] === 'In Progress' ? 'warning' :
                                                                        ($case['status'] === 'Resolved' ? 'success' : 'info'));
                                                                ?>">
                                                                    <?php echo $case['status']; ?>
                                                                </span>
                                                            </p>
                                                            <p><strong>Severity:</strong> 
                                                                <span class="badge bg-<?php 
                                                                    echo $case['severity'] === 'Critical' ? 'danger' :
                                                                        ($case['severity'] === 'High' ? 'warning' :
                                                                        ($case['severity'] === 'Medium' ? 'info' : 'secondary'));
                                                                ?>">
                                                                    <?php echo $case['severity']; ?>
                                                                </span>
                                                            </p>
                                                            <p><strong>Assigned Date:</strong> <?php echo date('d M Y', strtotime($case['assigned_date'])); ?></p>
                                                            <p><strong>Assigned Team Member:</strong> <?php echo $case['team_member_name'] ?: 'Not assigned'; ?></p>
                                                        </div>
                                                    </div>
                                                    <div class="row mt-3">
                                                        <div class="col-md-12">
                                                            <h6>Case Description</h6>
                                                            <div class="border p-3 rounded bg-light">
                                                                <?php echo nl2br(htmlspecialchars($case['case_description'])); ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <?php if (!empty($case['notes'])): ?>
                                                    <div class="row mt-3">
                                                        <div class="col-md-12">
                                                            <h6>Notes</h6>
                                                            <div class="border p-3 rounded">
                                                                <?php echo nl2br(htmlspecialchars($case['notes'])); ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.table th {
    font-weight: 600;
    background-color: #f8f9fa;
}

.badge {
    font-size: 0.85em;
    padding: 5px 10px;
}

.dropdown-menu {
    min-width: 200px;
}

.card {
    border: none;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}
</style>

<script>
// Auto-dismiss alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);
});
</script>

<?php include '../includes/footer.php'; ?>