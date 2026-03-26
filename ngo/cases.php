<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireNGO();

$ngo_id = $_SESSION['ngo_id'];
$db = (new Database())->getConnection();

/* =========================
   ASSIGN TEAM MEMBER
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_team_member'])) {

    $stmt = $db->prepare("
        UPDATE cases 
        SET assigned_team_member_id = :team_member_id 
        WHERE id = :case_id AND ngo_id = :ngo_id
    ");

    if ($stmt->execute([
        'team_member_id' => $_POST['team_member_id'],
        'case_id'        => $_POST['case_id'],
        'ngo_id'         => $ngo_id
    ])) {
        $_SESSION['success_message'] = 'Team member assigned successfully.';
    } else {
        $_SESSION['error_message'] = 'Failed to assign team member.';
    }

    header('Location: cases.php');
    exit;
}

/* =========================
   FLASH MESSAGES
========================= */
$message = '';
if (!empty($_SESSION['success_message'])) {
    $message .= '
        <div class="alert alert-success alert-dismissible fade show">
            ' . $_SESSION['success_message'] . '
            <button class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    unset($_SESSION['success_message']);
}

if (!empty($_SESSION['error_message'])) {
    $message .= '
        <div class="alert alert-danger alert-dismissible fade show">
            ' . $_SESSION['error_message'] . '
            <button class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    unset($_SESSION['error_message']);
}

/* =========================
   FETCH CASES
========================= */
$stmt = $db->prepare("
    SELECT c.*, 
           u.full_name AS user_name, 
           u.email AS user_email, 
           u.issue_type,
           tm.full_name AS team_member_name, 
           tm.designation AS team_member_designation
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
        c.assigned_date DESC
");
$stmt->execute(['ngo_id' => $ngo_id]);
$cases = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================
   FETCH TEAM MEMBERS
========================= */
$stmt = $db->prepare("
    SELECT * 
    FROM team_members 
    WHERE ngo_id = :ngo_id AND status = 'Active'
    ORDER BY full_name
");
$stmt->execute(['ngo_id' => $ngo_id]);
$team_members = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid py-4">

<div class="card shadow-sm border-0">
    <div class="card-header bg-white border-bottom">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h4 class="mb-1">Case Management</h4>
                <small class="text-muted">Assign NGO team members to cases</small>
            </div>

            <ul class="nav nav-pills">
                <li class="nav-item">
                    <button class="nav-link active" onclick="filterCases('all', this)">All</button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" onclick="filterCases('Open', this)">Open</button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" onclick="filterCases('In Progress', this)">In Progress</button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" onclick="filterCases('Resolved', this)">Resolved</button>
                </li>
            </ul>
        </div>
    </div>

    <div class="card-body">
        <?= $message ?>

        <?php if (empty($cases)): ?>
            <div class="alert alert-info mb-0">No cases found.</div>
        <?php else: ?>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>User</th>
                        <th>Issue</th>
                        <th>Case Title</th>
                        <th>Assigned To</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($cases as $case): ?>
                    <tr class="case-row" data-status="<?= $case['status'] ?>">
                        <td class="fw-semibold">#<?= $case['id'] ?></td>

                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($case['user_name']) ?></div>
                            <small class="text-muted"><?= htmlspecialchars($case['user_email']) ?></small>
                        </td>

                        <td>
                            <span class="badge bg-info-subtle text-info">
                                <?= htmlspecialchars($case['issue_type']) ?>
                            </span>
                        </td>

                        <td><?= htmlspecialchars($case['case_title']) ?></td>

                        <td>
                            <?php if ($case['team_member_name']): ?>
                                <div class="fw-semibold">
                                    <?= htmlspecialchars($case['team_member_name']) ?>
                                </div>
                                <small class="text-muted">
                                    <?= htmlspecialchars($case['team_member_designation']) ?>
                                </small>
                            <?php else: ?>
                                <span class="badge bg-warning-subtle text-warning">
                                    Unassigned
                                </span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <span class="badge rounded-pill bg-<?=
                                $case['status'] === 'Open' ? 'primary' :
                                ($case['status'] === 'In Progress' ? 'warning' :
                                ($case['status'] === 'Resolved' ? 'success' : 'secondary'))
                            ?>">
                                <?= $case['status'] ?>
                            </span>
                        </td>

                        <td><?= date('d M Y', strtotime($case['assigned_date'])) ?></td>

                        <td class="text-end">
                            <div class="dropdown">
                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle"
                                        data-bs-toggle="dropdown">
                                    Actions
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <a class="dropdown-item"
                                           href="#"
                                           data-bs-toggle="modal"
                                           data-bs-target="#assignTeamModal"
                                           onclick="openAssignModal(<?= $case['id'] ?>)">
                                            Assign Team Member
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
</div>

<div class="modal fade" id="assignTeamModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="cases.php" class="modal-content">
            <input type="hidden" name="case_id" id="modalCaseId">

            <div class="modal-header">
                <h5 class="modal-title">Assign Team Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Select Team Member</label>
                    <select name="team_member_id" class="form-select" required>
                        <option value="">Select Team Member</option>
                        <?php foreach ($team_members as $member): ?>
                            <option value="<?= $member['id'] ?>">
                                <?= htmlspecialchars($member['full_name']) ?> — <?= htmlspecialchars($member['designation']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    Cancel
                </button>
                <button type="submit" name="assign_team_member" class="btn btn-primary">
                    Assign
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function filterCases(status, el) {
    document.querySelectorAll('.nav-link').forEach(btn => btn.classList.remove('active'));
    el.classList.add('active');

    document.querySelectorAll('.case-row').forEach(row => {
        row.style.display = (status === 'all' || row.dataset.status === status) ? '' : 'none';
    });
}

function openAssignModal(caseId) {
    document.getElementById('modalCaseId').value = caseId;
}
</script>

<style>
.nav-pills .nav-link {
    border-radius: 50px;
}
.table th, .table td {
    vertical-align: middle;
}
.badge {
    font-weight: 500;
}
</style>

<?php include '../includes/footer.php'; ?>
