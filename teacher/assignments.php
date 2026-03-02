<?php
/**
 * Teacher - Assignment Management
 */
require_once '../includes/auth.php';
$auth->requireLogin('teacher');
$pageTitle = 'Assignments';
$pageSubtitle = 'Create & grade assignments';
$teacherId = $_SESSION['teacher_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'create') {
        $filePath = null;
        if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['file'], UPLOAD_ASSIGNMENTS);
            if ($upload['success']) $filePath = $upload['filename'];
        }
        $db->insert("INSERT INTO assignments (title,description,subject_id,teacher_id,file_path,due_date,total_marks) VALUES(:t,:d,:s,:ti,:f,:dd,:tm)",
            ['t'=>sanitize($_POST['title']),'d'=>$_POST['description'],'s'=>(int)$_POST['subject_id'],'ti'=>$teacherId,
             'f'=>$filePath,'dd'=>$_POST['due_date'],'tm'=>(int)$_POST['total_marks']]);
        echo json_encode(['success'=>true,'message'=>'Assignment created']);exit;
    }
    if ($_POST['action'] === 'grade') {
        $db->execute("UPDATE submissions SET marks_obtained=:m, grade=:g, feedback=:f, status='graded', graded_at=NOW() WHERE id=:id",
            ['m'=>(int)$_POST['marks'],'g'=>sanitize($_POST['grade']),'f'=>$_POST['feedback'],'id'=>(int)$_POST['submission_id']]);
        echo json_encode(['success'=>true,'message'=>'Submission graded']);exit;
    }
    if ($_POST['action'] === 'delete') {
        $db->execute("DELETE FROM assignments WHERE id=:id AND teacher_id=:t",['id'=>(int)$_POST['assignment_id'],'t'=>$teacherId]);
        echo json_encode(['success'=>true,'message'=>'Assignment deleted']);exit;
    }
}

$mySubjects = $db->select("SELECT s.id, s.name, s.code FROM subjects s WHERE s.teacher_id=:t AND s.status='active'",['t'=>$teacherId]);
$assignments = $db->select("SELECT a.*, sub.name as subject_name, sub.code as subject_code,
    (SELECT COUNT(*) FROM submissions WHERE assignment_id=a.id) as submission_count,
    (SELECT COUNT(*) FROM submissions WHERE assignment_id=a.id AND status='submitted') as pending_count
    FROM assignments a JOIN subjects sub ON a.subject_id=sub.id WHERE a.teacher_id=:t ORDER BY a.created_at DESC",['t'=>$teacherId]);

// Get submissions for grading
$viewAssignment = (int)($_GET['view'] ?? 0);
$submissions = [];
if ($viewAssignment) {
    $submissions = $db->select("SELECT sub.*, CONCAT(s.first_name,' ',s.last_name) as student_name, s.enrollment_no
        FROM submissions sub JOIN students s ON sub.student_id=s.id WHERE sub.assignment_id=:a ORDER BY sub.submitted_at DESC",['a'=>$viewAssignment]);
}

require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <div class="d-flex justify-between align-center mb-4">
                <h2>My Assignments</h2>
                <button class="btn btn-success" data-modal="createAssignModal"><i class="fas fa-plus"></i> Create Assignment</button>
            </div>

            <?php if($viewAssignment):
                $aInfo = $db->selectOne("SELECT a.*, sub.name as subject_name FROM assignments a JOIN subjects sub ON a.subject_id=sub.id WHERE a.id=:id",['id'=>$viewAssignment]);
            ?>
            <div class="card mb-4">
                <div class="card-header"><h3>Submissions for: <?php echo sanitizeOutput($aInfo['title']);?></h3><a href="assignments.php" class="btn btn-sm btn-secondary"><i class="fas fa-arrow-left"></i> Back</a></div>
                <div class="card-body" style="padding:0;"><div class="table-responsive"><table class="data-table">
                    <thead><tr><th>Student</th><th>Submitted</th><th>File</th><th>Status</th><th>Marks</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach($submissions as $s):?>
                    <tr>
                        <td><div class="fw-semibold"><?php echo sanitizeOutput($s['student_name']);?></div><div class="text-muted" style="font-size:0.7rem;"><?php echo $s['enrollment_no'];?></div></td>
                        <td style="font-size:0.8rem;"><?php echo formatDateTime($s['submitted_at']);?></td>
                        <td><a href="<?php echo UPLOADS_URL.'/submissions/'.$s['file_path'];?>" target="_blank" class="btn btn-sm btn-outline"><i class="fas fa-download"></i></a></td>
                        <td><span class="badge badge-<?php echo $s['status']==='graded'?'success':($s['status']==='late'?'danger':'warning');?>"><?php echo ucfirst($s['status']);?></span></td>
                        <td><?php echo $s['marks_obtained']!==null?$s['marks_obtained'].'/'.$aInfo['total_marks']:'—';?></td>
                        <td>
                            <?php if($s['status']!=='graded'):?>
                            <button class="btn btn-sm btn-primary" onclick="gradeSubmission(<?php echo $s['id'];?>,<?php echo $aInfo['total_marks'];?>)"><i class="fas fa-check"></i> Grade</button>
                            <?php else:?><span class="text-success"><i class="fas fa-check-circle"></i></span><?php endif;?>
                        </td>
                    </tr>
                    <?php endforeach;?>
                    <?php if(empty($submissions)):?><tr><td colspan="6" class="text-center p-4 text-muted">No submissions yet</td></tr><?php endif;?>
                    </tbody>
                </table></div></div>
            </div>
            <?php endif;?>

            <!-- Assignments List -->
            <div class="grid-2">
                <?php foreach($assignments as $a):?>
                <div class="card" id="assign-<?php echo $a['id'];?>">
                    <div class="card-body">
                        <div class="d-flex justify-between align-center mb-2">
                            <span class="badge badge-primary"><?php echo sanitizeOutput($a['subject_code']);?></span>
                            <span class="badge badge-<?php echo strtotime($a['due_date'])>time()?'warning':'danger';?>"><?php echo strtotime($a['due_date'])>time()?'Active':'Expired';?></span>
                        </div>
                        <h3 style="font-size:1rem;" class="mb-2"><?php echo sanitizeOutput($a['title']);?></h3>
                        <p class="text-muted mb-3" style="font-size:0.8rem;"><?php echo sanitizeOutput(substr($a['description'],0,120));?></p>
                        <div class="d-flex gap-3" style="font-size:0.8rem;">
                            <span class="text-muted"><i class="fas fa-calendar mr-1"></i>Due: <?php echo formatDateTime($a['due_date']);?></span>
                            <span class="text-muted"><i class="fas fa-star mr-1"></i><?php echo $a['total_marks'];?> marks</span>
                        </div>
                        <div class="d-flex gap-3 mt-2" style="font-size:0.8rem;">
                            <span><i class="fas fa-file-upload mr-1"></i><?php echo $a['submission_count'];?> submissions</span>
                            <span class="text-warning"><i class="fas fa-clock mr-1"></i><?php echo $a['pending_count'];?> pending</span>
                        </div>
                        <div class="d-flex gap-2 mt-3">
                            <a href="?view=<?php echo $a['id'];?>" class="btn btn-sm btn-info flex-1"><i class="fas fa-eye"></i> View Submissions</a>
                            <button class="btn btn-sm btn-danger" onclick="deleteAssign(<?php echo $a['id'];?>)"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                </div>
                <?php endforeach;?>
            </div>
        </div>
    </main>
</div>

<!-- Create Assignment Modal -->
<div class="modal-overlay" id="createAssignModal"><div class="modal" style="max-width:600px;">
    <div class="modal-header"><h3>Create Assignment</h3><button class="modal-close"><i class="fas fa-times"></i></button></div>
    <form id="createAssignForm" enctype="multipart/form-data"><div class="modal-body"><input type="hidden" name="action" value="create">
        <div class="form-group"><label>Title *</label><input type="text" name="title" class="form-control" required></div>
        <div class="form-group"><label>Subject *</label><select name="subject_id" class="form-control" required><option value="">Select</option><?php foreach($mySubjects as $s):?><option value="<?php echo $s['id'];?>"><?php echo sanitizeOutput($s['name'].' ('.$s['code'].')');?></option><?php endforeach;?></select></div>
        <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="3"></textarea></div>
        <div class="grid-2">
            <div class="form-group"><label>Due Date *</label><input type="datetime-local" name="due_date" class="form-control" required></div>
            <div class="form-group"><label>Total Marks</label><input type="number" name="total_marks" class="form-control" value="100"></div>
        </div>
        <div class="form-group"><label>Attachment (optional)</label><input type="file" name="file" class="form-control"></div>
    </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close>Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create</button></div></form>
</div></div>

<!-- Grade Modal -->
<div class="modal-overlay" id="gradeModal"><div class="modal" style="max-width:450px;">
    <div class="modal-header"><h3>Grade Submission</h3><button class="modal-close"><i class="fas fa-times"></i></button></div>
    <form id="gradeForm"><div class="modal-body"><input type="hidden" name="action" value="grade"><input type="hidden" name="submission_id" id="grade_sub_id">
        <div class="form-group"><label>Marks</label><input type="number" name="marks" id="grade_marks" class="form-control" min="0" required></div>
        <div class="form-group"><label>Grade</label><select name="grade" class="form-control"><option value="A+">A+</option><option value="A">A</option><option value="B+">B+</option><option value="B">B</option><option value="C+">C+</option><option value="C">C</option><option value="D">D</option><option value="F">F</option></select></div>
        <div class="form-group"><label>Feedback</label><textarea name="feedback" class="form-control" rows="3"></textarea></div>
    </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close>Cancel</button><button type="submit" class="btn btn-success"><i class="fas fa-check"></i> Submit Grade</button></div></form>
</div></div>

<script>
document.getElementById('createAssignForm').addEventListener('submit',async function(e){e.preventDefault();const r=await CMS.ajax('assignments.php',{body:new FormData(this)});if(r.success){CMS.showToast(r.message,'success');setTimeout(()=>location.reload(),1000);}else CMS.showToast(r.message,'danger');});
function gradeSubmission(id,total){document.getElementById('grade_sub_id').value=id;document.getElementById('grade_marks').max=total;CMS.openModal('gradeModal');}
document.getElementById('gradeForm').addEventListener('submit',async function(e){e.preventDefault();const r=await CMS.ajax('assignments.php',{body:new FormData(this)});if(r.success){CMS.showToast(r.message,'success');setTimeout(()=>location.reload(),1000);}else CMS.showToast(r.message,'danger');});
function deleteAssign(id){CMS.confirm('Delete this assignment?',async()=>{const fd=new FormData();fd.append('action','delete');fd.append('assignment_id',id);const r=await CMS.ajax('assignments.php',{body:fd});if(r.success){CMS.showToast(r.message,'success');document.getElementById('assign-'+id)?.remove();}});}
</script>
<?php require_once '../includes/footer.php'; ?>
