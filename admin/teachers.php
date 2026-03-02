<?php
/**
 * Admin - Teacher Management
 */
require_once '../includes/auth.php';
$auth->requireLogin('admin');

$pageTitle = 'Teacher Management';
$pageSubtitle = 'Manage all teachers';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];

    if ($action === 'add') {
        $firstName = sanitize($_POST['first_name']);
        $lastName = sanitize($_POST['last_name']);
        $email = sanitize($_POST['email']);
        $gender = sanitize($_POST['gender']);
        $phone = sanitize($_POST['phone']);
        $qualification = sanitize($_POST['qualification']);
        $specialization = sanitize($_POST['specialization']);
        $experience = (int)$_POST['experience_years'];
        $deptId = (int)$_POST['department_id'];
        $designation = sanitize($_POST['designation']);

        $exists = $db->count("SELECT COUNT(*) FROM users WHERE email = :e", ['e' => $email]);
        if ($exists) {
            echo json_encode(['success' => false, 'message' => 'Email already exists']);
            exit;
        }

        $username = 'prof.' . strtolower($lastName) . rand(10, 99);
        $count = $db->count("SELECT COUNT(*) FROM teachers") + 1;
        $empId = 'TCH' . str_pad($count, 3, '0', STR_PAD_LEFT);
        $password = password_hash('Teacher@123', PASSWORD_DEFAULT);

        try {
            $conn = $db->getConnection();
            $conn->beginTransaction();

            $userId = $db->insert(
                "INSERT INTO users (username, email, password, role, status) VALUES (:u, :e, :p, 'teacher', 'active')",
                ['u' => $username, 'e' => $email, 'p' => $password]
            );

            $db->insert(
                "INSERT INTO teachers (user_id, employee_id, first_name, last_name, gender, phone, qualification, specialization, experience_years, department_id, designation, joining_date) 
                 VALUES (:uid, :eid, :fn, :ln, :g, :ph, :q, :sp, :exp, :did, :des, CURDATE())",
                ['uid' => $userId, 'eid' => $empId, 'fn' => $firstName, 'ln' => $lastName,
                 'g' => $gender, 'ph' => $phone, 'q' => $qualification, 'sp' => $specialization,
                 'exp' => $experience, 'did' => $deptId, 'des' => $designation]
            );

            $conn->commit();
            echo json_encode(['success' => true, 'message' => "Teacher added! Username: $username | Password: Teacher@123"]);
        } catch (Exception $e) {
            $conn->rollBack();
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        exit;
    }

    if ($action === 'edit') {
        $id = (int)$_POST['teacher_id'];
        $db->execute(
            "UPDATE teachers SET first_name=:fn, last_name=:ln, phone=:ph, qualification=:q, 
             specialization=:sp, experience_years=:exp, department_id=:did, designation=:des WHERE id=:id",
            ['fn' => sanitize($_POST['first_name']), 'ln' => sanitize($_POST['last_name']),
             'ph' => sanitize($_POST['phone']), 'q' => sanitize($_POST['qualification']),
             'sp' => sanitize($_POST['specialization']), 'exp' => (int)$_POST['experience_years'],
             'did' => (int)$_POST['department_id'], 'des' => sanitize($_POST['designation']), 'id' => $id]
        );
        echo json_encode(['success' => true, 'message' => 'Teacher updated']);
        exit;
    }

    if ($action === 'delete') {
        $id = (int)$_POST['teacher_id'];
        $teacher = $db->selectOne("SELECT user_id FROM teachers WHERE id = :id", ['id' => $id]);
        if ($teacher) {
            $db->execute("DELETE FROM users WHERE id = :id", ['id' => $teacher['user_id']]);
            echo json_encode(['success' => true, 'message' => 'Teacher deleted']);
        }
        exit;
    }

    if ($action === 'get') {
        $id = (int)$_POST['teacher_id'];
        $teacher = $db->selectOne("SELECT t.*, u.email FROM teachers t JOIN users u ON t.user_id = u.id WHERE t.id = :id", ['id' => $id]);
        echo json_encode(['success' => true, 'data' => $teacher]);
        exit;
    }
}

$search = sanitize($_GET['search'] ?? '');
$deptFilter = (int)($_GET['dept'] ?? 0);

$where = "1=1";
$params = [];
if ($search) {
    $where .= " AND (t.first_name LIKE :s OR t.last_name LIKE :s OR t.employee_id LIKE :s)";
    $params['s'] = "%$search%";
}
if ($deptFilter) {
    $where .= " AND t.department_id = :d";
    $params['d'] = $deptFilter;
}

$teachers = $db->select(
    "SELECT t.*, u.email, u.status as user_status, d.name as dept_name, d.code as dept_code
     FROM teachers t JOIN users u ON t.user_id = u.id JOIN departments d ON t.department_id = d.id
     WHERE $where ORDER BY t.first_name", $params
);

$departments = $db->select("SELECT * FROM departments WHERE status = 'active' ORDER BY name");
require_once '../includes/header.php';
?>

<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="d-flex gap-3 align-center flex-wrap">
                        <div class="search-bar" style="flex:1; min-width:200px;">
                            <i class="fas fa-search"></i>
                            <input type="text" name="search" placeholder="Search teachers..." value="<?php echo sanitizeOutput($search); ?>">
                        </div>
                        <select name="dept" class="form-control" style="width: auto; min-width: 180px;">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?php echo $d['id']; ?>" <?php echo $deptFilter == $d['id'] ? 'selected' : ''; ?>><?php echo sanitizeOutput($d['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Filter</button>
                        <a href="teachers.php" class="btn btn-secondary btn-sm"><i class="fas fa-times"></i> Clear</a>
                        <button type="button" class="btn btn-success btn-sm" data-modal="addTeacherModal"><i class="fas fa-plus"></i> Add Teacher</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3>Teachers (<?php echo count($teachers); ?>)</h3></div>
                <div class="card-body" style="padding:0;">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr><th>Teacher</th><th>Employee ID</th><th>Department</th><th>Designation</th><th>Experience</th><th>Status</th><th>Actions</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($teachers)): ?>
                                    <tr><td colspan="7" class="text-center p-4 text-muted">No teachers found</td></tr>
                                <?php else: foreach ($teachers as $t): ?>
                                <tr id="teacher-row-<?php echo $t['id']; ?>">
                                    <td>
                                        <div class="d-flex align-center gap-2">
                                            <div class="avatar avatar-sm" style="background: linear-gradient(135deg, var(--success), var(--accent));">
                                                <?php echo strtoupper(substr($t['first_name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="fw-semibold" style="font-size:0.8125rem;"><?php echo sanitizeOutput($t['first_name'] . ' ' . $t['last_name']); ?></div>
                                                <div class="text-muted" style="font-size:0.7rem;"><?php echo sanitizeOutput($t['email']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><code><?php echo sanitizeOutput($t['employee_id']); ?></code></td>
                                    <td><span class="badge badge-primary"><?php echo sanitizeOutput($t['dept_code']); ?></span></td>
                                    <td><?php echo sanitizeOutput($t['designation']); ?></td>
                                    <td><?php echo $t['experience_years']; ?> yrs</td>
                                    <td><span class="badge badge-success">Active</span></td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <button class="btn btn-sm btn-info" onclick="editTeacher(<?php echo $t['id']; ?>)"><i class="fas fa-edit"></i></button>
                                            <button class="btn btn-sm btn-danger" onclick="deleteTeacher(<?php echo $t['id']; ?>)"><i class="fas fa-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Add Teacher Modal -->
<div class="modal-overlay" id="addTeacherModal">
    <div class="modal" style="max-width:650px;">
        <div class="modal-header">
            <h3><i class="fas fa-user-plus mr-2"></i> Add New Teacher</h3>
            <button class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form id="addTeacherForm">
            <div class="modal-body">
                <input type="hidden" name="action" value="add">
                <div class="grid-2">
                    <div class="form-group"><label>First Name *</label><input type="text" name="first_name" class="form-control" required></div>
                    <div class="form-group"><label>Last Name *</label><input type="text" name="last_name" class="form-control" required></div>
                    <div class="form-group"><label>Email *</label><input type="email" name="email" class="form-control" required></div>
                    <div class="form-group"><label>Gender *</label>
                        <select name="gender" class="form-control" required><option value="">Select</option><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select>
                    </div>
                    <div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control"></div>
                    <div class="form-group"><label>Department *</label>
                        <select name="department_id" class="form-control" required>
                            <option value="">Select</option>
                            <?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>"><?php echo sanitizeOutput($d['name']); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Designation</label><input type="text" name="designation" class="form-control" placeholder="e.g. Professor"></div>
                    <div class="form-group"><label>Qualification</label><input type="text" name="qualification" class="form-control" placeholder="e.g. Ph.D"></div>
                    <div class="form-group"><label>Specialization</label><input type="text" name="specialization" class="form-control"></div>
                    <div class="form-group"><label>Experience (Years)</label><input type="number" name="experience_years" class="form-control" value="0" min="0"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Teacher Modal -->
<div class="modal-overlay" id="editTeacherModal">
    <div class="modal" style="max-width:650px;">
        <div class="modal-header">
            <h3><i class="fas fa-edit mr-2"></i> Edit Teacher</h3>
            <button class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form id="editTeacherForm">
            <div class="modal-body">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="teacher_id" id="et_id">
                <div class="grid-2">
                    <div class="form-group"><label>First Name *</label><input type="text" name="first_name" id="et_fn" class="form-control" required></div>
                    <div class="form-group"><label>Last Name *</label><input type="text" name="last_name" id="et_ln" class="form-control" required></div>
                    <div class="form-group"><label>Phone</label><input type="text" name="phone" id="et_ph" class="form-control"></div>
                    <div class="form-group"><label>Department *</label>
                        <select name="department_id" id="et_dept" class="form-control" required>
                            <?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>"><?php echo sanitizeOutput($d['name']); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Designation</label><input type="text" name="designation" id="et_des" class="form-control"></div>
                    <div class="form-group"><label>Qualification</label><input type="text" name="qualification" id="et_q" class="form-control"></div>
                    <div class="form-group"><label>Specialization</label><input type="text" name="specialization" id="et_sp" class="form-control"></div>
                    <div class="form-group"><label>Experience (Years)</label><input type="number" name="experience_years" id="et_exp" class="form-control" min="0"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update</button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('addTeacherForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const result = await CMS.ajax('teachers.php', { body: new FormData(this) });
    if (result.success) { CMS.showToast(result.message, 'success'); setTimeout(() => location.reload(), 1500); }
    else CMS.showToast(result.message, 'danger');
});

async function editTeacher(id) {
    const fd = new FormData(); fd.append('action', 'get'); fd.append('teacher_id', id);
    const r = await CMS.ajax('teachers.php', { body: fd });
    if (r.success && r.data) {
        const d = r.data;
        document.getElementById('et_id').value = d.id;
        document.getElementById('et_fn').value = d.first_name;
        document.getElementById('et_ln').value = d.last_name;
        document.getElementById('et_ph').value = d.phone || '';
        document.getElementById('et_dept').value = d.department_id;
        document.getElementById('et_des').value = d.designation || '';
        document.getElementById('et_q').value = d.qualification || '';
        document.getElementById('et_sp').value = d.specialization || '';
        document.getElementById('et_exp').value = d.experience_years;
        CMS.openModal('editTeacherModal');
    }
}

document.getElementById('editTeacherForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const result = await CMS.ajax('teachers.php', { body: new FormData(this) });
    if (result.success) { CMS.showToast(result.message, 'success'); setTimeout(() => location.reload(), 1500); }
    else CMS.showToast(result.message, 'danger');
});

function deleteTeacher(id) {
    CMS.confirm('Delete this teacher?', async () => {
        const fd = new FormData(); fd.append('action', 'delete'); fd.append('teacher_id', id);
        const r = await CMS.ajax('teachers.php', { body: fd });
        if (r.success) { CMS.showToast(r.message, 'success'); document.getElementById('teacher-row-' + id)?.remove(); }
        else CMS.showToast(r.message, 'danger');
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>
