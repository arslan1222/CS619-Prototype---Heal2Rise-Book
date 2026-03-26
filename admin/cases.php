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

// Handle POST requests with session messages
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['verify_user'])) {
        $user_id = $_POST['user_id'];
        $status = $_POST['status'];
        
        $sql = "UPDATE users SET status = :status WHERE id = :id";
        $stmt = $db->prepare($sql);
        if ($stmt->execute(['status' => $status, 'id' => $user_id])) {
            $_SESSION['success_message'] = "User status updated successfully!";
        }
    }
    
    // Redirect to avoid form resubmission
    header("Location: users.php" . ($status_filter ? "?status=" . $status_filter : ""));
    exit();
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

<?php 
$page_title = "User Management - Heal2Rise Book";
include '../includes/header.php'; 
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="mb-0">User Management</h4>
        <div class="btn-group">
            <a href="?status=Pending" class="btn btn-<?php echo $status_filter === 'Pending' ? 'warning' : 'outline-warning'; ?> btn-sm">
                Pending
            </a>
            <a href="?status=Active" class="btn btn-<?php echo $status_filter === 'Active' ? 'success' : 'outline-success'; ?> btn-sm">
                Active
            </a>
            <a href="?status=Verified" class="btn btn-<?php echo $status_filter === 'Verified' ? 'primary' : 'outline-primary'; ?> btn-sm">
                Verified
            </a>
            <a href="users.php" class="btn btn-<?php echo !$status_filter ? 'secondary' : 'outline-secondary'; ?> btn-sm">
                All
            </a>
        </div>
    </div>
    
    <div class="card-body">
        <?php echo $message; ?>
        
        <?php if (empty($users)): ?>
            <div class="alert alert-info text-center py-5">
                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                <h5>No Users Found</h5>
                <p class="text-muted">
                    <?php echo $status_filter ? "No users with status '$status_filter'" : "No users registered yet."; ?>
                </p>
            </div>
        <?php else: ?>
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
                                        <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle" 
                                                data-bs-toggle="dropdown">
                                            Actions
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li>
                                                <a class="dropdown-item" href="#" data-bs-toggle="modal" 
                                                   data-bs-target="#viewModal<?php echo $user['id']; ?>">
                                                    <i class="fas fa-eye"></i> View Details
                                                </a>
                                            </li>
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
        <?php endif; ?>
    </div>
</div>

<!-- User Details Modal (Single modal loaded dynamically) -->
<div class="modal fade" id="userDetailsModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">User Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="userDetailsContent">
                <!-- Content will be loaded here via JavaScript -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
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
<div class="modal fade" id="assignNGOModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Assign NGO to User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="cases.php?action=assign">
                <div class="modal-body">
                    <input type="hidden" name="user_id" id="assignUserId">
                    <div class="mb-3">
                        <label class="form-label">Select NGO</label>
                        <select name="ngo_id" class="form-select" required>
                            <option value="">Select NGO</option>
                            <?php
                            $ngo_sql = "SELECT * FROM ngos WHERE status = 'Verified' ORDER BY ngo_name";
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
                        <label class="form-label">Case Title</label>
                        <input type="text" name="case_title" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Case Description</label>
                        <textarea name="case_description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Severity</label>
                        <select name="severity" class="form-select">
                            <option value="Medium">Medium</option>
                            <option value="Low">Low</option>
                            <option value="High">High</option>
                            <option value="Critical">Critical</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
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
    const assignModal = new bootstrap.Modal(document.getElementById('assignNGOModal'));
    assignModal.show();
}

// Load user details via AJAX when modal is about to show
document.addEventListener('DOMContentLoaded', function() {
    // Store user data in JavaScript array for quick access
    const users = <?php echo json_encode($users); ?>;
    
    // Add click event listeners to all "View Details" links
    document.addEventListener('click', function(event) {
        if (event.target.matches('[data-bs-target^="#viewModal"]') || 
            event.target.closest('[data-bs-target^="#viewModal"]')) {
            event.preventDefault();
            
            // Extract user ID from the data-bs-target attribute
            const target = event.target.closest('[data-bs-target]') || event.target;
            const modalTarget = target.getAttribute('data-bs-target');
            const userId = modalTarget.replace('#viewModal', '');
            
            // Find the user in our users array
            const user = users.find(u => u.id == userId);
            
            if (user) {
                // Populate the modal with user details
                const modalContent = document.getElementById('userDetailsContent');
                modalContent.innerHTML = `
                    <div class="user-details">
                        <p><strong>Name:</strong> ${escapeHtml(user.full_name)}</p>
                        <p><strong>Email:</strong> ${escapeHtml(user.email)}</p>
                        <p><strong>Username:</strong> ${escapeHtml(user.username)}</p>
                        <p><strong>Age:</strong> ${user.age || 'Not specified'}</p>
                        <p><strong>Gender:</strong> ${user.gender || 'Not specified'}</p>
                        <p><strong>Contact:</strong> ${escapeHtml(user.contact) || 'Not specified'}</p>
                        <p><strong>Issue Type:</strong> ${user.issue_type}</p>
                        <p><strong>Issue Description:</strong></p>
                        <div class="border p-2 rounded bg-light mb-2">
                            ${escapeHtml(user.issue_description || 'No description provided').replace(/\n/g, '<br>')}
                        </div>
                        <p><strong>Registration Date:</strong> ${formatDate(user.registration_date)}</p>
                        <p><strong>Last Login:</strong> ${user.last_login ? formatDate(user.last_login) : 'Never'}</p>
                        <p><strong>Status:</strong> 
                            <span class="badge bg-${getStatusBadgeColor(user.status)}">
                                ${user.status}
                            </span>
                        </p>
                    </div>
                `;
                
                // Show the modal
                const userModal = new bootstrap.Modal(document.getElementById('userDetailsModal'));
                userModal.show();
            }
        }
    });
    
    // Helper function to escape HTML
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    // Helper function to format date
    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }
    
    // Helper function to get status badge color
    function getStatusBadgeColor(status) {
        switch(status) {
            case 'Active': return 'success';
            case 'Pending': return 'warning';
            case 'Verified': return 'primary';
            default: return 'secondary';
        }
    }
    
    // Auto-dismiss alerts after 5 seconds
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
/* Modal styling */
.modal {
    overflow-y: auto;
}

.modal-dialog {
    margin: 1.75rem auto;
    max-width: 500px;
}

/* Table styling */
.table th {
    font-weight: 600;
    background-color: #f8f9fa;
}

.badge {
    font-size: 0.85em;
    padding: 5px 10px;
}

/* User details styling */
.user-details p {
    margin-bottom: 0.5rem;
}

.user-details strong {
    min-width: 150px;
    display: inline-block;
    color: #555;
}

/* Dropdown menu */
.dropdown-menu {
    min-width: 200px;
    z-index: 1060;
}

/* Button group */
.btn-group .btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
}

/* Alert animations */
.alert {
    border: none;
    border-radius: 5px;
    animation: slideIn 0.3s ease-out;
}

@keyframes slideIn {
    from {
        transform: translateY(-20px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}
</style>

<?php include '../includes/footer.php'; ?>