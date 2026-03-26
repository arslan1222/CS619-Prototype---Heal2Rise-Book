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

// Get team members
$team_sql = "SELECT * FROM team_members WHERE ngo_id = :ngo_id ORDER BY status, full_name";
$team_stmt = $db->prepare($team_sql);
$team_stmt->execute(['ngo_id' => $ngo_id]);
$team_members = $team_stmt->fetchAll(PDO::FETCH_ASSOC);

// Count active vs inactive
$active_count = 0;
$inactive_count = 0;
foreach ($team_members as $member) {
    if ($member['status'] === 'Active') {
        $active_count++;
    } else {
        $inactive_count++;
    }
}
?>

<?php 
$page_title = "Team Members - " . htmlspecialchars($ngo['ngo_name']);
include '../includes/header.php'; 
?>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3><i class="fas fa-users"></i> Team Members</h3>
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
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <h6 class="text-muted">Total Members</h6>
                <h3 class="text-primary"><?php echo count($team_members); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <h6 class="text-muted">Active</h6>
                <h3 class="text-success"><?php echo $active_count; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <h6 class="text-muted">Inactive</h6>
                <h3 class="text-secondary"><?php echo $inactive_count; ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Team Members List</h5>
        <small class="text-muted">Showing <?php echo count($team_members); ?> members</small>
    </div>
    
    <div class="card-body">
        <?php if (empty($team_members)): ?>
            <div class="alert alert-info text-center py-5">
                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                <h5>No Team Members Found</h5>
                <p class="text-muted">This NGO doesn't have any team members yet.</p>
                <button class="btn btn-primary mt-2" data-bs-toggle="modal" data-bs-target="#addTeamMember">
                    <i class="fas fa-plus"></i> Add First Team Member
                </button>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Designation</th>
                            <th>Specialization</th>
                            <th>Contact</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($team_members as $index => $member): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($member['full_name']); ?></strong>
                                    <?php if ($member['email']): ?>
                                        <br>
                                        <small class="text-muted"><?php echo htmlspecialchars($member['email']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($member['designation']); ?></td>
                                <td><?php echo htmlspecialchars($member['specialization']); ?></td>
                                <td>
                                    <?php if ($member['contact']): ?>
                                        <?php echo htmlspecialchars($member['contact']); ?>
                                    <?php else: ?>
                                        <span class="text-muted">Not provided</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $member['status'] === 'Active' ? 'success' : 'secondary'; ?>">
                                        <?php echo $member['status']; ?>
                                    </span>
                                </td>
                            
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>


<script>
function updateMemberStatus(memberId, status) {
    const actionText = status === 'Active' ? 'activate' : 'deactivate';
    
    if (confirm(`Are you sure you want to ${actionText} this team member?`)) {
        document.getElementById('updateMemberId').value = memberId;
        document.getElementById('updateStatus').value = status;
        document.getElementById('updateStatusForm').submit();
    }
}

function deleteMember(memberId) {
    if (confirm('Are you sure you want to delete this team member?\n\nThis action cannot be undone!')) {
        document.getElementById('deleteMemberId').value = memberId;
        document.getElementById('deleteMemberForm').submit();
    }
}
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
</style>

<?php include '../includes/footer.php'; ?>