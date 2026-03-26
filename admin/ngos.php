<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();

$message = '';
$status_filter = $_GET['status'] ?? '';

// Handle NGO verification/status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['verify_ngo'])) {
        $ngo_id = $_POST['ngo_id'];
        $status = $_POST['status'];
        $admin_id = $_SESSION['admin_id'];
        
        $sql = "UPDATE ngos SET status = :status, verified_by_admin = :admin_id, verification_date = NOW() 
                WHERE id = :id";
        $stmt = $db->prepare($sql);
        if ($stmt->execute(['status' => $status, 'admin_id' => $admin_id, 'id' => $ngo_id])) {
            $_SESSION['success_message'] = 'NGO status updated successfully!';
        } else {
            $_SESSION['error_message'] = 'Failed to update NGO status.';
        }
        
        header("Location: ngos.php" . ($status_filter ? "?status=" . $status_filter : ""));
        exit();
    }
    
    if (isset($_POST['delete_ngo'])) {
        $ngo_id = $_POST['ngo_id'];
        
        // Check if NGO has active cases
        $check_sql = "SELECT COUNT(*) as case_count FROM cases WHERE ngo_id = :ngo_id AND status != 'Closed'";
        $check_stmt = $db->prepare($check_sql);
        $check_stmt->execute(['ngo_id' => $ngo_id]);
        $result = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['case_count'] > 0) {
            $_SESSION['error_message'] = 'Cannot delete NGO with active cases. Close cases first.';
        } else {
            // Start transaction
            $db->beginTransaction();
            
            try {
                // Delete related team members
                $delete_team_sql = "DELETE FROM team_members WHERE ngo_id = :ngo_id";
                $delete_team_stmt = $db->prepare($delete_team_sql);
                $delete_team_stmt->execute(['ngo_id' => $ngo_id]);
                
                // Delete NGO
                $delete_sql = "DELETE FROM ngos WHERE id = :id";
                $delete_stmt = $db->prepare($delete_sql);
                $delete_stmt->execute(['id' => $ngo_id]);
                
                $db->commit();
                $_SESSION['success_message'] = 'NGO deleted successfully!';
            } catch (Exception $e) {
                $db->rollBack();
                $_SESSION['error_message'] = 'Failed to delete NGO: ' . $e->getMessage();
            }
        }
        
        header("Location: ngos.php" . ($status_filter ? "?status=" . $status_filter : ""));
        exit();
    }
}

// Display messages from session
if (isset($_SESSION['success_message'])) {
    $message = '<div class="alert alert-success alert-dismissible fade show">' . 
               $_SESSION['success_message'] . 
               '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $message = '<div class="alert alert-danger alert-dismissible fade show">' . 
               $_SESSION['error_message'] . 
               '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    unset($_SESSION['error_message']);
}

// Get NGOs with filter
$sql = "SELECT n.*, a.full_name as verified_by_admin_name 
        FROM ngos n 
        LEFT JOIN admins a ON n.verified_by_admin = a.id";
$params = [];
if ($status_filter) {
    $sql .= " WHERE n.status = :status";
    $params['status'] = $status_filter;
}
$sql .= " ORDER BY n.registration_date DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$ngos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats_sql = "SELECT status, COUNT(*) as count FROM ngos GROUP BY status";
$stats_stmt = $db->query($stats_sql);
$stats = $stats_stmt->fetchAll(PDO::FETCH_ASSOC);

$status_counts = [];
foreach ($stats as $stat) {
    $status_counts[$stat['status']] = $stat['count'];
}
?>

<?php 
$page_title = "NGO Management - Heal2Rise Book";
include '../includes/header.php'; 
?>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card bg-custom text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3><i class="fas fa-hands-helping"></i> NGO Management</h3>
                        <p class="mb-0">Manage and verify NGOs registered on the platform</p>
                    </div>
                    <div>
                        <a href="#" class="btn btn-light">
                            <i class="fas fa-plus"></i> Add New NGO
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <h6 class="text-muted">Total NGOs</h6>
                <h3 class="text-primary">
                    <?php echo array_sum($status_counts); ?>
                </h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <h6 class="text-muted">Pending</h6>
                <h3 class="text-warning">
                    <?php echo $status_counts['Pending'] ?? 0; ?>
                </h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <h6 class="text-muted">Verified</h6>
                <h3 class="text-success">
                    <?php echo $status_counts['Verified'] ?? 0; ?>
                </h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <h6 class="text-muted">Active</h6>
                <h3 class="text-info">
                    <?php echo $status_counts['Active'] ?? 0; ?>
                </h3>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h5 class="mb-0">NGOs List</h5>
            <small class="text-muted">Showing <?php echo count($ngos); ?> NGOs</small>
        </div>
        <div class="btn-group">
            <a href="?status=Pending" class="btn btn-primary btn-sm">
                Pending (<?php echo $status_counts['Pending'] ?? 0; ?>)
            </a>
            <a href="?status=Verified" class="btn btn-primary btn-sm">
                Verified (<?php echo $status_counts['Verified'] ?? 0; ?>)
            </a>
            <a href="?status=Active" class="btn btn-primary btn-sm">
                Active (<?php echo $status_counts['Active'] ?? 0; ?>)
            </a>
            <a href="ngos.php" class="btn btn-primary btn-sm">
                All NGOs
            </a>
        </div>
    </div>
    
    <div class="card-body">
        <?php echo $message; ?>
        
        <?php if (empty($ngos)): ?>
            <div class="alert alert-info text-center py-5">
                <i class="fas fa-hands-helping fa-3x text-muted mb-3"></i>
                <h5>No NGOs Found</h5>
                <p class="text-muted">
                    <?php echo $status_filter ? "No NGOs with status '$status_filter'" : "No NGOs registered yet."; ?>
                </p>
                <a href="add_ngo.php" class="btn btn-primary mt-2">
                    <i class="fas fa-plus"></i> Add First NGO
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>NGO Name</th>
                            <th>Registration No</th>
                            <th>Contact Person</th>
                            <th>Specialization</th>
                            <th>Status</th>
                            <th>Verified By</th>
                            <th>Registered</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ngos as $ngo): ?>
                            <tr>
                                <td><?php echo $ngo['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($ngo['ngo_name']); ?></strong>
                                    <?php if ($ngo['website']): ?>
                                        <br>
                                        <small>
                                            <a href="<?php echo htmlspecialchars($ngo['website']); ?>" target="_blank">
                                                <i class="fas fa-external-link-alt"></i> Website
                                            </a>
                                        </small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($ngo['registration_no']); ?></td>
                                <td>
                                    <div><?php echo htmlspecialchars($ngo['contact_person']); ?></div>
                                    <small class="text-muted"><?php echo htmlspecialchars($ngo['contact_number']); ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo $ngo['specialization']; ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $ngo['status'] === 'Verified' ? 'success' :
                                            ($ngo['status'] === 'Active' ? 'info' :
                                            ($ngo['status'] === 'Pending' ? 'warning' : 'secondary'));
                                    ?>">
                                        <?php echo $ngo['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($ngo['verified_by_admin_name']): ?>
                                        <?php echo htmlspecialchars($ngo['verified_by_admin_name']); ?>
                                        <br>
                                        <small class="text-muted">
                                            <?php echo $ngo['verification_date'] ? date('d M Y', strtotime($ngo['verification_date'])) : ''; ?>
                                        </small>
                                    <?php else: ?>
                                        <span class="text-muted">Not verified</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d M Y', strtotime($ngo['registration_date'])); ?></td>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-primary dropdown-toggle" 
                                                data-bs-toggle="dropdown">
                                            Actions
                                        </button>
                                        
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

<!-- Verify Form -->
<form id="verifyForm" method="POST" style="display: none;">
    <input type="hidden" name="ngo_id" id="verifyNGOId">
    <input type="hidden" name="status" id="verifyStatus">
    <input type="hidden" name="verify_ngo" value="1">
</form>

<!-- Delete Form -->
<form id="deleteForm" method="POST" style="display: none;">
    <input type="hidden" name="ngo_id" id="deleteNGOId">
    <input type="hidden" name="delete_ngo" value="1">
</form>

<script>
function verifyNGO(ngoId, status) {
    const actionText = status === 'Verified' ? 'verify' : 
                      status === 'Active' ? 'activate' : 'reject';
    
    if (confirm(`Are you sure you want to ${actionText} this NGO?`)) {
        document.getElementById('verifyNGOId').value = ngoId;
        document.getElementById('verifyStatus').value = status;
        document.getElementById('verifyForm').submit();
    }
}

function deleteNGO(ngoId) {
    if (confirm('Are you sure you want to delete this NGO?\n\nWarning: This action cannot be undone!')) {
        document.getElementById('deleteNGOId').value = ngoId;
        document.getElementById('deleteForm').submit();
    }
}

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

.alert {
    border: none;
    border-radius: 5px;
}

.card {
    border: none;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

.card-header {
    background-color: white;
    border-bottom: 2px solid #f0f0f0;
}

.btn-group .btn {
    margin-right: 5px;
}

.btn-group .btn:last-child {
    margin-right: 0;
}
</style>

<?php include '../includes/footer.php'; ?>