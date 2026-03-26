<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireNGO();

$ngo_id = $_SESSION['ngo_id'];
$database = new Database();
$db = $database->getConnection();

// Get NGO info
$ngo_sql = "SELECT * FROM ngos WHERE id = :id";
$ngo_stmt = $db->prepare($ngo_sql);
$ngo_stmt->execute(['id' => $ngo_id]);
$ngo = $ngo_stmt->fetch(PDO::FETCH_ASSOC);

// Get statistics
$stats_sql = "SELECT status, COUNT(*) as count FROM cases WHERE ngo_id = :ngo_id GROUP BY status";
$stats_stmt = $db->prepare($stats_sql);
$stats_stmt->execute(['ngo_id' => $ngo_id]);
$case_stats = $stats_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get team members
$team_sql = "SELECT * FROM team_members WHERE ngo_id = :ngo_id AND status = 'Active'";
$team_stmt = $db->prepare($team_sql);
$team_stmt->execute(['ngo_id' => $ngo_id]);
$team_members = $team_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent cases
$cases_sql = "SELECT c.*, u.full_name as user_name, tm.full_name as team_member_name 
              FROM cases c 
              LEFT JOIN users u ON c.user_id = u.id 
              LEFT JOIN team_members tm ON c.assigned_team_member_id = tm.id 
              WHERE c.ngo_id = :ngo_id 
              ORDER BY c.assigned_date DESC LIMIT 5";
$cases_stmt = $db->prepare($cases_sql);
$cases_stmt->execute(['ngo_id' => $ngo_id]);
$recent_cases = $cases_stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare stats array
$stats = [
    'Open' => 0,
    'In Progress' => 0,
    'Resolved' => 0,
    'Closed' => 0
];
foreach ($case_stats as $stat) {
    $stats[$stat['status']] = $stat['count'];
}
?>

<?php include '../includes/header.php'; ?>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card bg-custom text-white">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <h3><?php echo htmlspecialchars($ngo['ngo_name']); ?></h3>
                        <p class="mb-0">Specialization: <?php echo $ngo['specialization']; ?></p>
                        <p class="mb-0">Status: <span class="badge bg-success"><?php echo $ngo['status']; ?></span></p>
                    </div>
                    <div class="col-md-4 text-end">
                        <i class="fas fa-hands-helping fa-5x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h6>Open Cases</h6>
                <h2 class="text-custom"><?php echo $stats['Open']; ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h6>In Progress</h6>
                <h2 class="text-custom"><?php echo $stats['In Progress']; ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h6>Resolved</h6>
                <h2 class="text-custom"><?php echo $stats['Resolved']; ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h6>Team Members</h6>
                <h2 class="text-custom"><?php echo count($team_members); ?></h2>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recent Cases</h5>
                <a href="cases.php" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="card-body">
                <?php if (empty($recent_cases)): ?>
                    <div class="alert alert-info">No cases assigned yet.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Case</th>
                                    <th>User</th>
                                    <th>Assigned To</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_cases as $case): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($case['case_title']); ?></strong><br>
                                            <small class="text-muted"><?php echo date('d M Y', strtotime($case['assigned_date'])); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($case['user_name']); ?></td>
                                        <td><?php echo $case['team_member_name'] ?: 'Not assigned'; ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $case['status'] === 'Open' ? 'primary' : 
                                                    ($case['status'] === 'In Progress' ? 'warning' : 
                                                    ($case['status'] === 'Resolved' ? 'success' : 'secondary'));
                                            ?>">
                                                <?php echo $case['status']; ?>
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
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Team Members</h5>
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addTeamModal">
                    <i class="fas fa-plus"></i> Add Member
                </button>
            </div>
            <div class="card-body">
                <?php if (empty($team_members)): ?>
                    <div class="alert alert-info">No team members added yet.</div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($team_members as $member): ?>
                            <div class="col-md-6 mb-3">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-user-md fa-2x text-custom mb-2"></i>
                                        <h6><?php echo htmlspecialchars($member['full_name']); ?></h6>
                                        <small class="text-muted"><?php echo $member['designation']; ?></small><br>
                                        <small><?php echo $member['specialization']; ?></small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Add Team Member Modal -->
<div class="modal fade" id="addTeamModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Team Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="team_member_action.php">
                <div class="modal-body">
                    <input type="hidden" name="ngo_id" value="<?php echo $ngo_id; ?>">
                    <div class="mb-3">
                        <label>Full Name</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Designation</label>
                        <input type="text" name="designation" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label>Specialization</label>
                        <input type="text" name="specialization" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label>Contact</label>
                        <input type="text" name="contact" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_team_member" class="btn btn-primary">Add Member</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>