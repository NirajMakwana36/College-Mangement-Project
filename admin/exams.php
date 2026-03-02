<?php
/**
 * Admin - Exams & Results Management
 * Complete exam lifecycle management with results publishing
 */
require_once '../includes/auth.php';
$auth->requireLogin('admin');
$pageTitle = 'Exams & Results';
$pageSubtitle = 'Manage examinations and publish results';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    
    if ($action === 'add_exam') {
        $name = sanitize($_POST['name']);
        $examType = sanitize($_POST['exam_type']);
        $semester = (int)$_POST['semester'];
        $academicYear = sanitize($_POST['academic_year']);
        $startDate = $_POST['start_date'] ? $_POST['start_date'] : null;
        $endDate = $_POST['end_date'] ? $_POST['end_date'] : null;
        
        // Validate dates
        if ($startDate && $endDate && strtotime($endDate) < strtotime($startDate)) {
            echo json_encode(['success'=>false,'message'=>'End date must be after start date']);exit;
        }
        
        $db->insert("INSERT INTO exams (name,exam_type,semester,academic_year,start_date,end_date,status) VALUES(:n,:t,:s,:ay,:sd,:ed,:st)",
            ['n'=>$name,'t'=>$examType,'s'=>$semester,'ay'=>$academicYear,'sd'=>$startDate,'ed'=>$endDate,'st'=>'upcoming']);
        echo json_encode(['success'=>true,'message'=>'Exam created successfully']);exit;
    }
    
    if ($action === 'update_status') {
        $examId = (int)$_POST['exam_id'];
        $newStatus = sanitize($_POST['status']);
        
        // Validate status transition
        $validStatuses = ['upcoming','ongoing','completed','published'];
        if (!in_array($newStatus, $validStatuses)) {
            echo json_encode(['success'=>false,'message'=>'Invalid status']);exit;
        }
        
        $db->execute("UPDATE exams SET status=:s, updated_at=NOW() WHERE id=:id",['s'=>$newStatus,'id'=>$examId]);
        
        // Log status change
        $logMsg = "Exam status changed to: ".ucfirst($newStatus);
        
        echo json_encode(['success'=>true,'message'=>'Status updated successfully']);exit;
    }
    
    if ($action === 'publish_results') {
        $examId = (int)$_POST['exam_id'];
        
        // Check if exam exists and has results
        $exam = $db->selectOne("SELECT * FROM exams WHERE id=:id", ['id'=>$examId]);
        if (!$exam) {
            echo json_encode(['success'=>false,'message'=>'Exam not found']);exit;
        }
        
        $resultsCount = $db->count("SELECT COUNT(*) FROM results WHERE exam_id=:id AND marks_obtained IS NOT NULL", ['id'=>$examId]);
        if ($resultsCount === 0) {
            echo json_encode(['success'=>false,'message'=>'No results to publish. Please ensure all marks are entered.']);exit;
        }
        
        // Publish results
        $db->execute("UPDATE results SET published=1 WHERE exam_id=:id AND marks_obtained IS NOT NULL", ['id'=>$examId]);
        $db->execute("UPDATE exams SET status='published' WHERE id=:id", ['id'=>$examId]);
        
        echo json_encode(['success'=>true,'message'=>'Results published successfully. Students can now view their grades.']);exit;
    }
    
    if ($action === 'delete_exam') {
        $examId = (int)$_POST['exam_id'];
        
        // Check if exam has results
        $resultCount = $db->count("SELECT COUNT(*) FROM results WHERE exam_id=:id", ['id'=>$examId]);
        if ($resultCount > 0) {
            echo json_encode(['success'=>false,'message'=>'Cannot delete exam with existing results. Delete results first.']);exit;
        }
        
        $db->execute("DELETE FROM exams WHERE id=:id", ['id'=>$examId]);
        echo json_encode(['success'=>true,'message'=>'Exam deleted successfully']);exit;
    }
}

$exams = $db->select("SELECT e.*, 
    (SELECT COUNT(DISTINCT student_id) FROM results WHERE exam_id=e.id) as total_students,
    (SELECT COUNT(*) FROM results WHERE exam_id=e.id AND marks_obtained IS NOT NULL) as graded_count
    FROM exams e ORDER BY e.start_date DESC");

require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <div class="d-flex justify-between align-center mb-4">
                <h2>Examination Management</h2>
                <button class="btn btn-success" data-modal="addExamModal"><i class="fas fa-plus"></i> Create New Exam</button>
            </div>

            <?php if(empty($exams)):?>
            <div class="card"><div class="empty-state"><i class="fas fa-graduation-cap"></i><h3>No exams</h3><p>Create your first exam to get started.</p></div></div>
            <?php else:?>
            
            <div class="card"><div class="card-body" style="padding:0;"><div class="table-responsive"><table class="data-table">
                <thead><tr><th>Exam Name</th><th>Type</th><th>Semester</th><th>Year</th><th>Duration</th><th>Students</th><th>Graded</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach($exams as $e): 
                    $progressPct = $e['total_students'] > 0 ? round(($e['graded_count'] / $e['total_students']) * 100) : 0;
                ?>
                <tr id="exam-<?php echo $e['id'];?>">
                    <td class="fw-semibold"><?php echo sanitizeOutput($e['name']);?></td>
                    <td><span class="badge badge-info"><?php echo ucfirst($e['exam_type']);?></span></td>
                    <td>Sem <?php echo $e['semester'];?></td>
                    <td><?php echo sanitizeOutput($e['academic_year']);?></td>
                    <td style="font-size:0.85rem;"><?php echo $e['start_date']?formatDate($e['start_date'],'d M Y'):'—';?> to <?php echo $e['end_date']?formatDate($e['end_date'],'d M Y'):'—';?></td>
                    <td><strong><?php echo $e['total_students'];?></strong></td>
                    <td>
                        <div style="width:100px;">
                            <div style="background:var(--gray-200);height:20px;border-radius:2px;overflow:hidden;">
                                <div style="background:var(--primary);height:100%;width:<?php echo $progressPct;?>%;transition:width 0.3s;"></div>
                            </div>
                            <div style="font-size:0.7rem;color:var(--gray);margin-top:3px;"><?php echo $e['graded_count'];?>/<?php echo $e['total_students'];?></div>
                        </div>
                    </td>
                    <td>
                        <select onchange="updateExamStatus(<?php echo $e['id'];?>,this.value)" class="form-control" style="width:120px;padding:4px 8px;font-size:0.8rem;">
                            <?php foreach(['upcoming','ongoing','completed','published'] as $s):?>
                            <option value="<?php echo $s;?>" <?php echo $e['status']===$s?'selected':'';?> <?php echo $s==='published' && $progressPct < 100?'disabled':'';?>>
                                <?php echo ucfirst($s);?>
                            </option>
                            <?php endforeach;?>
                        </select>
                    </td>
                    <td>
                        <?php if($e['status'] !== 'published' && $e['graded_count'] > 0):?>
                        <button class="btn btn-sm btn-success" title="Publish results" onclick="publishResults(<?php echo $e['id'];?>)"><i class="fas fa-check-double"></i></button>
                        <?php endif;?>
                        <?php if($e['total_students'] === 0):?>
                        <button class="btn btn-sm btn-danger" onclick="deleteExam(<?php echo $e['id'];?>)"><i class="fas fa-trash"></i></button>
                        <?php endif;?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div></div></div>
            <?php endif;?>
        </div>
    </main>
</div>

<div class="modal-overlay" id="addExamModal"><div class="modal">
    <div class="modal-header"><h3>Create New Exam</h3><button class="modal-close"><i class="fas fa-times"></i></button></div>
    <form id="addExamForm"><div class="modal-body"><input type="hidden" name="action" value="add_exam">
        <div class="form-group"><label>Exam Name * <span class="text-muted" style="font-size:0.8rem;">(E.g., Mid Semester 2026)</span></label><input type="text" name="name" class="form-control" required placeholder="Enter exam name"></div>
        <div class="grid-2">
            <div class="form-group"><label>Exam Type</label><select name="exam_type" class="form-control"><option value="midterm">Midterm</option><option value="final">Final</option><option value="internal">Internal Assessment</option><option value="practical">Practical</option><option value="other">Other</option></select></div>
            <div class="form-group"><label>Semester *</label><select name="semester" class="form-control" required><?php for($i=1;$i<=8;$i++):?><option value="<?php echo $i;?>">Semester <?php echo $i;?></option><?php endfor;?></select></div>
        </div>
        <div class="form-group"><label>Academic Year *</label><input type="text" name="academic_year" class="form-control" required value="2025-2026" placeholder="E.g., 2025-2026"></div>
        <div class="grid-2">
            <div class="form-group"><label>Start Date</label><input type="date" name="start_date" class="form-control"></div>
            <div class="form-group"><label>End Date</label><input type="date" name="end_date" class="form-control"></div>
        </div>
        <p class="text-muted" style="font-size:0.8rem;"><i class="fas fa-info-circle mr-1"></i>Dates are optional. You can add them later if needed.</p>
    </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close>Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Exam</button></div></form>
</div></div>

<script>
document.getElementById('addExamForm').addEventListener('submit',async function(e){
    e.preventDefault();
    const formData = new FormData(this);
    const r = await CMS.ajax('exams.php',{body:formData});
    if(r.success){
        CMS.showToast(r.message,'success');
        setTimeout(()=>location.reload(),1000);
    }else CMS.showToast(r.message,'danger');
});

async function updateExamStatus(id,status){
    const fd=new FormData();
    fd.append('action','update_status');
    fd.append('exam_id',id);
    fd.append('status',status);
    const r=await CMS.ajax('exams.php',{body:fd});
    CMS.showToast(r.message,r.success?'success':'danger');
    if(r.success) setTimeout(()=>location.reload(),1000);
}

async function publishResults(id){
    CMS.confirm('Publish results for this exam? Students will be able to view their grades.',async ()=>{
        const fd=new FormData();
        fd.append('action','publish_results');
        fd.append('exam_id',id);
        const r=await CMS.ajax('exams.php',{body:fd});
        if(r.success){
            CMS.showToast(r.message,'success');
            setTimeout(()=>location.reload(),1000);
        }else CMS.showToast(r.message,'danger');
    });
}

function deleteExam(id){
    CMS.confirm('Delete this exam permanently?',async()=>{
        const fd=new FormData();
        fd.append('action','delete_exam');
        fd.append('exam_id',id);
        const r=await CMS.ajax('exams.php',{body:fd});
        if(r.success){
            CMS.showToast(r.message,'success');
            document.getElementById('exam-'+id)?.remove();
        }else CMS.showToast(r.message,'danger');
    });
}
</script>
<?php require_once '../includes/footer.php'; ?>
