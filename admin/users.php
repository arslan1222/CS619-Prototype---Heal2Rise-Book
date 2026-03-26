<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();

$message = '';
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? 0;
$status_filter = $_GET['status'] ?? '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['verify_user'])) {
        $user_id = $_POST['user_id'];
        $status = $_POST['status'];
        
        $sql = "UPDATE users SET status = :status WHERE id = :id";
        $stmt = $db->prepare($sql);
        if ($stmt->execute(['status' => $status, 'id' => $user_id])) {
            $message = "User status updated successfully!";
        }
    }
}

// Get users with filter
$sql = "SELECT * FROM users";
$params = [];
if ($status_filter) {
    $sql .= " WHERE status = :status";
    $params['status'] = $status_filter;
}
$sql .= " ORDER BY registration_date DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include '../includes/header.php'; ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="mb-0">User Management</h4>
        <div>
            <a href="?status=Pending" class="btn btn-primary btn-sm">Pending</a>
            <a href="?status=Active" class="btn btn-primary btn-sm">Active</a>
            <a href="users.php" class="btn btn-primary btn-sm">All</a>
        </div>
    </div>
    
    <div class="card-body">
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Contact</th>
                        <th>Issue Type</th>
                        <th>Status</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['contact']); ?></td>
                            <td>
                                <span class="badge bg-info"><?php echo $user['issue_type']; ?></span>
                            </td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $user['status'] === 'Active' ? 'success' : 
                                        ($user['status'] === 'Pending' ? 'warning' : 
                                        ($user['status'] === 'Verified' ? 'primary' : 'secondary'));
                                ?>">
                                    <?php echo $user['status']; ?>
                                </span>
                            </td>
                            <td><?php echo date('d M Y', strtotime($user['registration_date'])); ?></td>
                            <td>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-sm btn-primary dropdown-toggle" 
                                            data-bs-toggle="dropdown">
                                        Actions
                                    </button>
                                    <ul class="dropdown-menu">
                                        <?php if ($user['status'] === 'Pending'): ?>
                                        <li>
                                            <a class="dropdown-item text-success" href="#" 
                                               onclick="verifyUser(<?php echo $user['id']; ?>, 'Verified')">
                                                <i class="fas fa-check"></i> Verify
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item text-danger" href="#"
                                               onclick="verifyUser(<?php echo $user['id']; ?>, 'Rejected')">
                                                <i class="fas fa-times"></i> Reject
                                            </a>
                                        </li>
                                        <?php endif; ?>
                                        <li>
                                            <a class="dropdown-item" href="#" 
                                               onclick="assignToNGO(<?php echo $user['id']; ?>)">
                                                <i class="fas fa-handshake"></i> Assign NGO
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                                
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Verify Form -->
<form id="verifyForm" method="POST" style="display: none;">
    <input type="hidden" name="user_id" id="verifyUserId">
    <input type="hidden" name="status" id="verifyStatus">
    <input type="hidden" name="verify_user" value="1">
</form>

<!-- Assign NGO Modal -->
<div class="modal fade" id="assignNGOModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Assign NGO to User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="assignNGOForm" method="POST" action="cases.php?action=assign">
                <div class="modal-body">
                    <input type="hidden" name="user_id" id="assignUserId">
                    <div class="mb-3">
                        <label>Select NGO</label>
                        <select name="ngo_id" class="form-control" required>
                            <option value="">Select NGO</option>
                            <?php
                            $ngo_sql = "SELECT * FROM ngos WHERE status = 'Verified'";
                            $ngo_stmt = $db->query($ngo_sql);
                            $ngos = $ngo_stmt->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($ngos as $ngo):
                            ?>
                                <option value="<?php echo $ngo['id']; ?>">
                                    <?php echo htmlspecialchars($ngo['ngo_name']); ?> - <?php echo $ngo['specialization']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Case Title</label>
                        <input type="text" name="case_title" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Case Description</label>
                        <textarea name="case_description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label>Severity</label>
                        <select name="severity" class="form-control">
                            <option value="Medium">Medium</option>
                            <option value="Low">Low</option>
                            <option value="High">High</option>
                            <option value="Critical">Critical</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Assign</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function verifyUser(userId, status) {
    if (confirm('Are you sure you want to ' + status.toLowerCase() + ' this user?')) {
        document.getElementById('verifyUserId').value = userId;
        document.getElementById('verifyStatus').value = status;
        document.getElementById('verifyForm').submit();
    }
}

function assignToNGO(userId) {
    document.getElementById('assignUserId').value = userId;
    new bootstrap.Modal(document.getElementById('assignNGOModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?>