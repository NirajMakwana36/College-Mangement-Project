<?php
/**
 * Admin - Department Management
 */
require_once '../includes/auth.php';
$auth->requireLogin('admin');
$pageTitle = 'Department Management';
$pageSubtitle = 'Manage academic departments';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    
    if ($action === 'add') {
        $name = sanitize($_POST['name']);
        $code = strtoupper(sanitize($_POST['code']));
        $desc = sanitize($_POST['description']);
        $hod = sanitize($_POST['hod_name']);
        $exists = $db->count("SELECT COUNT(*) FROM departments WHERE code = :c", ['c' => $code]);
        if ($exists) { echo json_encode(['success' => false, 'message' => 'Department code already exists']); exit; }
        $db->insert("INSERT INTO departments (name, code, description, hod_name) VALUES (:n, :c, :d, :h)", ['n' => $name, 'c' => $code, 'd' => $desc, 'h' => $hod]);
        echo json_encode(['success' => true, 'message' => 'Department added']);
        exit;
    }
    if ($action === 'edit') {
        $id = (int)$_POST['dept_id'];
        $db->execute("UPDATE departments SET name=:n, code=:c, description=:d, hod_name=:h, status=:s WHERE id=:id",
            ['n' => sanitize($_POST['name']), 'c' => strtoupper(sanitize($_POST['code'])), 'd' => sanitize($_POST['description']),
             'h' => sanitize($_POST['hod_name']), 's' => sanitize($_POST['status']), 'id' => $id]);
        echo json_encode(['success' => true, 'message' => 'Department updated']);
        exit;
    }
    if ($action === 'delete') {
        $id = (int)$_POST['dept_id'];
        $studentCount = $db->count("SELECT COUNT(*) FROM students WHERE department_id = :d", ['d' => $id]);
        if ($studentCount > 0) { echo json_encode(['success' => false, 'message' => 'Cannot delete: department has students']); exit; }
        $db->execute("DELETE FROM departments WHERE id = :id", ['id' => $id]);
        echo json_encode(['success' => true, 'message' => 'Department deleted']);
        exit;
    }
    if ($action === 'get') {
        $dept = $db->selectOne("SELECT * FROM departments WHERE id = :id", ['id' => (int)$_POST['dept_id']]);
        echo json_encode(['success' => true, 'data' => $dept]);
        exit;
    }
}

$departments = $db->select(
    "SELECT d.*, COUNT(s.id) as student_count, COUNT(DISTINCT t.id) as teacher_count
     FROM departments d LEFT JOIN students s ON d.id = s.department_id LEFT JOIN teachers t ON d.id = t.department_id
     GROUP BY d.id ORDER BY d.name"
);

require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <div class="d-flex justify-between align-center mb-4">
                <h2>All Departments</h2>
                <button class="btn btn-success" data-modal="addDeptModal"><i class="fas fa-plus"></i> Add Department</button>
            </div>
            <div class="grid-3">
                <?php foreach ($departments as $d): ?>
                <div class="card" id="dept-card-<?php echo $d['id']; ?>">
                    <div class="card-body">
                        <div class="d-flex justify-between align-center mb-3">
                            <div class="stat-icon primary" style="width:42px;height:42px;"><i class="fas fa-building"></i></div>
                            <span class="badge badge-<?php echo $d['status'] === 'active' ? 'success' : 'danger'; ?>"><?php echo ucfirst($d['status']); ?></span>
                        </div>
                        <h3 style="font-size:1rem;" class="mb-1"><?php echo sanitizeOutput($d['name']); ?></h3>
                        <p class="text-muted mb-3" style="font-size:0.8rem;">Code: <?php echo sanitizeOutput($d['code']); ?></p>
                        <div class="d-flex gap-3 mb-3">
                            <div><span class="fw-bold text-primary"><?php echo $d['student_count']; ?></span> <span class="text-muted" style="font-size:0.75rem;">Students</span></div>
                            <div><span class="fw-bold text-success"><?php echo $d['teacher_count']; ?></span> <span class="text-muted" style="font-size:0.75rem;">Teachers</span></div>
                        </div>
                        <?php if ($d['hod_name']): ?>
                        <p style="font-size:0.8rem;" class="text-muted"><i class="fas fa-user-tie mr-2"></i>HOD: <?php echo sanitizeOutput($d['hod_name']); ?></p>
                        <?php endif; ?>
                        <div class="d-flex gap-2 mt-3">
                            <button class="btn btn-sm btn-info flex-1" onclick="editDept(<?php echo $d['id']; ?>)"><i class="fas fa-edit"></i> Edit</button>
                            <button class="btn btn-sm btn-danger" onclick="deleteDept(<?php echo $d['id']; ?>)"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
</div>

<div class="modal-overlay" id="addDeptModal">
    <div class="modal">
        <div class="modal-header"><h3><i class="fas fa-plus mr-2"></i> Add Department</h3><button class="modal-close"><i class="fas fa-times"></i></button></div>
        <form id="addDeptForm">
            <div class="modal-body">
                <input type="hidden" name="action" value="add">
                <div class="form-group"><label>Name *</label><input type="text" name="name" class="form-control" required></div>
                <div class="form-group"><label>Code *</label><input type="text" name="code" class="form-control" required placeholder="e.g. CSE" maxlength="20"></div>
                <div class="form-group"><label>HOD Name</label><input type="text" name="hod_name" class="form-control"></div>
                <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="3"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close>Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button></div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="editDeptModal">
    <div class="modal">
        <div class="modal-header"><h3><i class="fas fa-edit mr-2"></i> Edit Department</h3><button class="modal-close"><i class="fas fa-times"></i></button></div>
        <form id="editDeptForm">
            <div class="modal-body">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="dept_id" id="ed_id">
                <div class="form-group"><label>Name *</label><input type="text" name="name" id="ed_name" class="form-control" required></div>
                <div class="form-group"><label>Code *</label><input type="text" name="code" id="ed_code" class="form-control" required></div>
                <div class="form-group"><label>HOD Name</label><input type="text" name="hod_name" id="ed_hod" class="form-control"></div>
                <div class="form-group"><label>Status</label>
                    <select name="status" id="ed_status" class="form-control"><option value="active">Active</option><option value="inactive">Inactive</option></select>
                </div>
                <div class="form-group"><label>Description</label><textarea name="description" id="ed_desc" class="form-control" rows="3"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close>Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update</button></div>
        </form>
    </div>
</div>

<script>
document.getElementById('addDeptForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const r = await CMS.ajax('departments.php', { body: new FormData(this) });
    if (r.success) { CMS.showToast(r.message, 'success'); setTimeout(() => location.reload(), 1000); }
    else CMS.showToast(r.message, 'danger');
});

async function editDept(id) {
    const fd = new FormData(); fd.append('action', 'get'); fd.append('dept_id', id);
    const r = await CMS.ajax('departments.php', { body: fd });
    if (r.success) {
        document.getElementById('ed_id').value = r.data.id;
        document.getElementById('ed_name').value = r.data.name;
        document.getElementById('ed_code').value = r.data.code;
        document.getElementById('ed_hod').value = r.data.hod_name || '';
        document.getElementById('ed_status').value = r.data.status;
        document.getElementById('ed_desc').value = r.data.description || '';
        CMS.openModal('editDeptModal');
    }
}

document.getElementById('editDeptForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const r = await CMS.ajax('departments.php', { body: new FormData(this) });
    if (r.success) { CMS.showToast(r.message, 'success'); setTimeout(() => location.reload(), 1000); }
    else CMS.showToast(r.message, 'danger');
});

function deleteDept(id) {
    CMS.confirm('Delete this department?', async () => {
        const fd = new FormData(); fd.append('action', 'delete'); fd.append('dept_id', id);
        const r = await CMS.ajax('departments.php', { body: fd });
        if (r.success) { CMS.showToast(r.message, 'success'); document.getElementById('dept-card-' + id)?.remove(); }
        else CMS.showToast(r.message, 'danger');
    });
}
</script>
<?php require_once '../includes/footer.php'; ?>
