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
$sql = "SELECT n.*, a.full_name as verified_by_admin_name 
        FROM ngos n 
        LEFT JOIN admins a ON n.verified_by_admin = a.id
        WHERE n.id = :id";
$stmt = $db->prepare($sql);
$stmt->execute(['id' => $ngo_id]);
$ngo = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ngo) {
    header("Location: ngos.php");
    exit();
}
?>

<?php 
$page_title = "View NGO - " . htmlspecialchars($ngo['ngo_name']);
include '../includes/header.php'; 
?>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3><i class="fas fa-hands-helping"></i> NGO Details</h3>
                        <p class="mb-0"><?php echo htmlspecialchars($ngo['ngo_name']); ?></p>
                    </div>
                    <div>
                        <a href="ngos.php" class="btn btn-light">
                            <i class="fas fa-arrow-left"></i> Back to List
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">NGO Information</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6>Basic Information</h6>
                        <div class="mb-3">
                            <label class="form-label text-muted">NGO Name</label>
                            <p class="form-control-plaintext"><?php echo htmlspecialchars($ngo['ngo_name']); ?></p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Registration Number</label>
                            <p class="form-control-plaintext"><?php echo htmlspecialchars($ngo['registration_no']); ?></p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Email</label>
                            <p class="form-control-plaintext"><?php echo htmlspecialchars($ngo['email']); ?></p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Contact Person</label>
                            <p class="form-control-plaintext"><?php echo htmlspecialchars($ngo['contact_person']); ?></p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Contact Number</label>
                            <p class="form-control-plaintext"><?php echo htmlspecialchars($ngo['contact_number']); ?></p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Specialization</label>
                            <p class="form-control-plaintext">
                                <span class="badge bg-info"><?php echo $ngo['specialization']; ?></span>
                            </p>
                        </div>
                        <?php if ($ngo['website']): ?>
                        <div class="mb-3">
                            <label class="form-label text-muted">Website</label>
                            <p class="form-control-plaintext">
                                <a href="<?php echo htmlspecialchars($ngo['website']); ?>" target="_blank">
                                    <?php echo htmlspecialchars($ngo['website']); ?>
                                </a>
                            </p>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="col-md-6">
                        <h6>Status Information</h6>
                        <div class="mb-3">
                            <label class="form-label text-muted">Status</label>
                            <p class="form-control-plaintext">
                                <span class="badge bg-<?php 
                                    echo $ngo['status'] === 'Verified' ? 'success' :
                                        ($ngo['status'] === 'Active' ? 'info' :
                                        ($ngo['status'] === 'Pending' ? 'warning' : 'secondary'));
                                ?>">
                                    <?php echo $ngo['status']; ?>
                                </span>
                            </p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Registration Date</label>
                            <p class="form-control-plaintext">
                                <?php echo date('d M Y H:i', strtotime($ngo['registration_date'])); ?>
                            </p>
                        </div>
                        <?php if ($ngo['verified_by_admin_name']): ?>
                        <div class="mb-3">
                            <label class="form-label text-muted">Verified By</label>
                            <p class="form-control-plaintext"><?php echo htmlspecialchars($ngo['verified_by_admin_name']); ?></p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Verification Date</label>
                            <p class="form-control-plaintext">
                                <?php echo date('d M Y H:i', strtotime($ngo['verification_date'])); ?>
                            </p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="row mt-3">
                    <div class="col-md-12">
                        <h6>Address</h6>
                        <div class="border p-3 rounded bg-light">
                            <?php echo nl2br(htmlspecialchars($ngo['address'])); ?>
                        </div>
                    </div>
                </div>
                
                <?php if (!empty($ngo['description'])): ?>
                <div class="row mt-3">
                    <div class="col-md-12">
                        <h6>Description</h6>
                        <div class="border p-3 rounded">
                            <?php echo nl2br(htmlspecialchars($ngo['description'])); ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <div class="card-footer">
                <div class="d-flex justify-content-between">
                    <a href="edit_ngo.php?id=<?php echo $ngo['id']; ?>" class="btn btn-primary">
                        <i class="fas fa-edit"></i> Edit NGO
                    </a>
                    <div class="btn-group">
                        <a href="ngo_team_members.php?id=<?php echo $ngo['id']; ?>" class="btn btn-info">
                            <i class="fas fa-users"></i> Team Members
                        </a>
                        <a href="ngo_cases.php?id=<?php echo $ngo['id']; ?>" class="btn btn-warning">
                            <i class="fas fa-folder-open"></i> View Cases
                        </a>
                        <a href="ngos.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Close
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <!-- Quick Actions -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="edit_ngo.php?id=<?php echo $ngo['id']; ?>" class="btn btn-outline-primary">
                        <i class="fas fa-edit"></i> Edit NGO Details
                    </a>
                    <a href="ngo_team_members.php?id=<?php echo $ngo['id']; ?>" class="btn btn-outline-info">
                        <i class="fas fa-users"></i> Manage Team Members
                    </a>
                    <a href="ngo_cases.php?id=<?php echo $ngo['id']; ?>" class="btn btn-outline-warning">
                        <i class="fas fa-folder-open"></i> View NGO Cases
                    </a>
                    <?php if ($ngo['status'] === 'Pending'): ?>
                    <button class="btn btn-outline-success" onclick="verifyNGO(<?php echo $ngo['id']; ?>, 'Verified')">
                        <i class="fas fa-check"></i> Verify NGO
                    </button>
                    <button class="btn btn-outline-danger" onclick="verifyNGO(<?php echo $ngo['id']; ?>, 'Rejected')">
                        <i class="fas fa-times"></i> Reject NGO
                    </button>
                    <?php elseif ($ngo['status'] === 'Verified'): ?>
                    <button class="btn btn-outline-info" onclick="verifyNGO(<?php echo $ngo['id']; ?>, 'Active')">
                        <i class="fas fa-play"></i> Activate NGO
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Status Information -->
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">Status Information</h6>
            </div>
            <div class="card-body">
                <div class="text-center">
                    <div class="mb-3">
                        <span class="badge bg-<?php 
                            echo $ngo['status'] === 'Verified' ? 'success' :
                                ($ngo['status'] === 'Active' ? 'info' :
                                ($ngo['status'] === 'Pending' ? 'warning' : 'secondary'));
                        ?> p-3 fs-5">
                            <?php echo $ngo['status']; ?>
                        </span>
                    </div>
                    <p class="mb-1"><strong>Registered:</strong> <?php echo date('d M Y', strtotime($ngo['registration_date'])); ?></p>
                    <?php if ($ngo['verified_by_admin_name']): ?>
                    <p class="mb-1"><strong>Verified By:</strong> <?php echo htmlspecialchars($ngo['verified_by_admin_name']); ?></p>
                    <p class="mb-0"><strong>Verified On:</strong> <?php echo date('d M Y', strtotime($ngo['verification_date'])); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Verify Form -->
<form id="verifyForm" method="POST" action="ngos.php" style="display: none;">
    <input type="hidden" name="ngo_id" id="verifyNGOId">
    <input type="hidden" name="status" id="verifyStatus">
    <input type="hidden" name="verify_ngo" value="1">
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
</script>

<style>
.form-control-plaintext {
    padding: 0;
    margin-bottom: 0.5rem;
    line-height: 1.5;
}

.form-label {
    font-weight: 500;
    margin-bottom: 0.25rem;
}

.card {
    border: none;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

.btn-group .btn {
    margin-right: 5px;
}

.btn-group .btn:last-child {
    margin-right: 0;
}
</style>

<?php include '../includes/footer.php'; ?>