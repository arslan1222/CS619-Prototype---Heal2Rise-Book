<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireUser();

$user_id = $_SESSION['user_id'];
$database = new Database();
$db = $database->getConnection();

// Get all user cases
$sql = "SELECT c.*, n.ngo_name, n.specialization as ngo_specialization,
               tm.full_name as team_member_name, tm.designation as team_member_designation,
               tm.contact as team_member_contact, tm.email as team_member_email
        FROM cases c
        LEFT JOIN ngos n ON c.ngo_id = n.id
        LEFT JOIN team_members tm ON c.assigned_team_member_id = tm.id
        WHERE c.user_id = :user_id
        ORDER BY c.assigned_date DESC";
$stmt = $db->prepare($sql);
$stmt->execute(['user_id' => $user_id]);
$cases = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php 
$page_title = "My Cases - Heal2Rise Book";
include '../includes/header.php'; 
?>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card bg-custom text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3><i class="fas fa-heart"></i> My Cases & Support</h3>
                        <p class="mb-0">View your cases and connect with your support team</p>
                    </div>
                    <div>
                        <span class="badge bg-light text-custom fs-6 p-2">
                            Total Cases: <?php echo count($cases); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (empty($cases)): ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="fas fa-folder-open fa-4x text-muted mb-3"></i>
            <h4>No Cases Found</h4>
            <p class="text-muted">You don't have any assigned cases yet.</p>
            <p>Once the admin assigns you to an NGO, your cases will appear here.</p>
            <a href="dashboard.php" class="btn btn-primary mt-3">
                <i class="fas fa-tachometer-alt"></i> Go to Dashboard
            </a>
        </div>
    </div>
<?php else: ?>
    <div class="row">
        <div class="col-md-8">
            <!-- Cases List -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">My Support Cases</h5>
                </div>
                <div class="card-body">
                    <div class="accordion" id="casesAccordion">
                        <?php foreach ($cases as $index => $case): ?>
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="heading<?php echo $case['id']; ?>">
                                    <button class="accordion-button <?php echo $index > 0 ? 'collapsed' : ''; ?>" 
                                            type="button" data-bs-toggle="collapse" 
                                            data-bs-target="#collapse<?php echo $case['id']; ?>" 
                                            aria-expanded="<?php echo $index === 0 ? 'true' : 'false'; ?>" 
                                            aria-controls="collapse<?php echo $case['id']; ?>">
                                        <div class="d-flex justify-content-between align-items-center w-100">
                                            <div>
                                                <span class="fw-bold"><?php echo htmlspecialchars($case['case_title']); ?></span>
                                                <small class="text-muted ms-2">#<?php echo $case['id']; ?></small>
                                            </div>
                                            <div>
                                                <span class="badge bg-<?php 
                                                    echo $case['status'] === 'Open' ? 'primary' :
                                                        ($case['status'] === 'In Progress' ? 'warning' :
                                                        ($case['status'] === 'Resolved' ? 'success' : 'info'));
                                                ?> me-2">
                                                    <?php echo $case['status']; ?>
                                                </span>
                                                <span class="badge bg-<?php 
                                                    echo $case['severity'] === 'Critical' ? 'danger' :
                                                        ($case['severity'] === 'High' ? 'warning' :
                                                        ($case['severity'] === 'Medium' ? 'info' : 'secondary'));
                                                ?>">
                                                    <?php echo $case['severity']; ?>
                                                </span>
                                            </div>
                                        </div>
                                    </button>
                                </h2>
                                <div id="collapse<?php echo $case['id']; ?>" 
                                     class="accordion-collapse collapse <?php echo $index === 0 ? 'show' : ''; ?>" 
                                     aria-labelledby="heading<?php echo $case['id']; ?>" 
                                     data-bs-parent="#casesAccordion">
                                    <div class="accordion-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <h6>Case Details</h6>
                                                <p><strong>Description:</strong><br>
                                                    <?php echo nl2br(htmlspecialchars($case['case_description'])); ?>
                                                </p>
                                                <p><strong>Assigned Date:</strong> 
                                                    <?php echo date('d M Y', strtotime($case['assigned_date'])); ?>
                                                </p>
                                                <?php if ($case['resolution_date']): ?>
                                                    <p><strong>Resolution Date:</strong> 
                                                        <?php echo date('d M Y', strtotime($case['resolution_date'])); ?>
                                                    </p>
                                                <?php endif; ?>
                                                <?php if (!empty($case['notes'])): ?>
                                                    <p><strong>Notes:</strong><br>
                                                        <?php echo nl2br(htmlspecialchars($case['notes'])); ?>
                                                    </p>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <h6>Support Team</h6>
                                                <p><strong>NGO:</strong> <?php echo htmlspecialchars($case['ngo_name']); ?></p>
                                                <p><strong>NGO Specialization:</strong> <?php echo $case['ngo_specialization']; ?></p>
                                                
                                                <?php if ($case['team_member_name']): ?>
                                                    <div class="card mt-3">
                                                        <div class="card-body">
                                                            <h6>Assigned Team Member</h6>
                                                            <p><strong>Name:</strong> <?php echo htmlspecialchars($case['team_member_name']); ?></p>
                                                            <p><strong>Designation:</strong> <?php echo $case['team_member_designation']; ?></p>
                                                            <?php if ($case['team_member_contact']): ?>
                                                                <p><strong>Contact:</strong> <?php echo htmlspecialchars($case['team_member_contact']); ?></p>
                                                            <?php endif; ?>
                                                            <?php if ($case['team_member_email']): ?>
                                                                <p><strong>Email:</strong> 
                                                                    <a href="mailto:<?php echo htmlspecialchars($case['team_member_email']); ?>">
                                                                        <?php echo htmlspecialchars($case['team_member_email']); ?>
                                                                    </a>
                                                                </p>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="alert alert-info mt-3">
                                                        <i class="fas fa-info-circle"></i> 
                                                        Team member not assigned yet. Your NGO will assign one soon.
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <!-- Case Statistics -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Case Statistics</h5>
                </div>
                <div class="card-body">
                    <?php
                    $status_counts = [];
                    $severity_counts = [];
                    
                    foreach ($cases as $case) {
                        $status_counts[$case['status']] = ($status_counts[$case['status']] ?? 0) + 1;
                        $severity_counts[$case['severity']] = ($severity_counts[$case['severity']] ?? 0) + 1;
                    }
                    ?>
                    
                    <h6>By Status</h6>
                    <?php foreach ($status_counts as $status => $count): ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span><?php echo $status; ?></span>
                            <span class="badge bg-<?php 
                                echo $status === 'Open' ? 'primary' :
                                    ($status === 'In Progress' ? 'warning' :
                                    ($status === 'Resolved' ? 'success' : 'info'));
                            ?>"><?php echo $count; ?></span>
                        </div>
                    <?php endforeach; ?>
                    
                    <hr>
                    
                    <h6>By Severity</h6>
                    <?php foreach ($severity_counts as $severity => $count): ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span><?php echo $severity; ?></span>
                            <span class="badge bg-<?php 
                                echo $severity === 'Critical' ? 'danger' :
                                    ($severity === 'High' ? 'warning' :
                                    ($severity === 'Medium' ? 'info' : 'secondary'));
                            ?>"><?php echo $count; ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<style>
.accordion-button:not(.collapsed) {
    background-color: rgba(74, 111, 165, 0.1);
    color: #4a6fa5;
}

.accordion-button:focus {
    box-shadow: none;
    border-color: rgba(74, 111, 165, 0.25);
}

.progress {
    border-radius: 5px;
}

.progress-bar {
    border-radius: 5px;
}
</style>

<script>
// Initialize tooltips
var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
    return new bootstrap.Tooltip(tooltipTriggerEl)
});
</script>

<?php include '../includes/footer.php'; ?>