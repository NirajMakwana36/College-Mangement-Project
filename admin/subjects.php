<?php
/**
 * Admin - Subject Management
 */
require_once '../includes/auth.php';
$auth->requireLogin('admin');
$pageTitle = 'Subject Management';
$pageSubtitle = 'Manage course subjects';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    if ($action === 'add') {
        $db->insert("INSERT INTO subjects (name,code,course_id,semester,credit_hours,type,teacher_id) VALUES(:n,:c,:co,:s,:cr,:t,:ti)",
            ['n'=>sanitize($_POST['name']),'c'=>strtoupper(sanitize($_POST['code'])),'co'=>(int)$_POST['course_id'],
             's'=>(int)$_POST['semester'],'cr'=>(int)$_POST['credit_hours'],'t'=>sanitize($_POST['type']),
             'ti'=>$_POST['teacher_id'] ? (int)$_POST['teacher_id'] : null]);
        echo json_encode(['success'=>true,'message'=>'Subject added']);exit;
    }
    if ($action === 'edit') {
        $db->execute("UPDATE subjects SET name=:n,code=:c,course_id=:co,semester=:s,credit_hours=:cr,type=:t,teacher_id=:ti,status=:st WHERE id=:id",
            ['n'=>sanitize($_POST['name']),'c'=>strtoupper(sanitize($_POST['code'])),'co'=>(int)$_POST['course_id'],
             's'=>(int)$_POST['semester'],'cr'=>(int)$_POST['credit_hours'],'t'=>sanitize($_POST['type']),
             'ti'=>$_POST['teacher_id']?(int)$_POST['teacher_id']:null,'st'=>sanitize($_POST['status']),'id'=>(int)$_POST['subject_id']]);
        echo json_encode(['success'=>true,'message'=>'Subject updated']);exit;
    }
    if ($action === 'delete') {
        $db->execute("DELETE FROM subjects WHERE id=:id",['id'=>(int)$_POST['subject_id']]);
        echo json_encode(['success'=>true,'message'=>'Subject deleted']);exit;
    }
    if ($action === 'get') {
        echo json_encode(['success'=>true,'data'=>$db->selectOne("SELECT * FROM subjects WHERE id=:id",['id'=>(int)$_POST['subject_id']])]);exit;
    }
}

$subjects = $db->select("SELECT s.*, c.name as course_name, c.code as course_code, CONCAT(t.first_name,' ',t.last_name) as teacher_name FROM subjects s JOIN courses c ON s.course_id=c.id LEFT JOIN teachers t ON s.teacher_id=t.id ORDER BY c.name, s.semester, s.name");
$courses = $db->select("SELECT * FROM courses WHERE status='active' ORDER BY name");
$teachers = $db->select("SELECT t.id, CONCAT(t.first_name,' ',t.last_name) as name, t.employee_id FROM teachers t ORDER BY t.first_name");
require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <div class="d-flex justify-between align-center mb-4">
                <h2>All Subjects (<?php echo count($subjects); ?>)</h2>
                <button class="btn btn-success" data-modal="addSubjectModal"><i class="fas fa-plus"></i> Add Subject</button>
            </div>
            <div class="card"><div class="card-body" style="padding:0;"><div class="table-responsive"><table class="data-table">
                <thead><tr><th>Subject</th><th>Code</th><th>Course</th><th>Semester</th><th>Credits</th><th>Type</th><th>Teacher</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach($subjects as $s): ?>
                <tr id="subj-row-<?php echo $s['id']; ?>">
                    <td class="fw-semibold"><?php echo sanitizeOutput($s['name']); ?></td>
                    <td><code><?php echo sanitizeOutput($s['code']); ?></code></td>
                    <td><span class="badge badge-primary"><?php echo sanitizeOutput($s['course_code']); ?></span></td>
                    <td>Sem <?php echo $s['semester']; ?></td>
                    <td><?php echo $s['credit_hours']; ?></td>
                    <td><span class="badge badge-<?php echo $s['type']==='practical'?'warning':($s['type']==='elective'?'info':'success');?>"><?php echo ucfirst($s['type']); ?></span></td>
                    <td><?php echo sanitizeOutput($s['teacher_name'] ?? 'Not Assigned'); ?></td>
                    <td><div class="d-flex gap-1"><button class="btn btn-sm btn-info" onclick="editSubject(<?php echo $s['id']; ?>)"><i class="fas fa-edit"></i></button><button class="btn btn-sm btn-danger" onclick="deleteSubject(<?php echo $s['id']; ?>)"><i class="fas fa-trash"></i></button></div></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div></div></div>
        </div>
    </main>
</div>

<div class="modal-overlay" id="addSubjectModal"><div class="modal" style="max-width:600px;">
    <div class="modal-header"><h3>Add Subject</h3><button class="modal-close"><i class="fas fa-times"></i></button></div>
    <form id="addSubjForm"><div class="modal-body"><input type="hidden" name="action" value="add">
        <div class="grid-2">
            <div class="form-group"><label>Name *</label><input type="text" name="name" class="form-control" required></div>
            <div class="form-group"><label>Code *</label><input type="text" name="code" class="form-control" required></div>
            <div class="form-group"><label>Course *</label><select name="course_id" class="form-control" required><option value="">Select</option><?php foreach($courses as $c):?><option value="<?php echo $c['id'];?>"><?php echo sanitizeOutput($c['name']);?></option><?php endforeach;?></select></div>
            <div class="form-group"><label>Semester *</label><select name="semester" class="form-control" required><?php for($i=1;$i<=8;$i++):?><option value="<?php echo $i;?>">Sem <?php echo $i;?></option><?php endfor;?></select></div>
            <div class="form-group"><label>Credits</label><input type="number" name="credit_hours" class="form-control" value="3" min="1" max="6"></div>
            <div class="form-group"><label>Type</label><select name="type" class="form-control"><option value="theory">Theory</option><option value="practical">Practical</option><option value="elective">Elective</option></select></div>
            <div class="form-group"><label>Assigned Teacher</label><select name="teacher_id" class="form-control"><option value="">Not Assigned</option><?php foreach($teachers as $t):?><option value="<?php echo $t['id'];?>"><?php echo sanitizeOutput($t['name']);?> (<?php echo $t['employee_id'];?>)</option><?php endforeach;?></select></div>
        </div>
    </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close>Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button></div></form>
</div></div>

<div class="modal-overlay" id="editSubjectModal"><div class="modal" style="max-width:600px;">
    <div class="modal-header"><h3>Edit Subject</h3><button class="modal-close"><i class="fas fa-times"></i></button></div>
    <form id="editSubjForm"><div class="modal-body"><input type="hidden" name="action" value="edit"><input type="hidden" name="subject_id" id="es_id">
        <div class="grid-2">
            <div class="form-group"><label>Name *</label><input type="text" name="name" id="es_name" class="form-control" required></div>
            <div class="form-group"><label>Code *</label><input type="text" name="code" id="es_code" class="form-control" required></div>
            <div class="form-group"><label>Course *</label><select name="course_id" id="es_course" class="form-control" required><?php foreach($courses as $c):?><option value="<?php echo $c['id'];?>"><?php echo sanitizeOutput($c['name']);?></option><?php endforeach;?></select></div>
            <div class="form-group"><label>Semester *</label><select name="semester" id="es_sem" class="form-control"><?php for($i=1;$i<=8;$i++):?><option value="<?php echo $i;?>">Sem <?php echo $i;?></option><?php endfor;?></select></div>
            <div class="form-group"><label>Credits</label><input type="number" name="credit_hours" id="es_cr" class="form-control" min="1"></div>
            <div class="form-group"><label>Type</label><select name="type" id="es_type" class="form-control"><option value="theory">Theory</option><option value="practical">Practical</option><option value="elective">Elective</option></select></div>
            <div class="form-group"><label>Teacher</label><select name="teacher_id" id="es_teacher" class="form-control"><option value="">Not Assigned</option><?php foreach($teachers as $t):?><option value="<?php echo $t['id'];?>"><?php echo sanitizeOutput($t['name']);?></option><?php endforeach;?></select></div>
            <div class="form-group"><label>Status</label><select name="status" id="es_status" class="form-control"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
        </div>
    </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close>Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update</button></div></form>
</div></div>

<script>
document.getElementById('addSubjForm').addEventListener('submit',async function(e){e.preventDefault();const r=await CMS.ajax('subjects.php',{body:new FormData(this)});if(r.success){CMS.showToast(r.message,'success');setTimeout(()=>location.reload(),1000);}else CMS.showToast(r.message,'danger');});
async function editSubject(id){const fd=new FormData();fd.append('action','get');fd.append('subject_id',id);const r=await CMS.ajax('subjects.php',{body:fd});if(r.success){const d=r.data;['id','name','code','course','sem','cr','type','teacher','status'].forEach((f,i)=>{const el=document.getElementById('es_'+f);if(el)el.value=d[['id','name','code','course_id','semester','credit_hours','type','teacher_id','status'][i]]||'';});CMS.openModal('editSubjectModal');}}
document.getElementById('editSubjForm').addEventListener('submit',async function(e){e.preventDefault();const r=await CMS.ajax('subjects.php',{body:new FormData(this)});if(r.success){CMS.showToast(r.message,'success');setTimeout(()=>location.reload(),1000);}else CMS.showToast(r.message,'danger');});
function deleteSubject(id){CMS.confirm('Delete this subject?',async()=>{const fd=new FormData();fd.append('action','delete');fd.append('subject_id',id);const r=await CMS.ajax('subjects.php',{body:fd});if(r.success){CMS.showToast(r.message,'success');document.getElementById('subj-row-'+id)?.remove();}else CMS.showToast(r.message,'danger');});}
</script>
<?php require_once '../includes/footer.php'; ?>
