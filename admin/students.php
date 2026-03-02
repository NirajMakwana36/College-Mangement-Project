<?php
/**
 * Admin - Student Management
 */
require_once '../includes/auth.php';
$auth->requireLogin('admin');

$pageTitle = 'Student Management';
$pageSubtitle = 'Manage all students';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];

    if ($action === 'add') {
        $firstName = sanitize($_POST['first_name']);
        $lastName = sanitize($_POST['last_name']);
        $email = sanitize($_POST['email']);
        $gender = sanitize($_POST['gender']);
        $dob = sanitize($_POST['dob']);
        $phone = sanitize($_POST['phone']);
        $address = sanitize($_POST['address']);
        $city = sanitize($_POST['city']);
        $state = sanitize($_POST['state']);
        $guardianName = sanitize($_POST['guardian_name']);
        $guardianPhone = sanitize($_POST['guardian_phone']);
        $deptId = (int)$_POST['department_id'];
        $semester = (int)$_POST['semester'];
        $admissionYear = (int)$_POST['admission_year'];

        // Check email uniqueness
        $exists = $db->count("SELECT COUNT(*) FROM users WHERE email = :e", ['e' => $email]);
        if ($exists) {
            echo json_encode(['success' => false, 'message' => 'Email already exists']);
            exit;
        }

        // Generate username and enrollment
        $username = strtolower($firstName) . '.' . strtolower(substr($lastName, 0, 3)) . rand(10, 99);
        $dept = $db->selectOne("SELECT code FROM departments WHERE id = :id", ['id' => $deptId]);
        $deptCode = $dept ? $dept['code'] : 'GEN';
        $count = $db->count("SELECT COUNT(*) FROM students WHERE department_id = :d", ['d' => $deptId]);
        $enrollNo = 'SCT' . $admissionYear . $deptCode . str_pad($count + 1, 3, '0', STR_PAD_LEFT);

        $password = password_hash('Student@123', PASSWORD_DEFAULT);

        try {
            $conn = $db->getConnection();
            $conn->beginTransaction();

            $userId = $db->insert(
                "INSERT INTO users (username, email, password, role, status) VALUES (:u, :e, :p, 'student', 'active')",
                ['u' => $username, 'e' => $email, 'p' => $password]
            );

            $db->insert(
                "INSERT INTO students (user_id, enrollment_no, first_name, last_name, gender, dob, phone, address, city, state, guardian_name, guardian_phone, department_id, semester, admission_year) 
                 VALUES (:uid, :eno, :fn, :ln, :g, :dob, :ph, :addr, :city, :state, :gn, :gp, :did, :sem, :ay)",
                [
                    'uid' => $userId, 'eno' => $enrollNo, 'fn' => $firstName, 'ln' => $lastName,
                    'g' => $gender, 'dob' => $dob, 'ph' => $phone, 'addr' => $address,
                    'city' => $city, 'state' => $state, 'gn' => $guardianName, 'gp' => $guardianPhone,
                    'did' => $deptId, 'sem' => $semester, 'ay' => $admissionYear
                ]
            );

            $conn->commit();
            echo json_encode(['success' => true, 'message' => "Student added! Username: $username | Password: Student@123"]);
        } catch (Exception $e) {
            $conn->rollBack();
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        exit;
    }

    if ($action === 'edit') {
        $id = (int)$_POST['student_id'];
        $firstName = sanitize($_POST['first_name']);
        $lastName = sanitize($_POST['last_name']);
        $phone = sanitize($_POST['phone']);
        $address = sanitize($_POST['address']);
        $city = sanitize($_POST['city']);
        $state = sanitize($_POST['state']);
        $guardianName = sanitize($_POST['guardian_name']);
        $guardianPhone = sanitize($_POST['guardian_phone']);
        $deptId = (int)$_POST['department_id'];
        $semester = (int)$_POST['semester'];

        $db->execute(
            "UPDATE students SET first_name=:fn, last_name=:ln, phone=:ph, address=:addr, city=:city, 
             state=:state, guardian_name=:gn, guardian_phone=:gp, department_id=:did, semester=:sem WHERE id=:id",
            ['fn' => $firstName, 'ln' => $lastName, 'ph' => $phone, 'addr' => $address,
             'city' => $city, 'state' => $state, 'gn' => $guardianName, 'gp' => $guardianPhone,
             'did' => $deptId, 'sem' => $semester, 'id' => $id]
        );
        echo json_encode(['success' => true, 'message' => 'Student updated successfully']);
        exit;
    }

    if ($action === 'delete') {
        $id = (int)$_POST['student_id'];
        $student = $db->selectOne("SELECT user_id FROM students WHERE id = :id", ['id' => $id]);
        if ($student) {
            $db->execute("DELETE FROM users WHERE id = :id", ['id' => $student['user_id']]);
            echo json_encode(['success' => true, 'message' => 'Student deleted']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Student not found']);
        }
        exit;
    }

    if ($action === 'get') {
        $id = (int)$_POST['student_id'];
        $student = $db->selectOne(
            "SELECT s.*, u.email FROM students s JOIN users u ON s.user_id = u.id WHERE s.id = :id",
            ['id' => $id]
        );
        echo json_encode(['success' => true, 'data' => $student]);
        exit;
    }
}

// Get all students with pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;
$search = sanitize($_GET['search'] ?? '');
$deptFilter = (int)($_GET['dept'] ?? 0);

$where = "1=1";
$params = [];
if ($search) {
    $where .= " AND (s.first_name LIKE :s OR s.last_name LIKE :s OR s.enrollment_no LIKE :s OR u.email LIKE :s)";
    $params['s'] = "%$search%";
}
if ($deptFilter) {
    $where .= " AND s.department_id = :d";
    $params['d'] = $deptFilter;
}

$totalStudents = $db->count("SELECT COUNT(*) FROM students s JOIN users u ON s.user_id = u.id WHERE $where", $params);
$totalPages = ceil($totalStudents / $perPage);

$students = $db->select(
    "SELECT s.*, u.email, u.status as user_status, u.username, d.name as dept_name, d.code as dept_code
     FROM students s 
     JOIN users u ON s.user_id = u.id 
     JOIN departments d ON s.department_id = d.id 
     WHERE $where 
     ORDER BY s.created_at DESC 
     LIMIT $perPage OFFSET $offset",
    $params
);

$departments = $db->select("SELECT * FROM departments WHERE status = 'active' ORDER BY name");

require_once '../includes/header.php';
?>

<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="d-flex gap-3 align-center flex-wrap">
                        <div class="search-bar" style="flex:1; min-width:200px;">
                            <i class="fas fa-search"></i>
                            <input type="text" name="search" placeholder="Search students..." value="<?php echo sanitizeOutput($search); ?>">
                        </div>
                        <select name="dept" class="form-control" style="width: auto; min-width: 180px;">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?php echo $d['id']; ?>" <?php echo $deptFilter == $d['id'] ? 'selected' : ''; ?>>
                                    <?php echo sanitizeOutput($d['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Filter</button>
                        <a href="students.php" class="btn btn-secondary btn-sm"><i class="fas fa-times"></i> Clear</a>
                        <button type="button" class="btn btn-success btn-sm" data-modal="addStudentModal">
                            <i class="fas fa-plus"></i> Add Student
                        </button>
                    </form>
                </div>
            </div>

            <!-- Students Table -->
            <div class="card">
                <div class="card-header">
                    <h3>Students (<?php echo $totalStudents; ?>)</h3>
                </div>
                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="data-table" id="studentsTable">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Enrollment No</th>
                                    <th>Department</th>
                                    <th>Semester</th>
                                    <th>Phone</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($students)): ?>
                                    <tr><td colspan="7" class="text-center p-4 text-muted">No students found</td></tr>
                                <?php else: ?>
                                    <?php foreach ($students as $s): ?>
                                    <tr id="student-row-<?php echo $s['id']; ?>">
                                        <td>
                                            <div class="d-flex align-center gap-2">
                                                <div class="avatar avatar-sm" style="background: linear-gradient(135deg, var(--primary), var(--accent));">
                                                    <?php echo strtoupper(substr($s['first_name'], 0, 1)); ?>
                                                </div>
                                                <div>
                                                    <div class="fw-semibold" style="font-size:0.8125rem;">
                                                        <?php echo sanitizeOutput($s['first_name'] . ' ' . $s['last_name']); ?>
                                                    </div>
                                                    <div class="text-muted" style="font-size:0.7rem;"><?php echo sanitizeOutput($s['email']); ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td><code><?php echo sanitizeOutput($s['enrollment_no']); ?></code></td>
                                        <td><span class="badge badge-primary"><?php echo sanitizeOutput($s['dept_code']); ?></span></td>
                                        <td>Sem <?php echo $s['semester']; ?></td>
                                        <td><?php echo sanitizeOutput($s['phone']); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $s['user_status'] === 'active' ? 'success' : 'danger'; ?>">
                                                <?php echo ucfirst($s['user_status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <button class="btn btn-sm btn-info" onclick="editStudent(<?php echo $s['id']; ?>)" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger" onclick="deleteStudent(<?php echo $s['id']; ?>)" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php if ($totalPages > 1): ?>
                <div class="card-footer">
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&dept=<?php echo $deptFilter; ?>"><i class="fas fa-chevron-left"></i></a>
                        <?php endif; ?>
                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&dept=<?php echo $deptFilter; ?>" 
                               class="<?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                        <?php endfor; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&dept=<?php echo $deptFilter; ?>"><i class="fas fa-chevron-right"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<!-- Add Student Modal -->
<div class="modal-overlay" id="addStudentModal">
    <div class="modal" style="max-width: 700px;">
        <div class="modal-header">
            <h3><i class="fas fa-user-plus mr-2"></i> Add New Student</h3>
            <button class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form id="addStudentForm">
            <div class="modal-body">
                <input type="hidden" name="action" value="add">
                <div class="grid-2">
                    <div class="form-group">
                        <label>First Name <span class="required">*</span></label>
                        <input type="text" name="first_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name <span class="required">*</span></label>
                        <input type="text" name="last_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Email <span class="required">*</span></label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Gender <span class="required">*</span></label>
                        <select name="gender" class="form-control" required>
                            <option value="">Select</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Date of Birth <span class="required">*</span></label>
                        <input type="date" name="dob" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Department <span class="required">*</span></label>
                        <select name="department_id" class="form-control" required>
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?php echo $d['id']; ?>"><?php echo sanitizeOutput($d['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Semester <span class="required">*</span></label>
                        <select name="semester" class="form-control" required>
                            <?php for ($i = 1; $i <= 8; $i++): ?>
                                <option value="<?php echo $i; ?>">Semester <?php echo $i; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Admission Year <span class="required">*</span></label>
                        <input type="number" name="admission_year" class="form-control" value="<?php echo date('Y'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Guardian Name</label>
                        <input type="text" name="guardian_name" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Guardian Phone</label>
                        <input type="text" name="guardian_phone" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" class="form-control" rows="2"></textarea>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label>City</label>
                        <input type="text" name="city" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>State</label>
                        <input type="text" name="state" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Student</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Student Modal -->
<div class="modal-overlay" id="editStudentModal">
    <div class="modal" style="max-width: 700px;">
        <div class="modal-header">
            <h3><i class="fas fa-edit mr-2"></i> Edit Student</h3>
            <button class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form id="editStudentForm">
            <div class="modal-body">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="student_id" id="edit_student_id">
                <div class="grid-2">
                    <div class="form-group">
                        <label>First Name <span class="required">*</span></label>
                        <input type="text" name="first_name" id="edit_first_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name <span class="required">*</span></label>
                        <input type="text" name="last_name" id="edit_last_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" id="edit_phone" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Department <span class="required">*</span></label>
                        <select name="department_id" id="edit_department_id" class="form-control" required>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?php echo $d['id']; ?>"><?php echo sanitizeOutput($d['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Semester</label>
                        <select name="semester" id="edit_semester" class="form-control">
                            <?php for ($i = 1; $i <= 8; $i++): ?>
                                <option value="<?php echo $i; ?>">Semester <?php echo $i; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Guardian Name</label>
                        <input type="text" name="guardian_name" id="edit_guardian_name" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Guardian Phone</label>
                        <input type="text" name="guardian_phone" id="edit_guardian_phone" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" id="edit_address" class="form-control" rows="2"></textarea>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label>City</label>
                        <input type="text" name="city" id="edit_city" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>State</label>
                        <input type="text" name="state" id="edit_state" class="form-control">
                    </div>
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
// Add Student
document.getElementById('addStudentForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const result = await CMS.ajax('students.php', { body: formData });
    if (result.success) {
        CMS.showToast(result.message, 'success');
        setTimeout(() => location.reload(), 1500);
    } else {
        CMS.showToast(result.message, 'danger');
    }
});

// Edit Student
async function editStudent(id) {
    const formData = new FormData();
    formData.append('action', 'get');
    formData.append('student_id', id);
    const result = await CMS.ajax('students.php', { body: formData });
    if (result.success && result.data) {
        const d = result.data;
        document.getElementById('edit_student_id').value = d.id;
        document.getElementById('edit_first_name').value = d.first_name;
        document.getElementById('edit_last_name').value = d.last_name;
        document.getElementById('edit_phone').value = d.phone || '';
        document.getElementById('edit_department_id').value = d.department_id;
        document.getElementById('edit_semester').value = d.semester;
        document.getElementById('edit_guardian_name').value = d.guardian_name || '';
        document.getElementById('edit_guardian_phone').value = d.guardian_phone || '';
        document.getElementById('edit_address').value = d.address || '';
        document.getElementById('edit_city').value = d.city || '';
        document.getElementById('edit_state').value = d.state || '';
        CMS.openModal('editStudentModal');
    }
}

document.getElementById('editStudentForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const result = await CMS.ajax('students.php', { body: formData });
    if (result.success) {
        CMS.showToast(result.message, 'success');
        setTimeout(() => location.reload(), 1500);
    } else {
        CMS.showToast(result.message, 'danger');
    }
});

// Delete Student
function deleteStudent(id) {
    CMS.confirm('Are you sure you want to delete this student? This will also remove their login account.', async () => {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('student_id', id);
        const result = await CMS.ajax('students.php', { body: formData });
        if (result.success) {
            CMS.showToast(result.message, 'success');
            document.getElementById('student-row-' + id)?.remove();
        } else {
            CMS.showToast(result.message, 'danger');
        }
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>
