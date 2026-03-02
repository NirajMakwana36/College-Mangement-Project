<?php
require_once '../includes/auth.php';
$auth->requireLogin('student');
$pageTitle = 'Assignments';
$pageSubtitle = 'View and submit assignments';
$studentId = $_SESSION['student_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'submit') {
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success'=>false,'message'=>'Please upload a file']);exit;
        }
        $upload = uploadFile($_FILES['file'], UPLOAD_SUBMISSIONS);
        if (!$upload['success']) { echo json_encode(['success'=>false,'message'=>$upload['message']]);exit; }
        
        $assignId = (int)$_POST['assignment_id'];
        $dueDate = $db->selectOne("SELECT due_date FROM assignments WHERE id=:id",['id'=>$assignId]);
        if (!$dueDate) { echo json_encode(['success'=>false,'message'=>'Assignment not found']);exit; }
        
        $isLate = strtotime(date('Y-m-d H:i:s')) > strtotime($dueDate['due_date']);
        
        $db->insert("INSERT INTO submissions (assignment_id,student_id,file_path,feedback,status,submitted_at) VALUES(:a,:s,:f,:r,:st,NOW())",
            ['a'=>$assignId,'s'=>$studentId,'f'=>$upload['filename'],'r'=>sanitize($_POST['remarks']??''),'st'=>$isLate?'late':'submitted']);
        echo json_encode(['success'=>true,'message'=>$isLate?'Submitted (late)':'Submitted successfully']);exit;
    }
}

$assignments = $db->select("SELECT a.*, sub.name as subject_name, sub.code as subject_code,
    CONCAT(t.first_name,' ',t.last_name) as teacher_name,
    (SELECT s.id FROM submissions s WHERE s.assignment_id=a.id AND s.student_id=:sid1) as submission_id,
    (SELECT s.status FROM submissions s WHERE s.assignment_id=a.id AND s.student_id=:sid2) as sub_status,
    (SELECT s.marks_obtained FROM submissions s WHERE s.assignment_id=a.id AND s.student_id=:sid3) as marks,
    (SELECT s.grade FROM submissions s WHERE s.assignment_id=a.id AND s.student_id=:sid4) as submission_grade
    FROM assignments a JOIN subjects sub ON a.subject_id=sub.id JOIN teachers t ON a.teacher_id=t.id
    JOIN enrollments e ON sub.course_id=e.course_id AND sub.semester=e.semester
    WHERE e.student_id=:sid5 AND e.status='active' ORDER BY a.due_date DESC",
    ['sid1'=>$studentId,'sid2'=>$studentId,'sid3'=>$studentId,'sid4'=>$studentId,'sid5'=>$studentId]);

require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <div class="grid-2">
                <?php foreach($assignments as $a):
                    $isExpired = strtotime($a['due_date']) < time();
                    $submitted = !empty($a['submission_id']);
                    $daysLeft = max(0, (int)((strtotime($a['due_date']) - time()) / 86400));
                ?>
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-between align-center mb-2">
                            <span class="badge badge-primary"><?php echo $a['subject_code'];?></span>
                            <?php if($submitted):?>
                                <span class="badge badge-<?php echo $a['sub_status']==='graded'?'success':($a['sub_status']==='late'?'warning':'info');?>"><?php echo ucfirst($a['sub_status']);?></span>
                            <?php elseif($isExpired):?>
                                <span class="badge badge-danger">Expired</span>
                            <?php else:?>
                                <span class="badge badge-warning"><?php echo $daysLeft;?>d left</span>
                            <?php endif;?>
                        </div>
                        <h3 style="font-size:1rem;" class="mb-2"><?php echo sanitizeOutput($a['title']);?></h3>
                        <p class="text-muted mb-2" style="font-size:0.8rem;"><?php echo sanitizeOutput(substr($a['description'],0,120));?></p>
                        <div style="font-size:0.8rem;" class="text-muted mb-2">
                            <span><i class="fas fa-user mr-1"></i><?php echo sanitizeOutput($a['teacher_name']);?></span> |
                            <span><i class="fas fa-calendar mr-1"></i>Due: <?php echo formatDateTime($a['due_date']);?></span> |
                            <span><i class="fas fa-star mr-1"></i><?php echo $a['total_marks'];?> marks</span>
                        </div>
                        <?php if($submitted && $a['marks'] !== null):?>
                        <div class="alert alert-success" style="padding:8px 12px;font-size:0.8rem;"><i class="fas fa-check-circle mr-2"></i>Scored: <?php echo $a['marks'];?>/<?php echo $a['total_marks'];?> <?php if($a['submission_grade']):?><strong><?php echo $a['submission_grade'];?></strong><?php endif;?></div>
                        <?php endif;?>
                        <?php if($a['file_path']):?>
                        <a href="<?php echo UPLOADS_URL.'/assignments/'.$a['file_path'];?>" target="_blank" class="btn btn-sm btn-outline mr-2"><i class="fas fa-download"></i> Download</a>
                        <?php endif;?>
                        <?php if(!$submitted && !$isExpired):?>
                        <button class="btn btn-sm btn-primary mt-2" onclick="showSubmit(<?php echo $a['id'];?>)"><i class="fas fa-upload"></i> Submit</button>
                        <?php endif;?>
                    </div>
                </div>
                <?php endforeach;?>
            </div>
        </div>
    </main>
</div>

<div class="modal-overlay" id="submitModal"><div class="modal" style="max-width:450px;">
    <div class="modal-header"><h3>Submit Assignment</h3><button class="modal-close"><i class="fas fa-times"></i></button></div>
    <form id="submitForm" enctype="multipart/form-data"><div class="modal-body"><input type="hidden" name="action" value="submit"><input type="hidden" name="assignment_id" id="sub_assign_id">
        <div class="form-group"><label>Upload File * <span class="text-muted" style="font-size:0.8rem;">(PDF, DOC, or ZIP)</span></label><input type="file" name="file" class="form-control" accept=".pdf,.doc,.docx,.ppt,.pptx,.zip" required></div>
        <div class="form-group"><label>Additional Notes (optional)</label><textarea name="remarks" class="form-control" rows="2" placeholder="Any notes for your teacher..."></textarea></div>
    </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close>Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-upload"></i> Submit</button></div></form>
</div></div>

<script>
function showSubmit(id){document.getElementById('sub_assign_id').value=id;CMS.openModal('submitModal');}
document.getElementById('submitForm').addEventListener('submit',async function(e){e.preventDefault();const r=await CMS.ajax('assignments.php',{body:new FormData(this)});if(r.success){CMS.showToast(r.message,'success');setTimeout(()=>location.reload(),1000);}else CMS.showToast(r.message,'danger');});
</script>
<?php require_once '../includes/footer.php'; ?>
