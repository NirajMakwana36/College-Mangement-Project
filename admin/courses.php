<?php
/**
 * Admin - Course Management
 */
require_once '../includes/auth.php';
$auth->requireLogin('admin');
$pageTitle = 'Course Management';
$pageSubtitle = 'Manage academic courses';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    if ($action === 'add') {
        $db->insert("INSERT INTO courses (name, code, department_id, duration_years, total_semesters, description, eligibility) VALUES (:n,:c,:d,:dur,:sem,:desc,:el)",
            ['n'=>sanitize($_POST['name']),'c'=>strtoupper(sanitize($_POST['code'])),'d'=>(int)$_POST['department_id'],
             'dur'=>(int)$_POST['duration_years'],'sem'=>(int)$_POST['total_semesters'],'desc'=>sanitize($_POST['description']),'el'=>sanitize($_POST['eligibility'])]);
        echo json_encode(['success'=>true,'message'=>'Course added']);exit;
    }
    if ($action === 'edit') {
        $db->execute("UPDATE courses SET name=:n,code=:c,department_id=:d,duration_years=:dur,total_semesters=:sem,description=:desc,eligibility=:el,status=:s WHERE id=:id",
            ['n'=>sanitize($_POST['name']),'c'=>strtoupper(sanitize($_POST['code'])),'d'=>(int)$_POST['department_id'],
             'dur'=>(int)$_POST['duration_years'],'sem'=>(int)$_POST['total_semesters'],'desc'=>sanitize($_POST['description']),
             'el'=>sanitize($_POST['eligibility']),'s'=>sanitize($_POST['status']),'id'=>(int)$_POST['course_id']]);
        echo json_encode(['success'=>true,'message'=>'Course updated']);exit;
    }
    if ($action === 'delete') {
        $db->execute("DELETE FROM courses WHERE id=:id",['id'=>(int)$_POST['course_id']]);
        echo json_encode(['success'=>true,'message'=>'Course deleted']);exit;
    }
    if ($action === 'get') {
        $c = $db->selectOne("SELECT * FROM courses WHERE id=:id",['id'=>(int)$_POST['course_id']]);
        echo json_encode(['success'=>true,'data'=>$c]);exit;
    } 
}

$courses = $db->select("SELECT c.*, d.name as dept_name, d.code as dept_code, COUNT(e.id) as enrolled FROM courses c JOIN departments d ON c.department_id=d.id LEFT JOIN enrollments e ON c.id=e.course_id AND e.status='active' GROUP BY c.id ORDER BY c.name");
$departments = $db->select("SELECT * FROM departments WHERE status='active' ORDER BY name");
require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <div class="d-flex justify-between align-center mb-4">
                <h2>All Courses</h2>
                <button class="btn btn-success" data-modal="addCourseModal"><i class="fas fa-plus"></i> Add Course</button>
            </div>
            <div class="card">
                <div class="card-body" style="padding:0;">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>Course</th><th>Code</th><th>Department</th><th>Duration</th><th>Enrolled</th><th>Status</th><th>Actions</th></tr></thead>
                            <tbody>
                            <?php foreach ($courses as $c): ?>
                            <tr id="course-row-<?php echo $c['id']; ?>">
                                <td><div class="fw-semibold"><?php echo sanitizeOutput($c['name']); ?></div><div class="text-muted" style="font-size:0.75rem;"><?php echo sanitizeOutput(substr($c['description']??'',0,60)); ?></div></td>
                                <td><code><?php echo sanitizeOutput($c['code']); ?></code></td>
                                <td><span class="badge badge-primary"><?php echo sanitizeOutput($c['dept_code']); ?></span></td>
                                <td><?php echo $c['duration_years']; ?> yrs (<?php echo $c['total_semesters']; ?> sem)</td>
                                <td><span class="fw-bold"><?php echo $c['enrolled']; ?></span></td>
                                <td><span class="badge badge-<?php echo $c['status']==='active'?'success':'danger';?>"><?php echo ucfirst($c['status']); ?></span></td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <button class="btn btn-sm btn-info" onclick="editCourse(<?php echo $c['id']; ?>)"><i class="fas fa-edit"></i></button>
                                        <button class="btn btn-sm btn-danger" onclick="deleteCourse(<?php echo $c['id']; ?>)"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<div class="modal-overlay" id="addCourseModal">
    <div class="modal" style="max-width:600px;">
        <div class="modal-header"><h3><i class="fas fa-plus mr-2"></i>Add Course</h3><button class="modal-close"><i class="fas fa-times"></i></button></div>
        <form id="addCourseForm"><div class="modal-body"><input type="hidden" name="action" value="add">
            <div class="grid-2">
                <div class="form-group"><label>Name *</label><input type="text" name="name" class="form-control" required></div>
                <div class="form-group"><label>Code *</label><input type="text" name="code" class="form-control" required></div>
                <div class="form-group"><label>Department *</label><select name="department_id" class="form-control" required><option value="">Select</option><?php foreach($departments as $d):?><option value="<?php echo $d['id'];?>"><?php echo sanitizeOutput($d['name']);?></option><?php endforeach;?></select></div>
                <div class="form-group"><label>Duration (Years)</label><input type="number" name="duration_years" class="form-control" value="4" min="1" max="6"></div>
                <div class="form-group"><label>Total Semesters</label><input type="number" name="total_semesters" class="form-control" value="8" min="1" max="12"></div>
            </div>
            <div class="form-group"><label>Eligibility</label><input type="text" name="eligibility" class="form-control"></div>
            <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
        </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close>Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button></div></form>
    </div>
</div>

<div class="modal-overlay" id="editCourseModal">
    <div class="modal" style="max-width:600px;">
        <div class="modal-header"><h3><i class="fas fa-edit mr-2"></i>Edit Course</h3><button class="modal-close"><i class="fas fa-times"></i></button></div>
        <form id="editCourseForm"><div class="modal-body"><input type="hidden" name="action" value="edit"><input type="hidden" name="course_id" id="ec_id">
            <div class="grid-2">
                <div class="form-group"><label>Name *</label><input type="text" name="name" id="ec_name" class="form-control" required></div>
                <div class="form-group"><label>Code *</label><input type="text" name="code" id="ec_code" class="form-control" required></div>
                <div class="form-group"><label>Department *</label><select name="department_id" id="ec_dept" class="form-control" required><?php foreach($departments as $d):?><option value="<?php echo $d['id'];?>"><?php echo sanitizeOutput($d['name']);?></option><?php endforeach;?></select></div>
                <div class="form-group"><label>Duration</label><input type="number" name="duration_years" id="ec_dur" class="form-control" min="1"></div>
                <div class="form-group"><label>Semesters</label><input type="number" name="total_semesters" id="ec_sem" class="form-control" min="1"></div>
                <div class="form-group"><label>Status</label><select name="status" id="ec_status" class="form-control"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
            </div>
            <div class="form-group"><label>Eligibility</label><input type="text" name="eligibility" id="ec_el" class="form-control"></div>
            <div class="form-group"><label>Description</label><textarea name="description" id="ec_desc" class="form-control" rows="2"></textarea></div>
        </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close>Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update</button></div></form>
    </div>
</div>

<script>
document.getElementById('addCourseForm').addEventListener('submit', async function(e){e.preventDefault();const r=await CMS.ajax('courses.php',{body:new FormData(this)});if(r.success){CMS.showToast(r.message,'success');setTimeout(()=>location.reload(),1000);}else CMS.showToast(r.message,'danger');});
async function editCourse(id){const fd=new FormData();fd.append('action','get');fd.append('course_id',id);const r=await CMS.ajax('courses.php',{body:fd});if(r.success){const d=r.data;document.getElementById('ec_id').value=d.id;document.getElementById('ec_name').value=d.name;document.getElementById('ec_code').value=d.code;document.getElementById('ec_dept').value=d.department_id;document.getElementById('ec_dur').value=d.duration_years;document.getElementById('ec_sem').value=d.total_semesters;document.getElementById('ec_status').value=d.status;document.getElementById('ec_el').value=d.eligibility||'';document.getElementById('ec_desc').value=d.description||'';CMS.openModal('editCourseModal');}}
document.getElementById('editCourseForm').addEventListener('submit', async function(e){e.preventDefault();const r=await CMS.ajax('courses.php',{body:new FormData(this)});if(r.success){CMS.showToast(r.message,'success');setTimeout(()=>location.reload(),1000);}else CMS.showToast(r.message,'danger');});
function deleteCourse(id){CMS.confirm('Delete this course?',async()=>{const fd=new FormData();fd.append('action','delete');fd.append('course_id',id);const r=await CMS.ajax('courses.php',{body:fd});if(r.success){CMS.showToast(r.message,'success');document.getElementById('course-row-'+id)?.remove();}else CMS.showToast(r.message,'danger');});}
</script>
<?php require_once '../includes/footer.php'; ?>
