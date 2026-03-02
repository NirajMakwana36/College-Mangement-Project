<?php
require_once '../includes/auth.php';
$auth->requireLogin('teacher');
$pageTitle = 'Marks Entry';
$pageSubtitle = 'Enter and publish student marks';
$teacherId = $_SESSION['teacher_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'save_marks') {
        $examId = (int)$_POST['exam_id'];
        $subjectId = (int)$_POST['subject_id'];
        $students = $_POST['students'] ?? [];
        $marks = $_POST['marks'] ?? [];
        $totalMarks = (int)$_POST['total_marks'];
        
        foreach ($students as $i => $studentId) {
            $m = (float)($marks[$i] ?? 0);
            $pct = $totalMarks > 0 ? ($m / $totalMarks) * 100 : 0;
            $grade = $pct >= 90 ? 'A+' : ($pct >= 80 ? 'A' : ($pct >= 70 ? 'B+' : ($pct >= 60 ? 'B' : ($pct >= 50 ? 'C+' : ($pct >= 40 ? 'C' : ($pct >= 33 ? 'D' : 'F'))))));
            $gp = $pct >= 90 ? 10 : ($pct >= 80 ? 9 : ($pct >= 70 ? 8 : ($pct >= 60 ? 7 : ($pct >= 50 ? 6 : ($pct >= 40 ? 5 : ($pct >= 33 ? 4 : 0))))));
            
            $existing = $db->count("SELECT COUNT(*) FROM results WHERE student_id=:s AND subject_id=:sub AND exam_id=:e",
                ['s'=>(int)$studentId,'sub'=>$subjectId,'e'=>$examId]);
            if ($existing) {
                $db->execute("UPDATE results SET marks_obtained=:m,total_marks=:tm,grade=:g,grade_point=:gp WHERE student_id=:s AND subject_id=:sub AND exam_id=:e",
                    ['m'=>$m,'tm'=>$totalMarks,'g'=>$grade,'gp'=>$gp,'s'=>(int)$studentId,'sub'=>$subjectId,'e'=>$examId]);
            } else {
                $db->insert("INSERT INTO results (student_id,subject_id,exam_id,marks_obtained,total_marks,grade,grade_point) VALUES(:s,:sub,:e,:m,:tm,:g,:gp)",
                    ['s'=>(int)$studentId,'sub'=>$subjectId,'e'=>$examId,'m'=>$m,'tm'=>$totalMarks,'g'=>$grade,'gp'=>$gp]);
            }
        }
        echo json_encode(['success'=>true,'message'=>'Marks saved with auto-calculated grades']);exit;
    }
}

$mySubjects = $db->select("SELECT s.id,s.name,s.code,s.course_id,s.semester,c.name as course_name FROM subjects s JOIN courses c ON s.course_id=c.id WHERE s.teacher_id=:t AND s.status='active'",['t'=>$teacherId]);
$exams = $db->select("SELECT * FROM exams WHERE status IN('ongoing','completed') ORDER BY start_date DESC");

$selSubject = (int)($_GET['subject'] ?? 0);
$selExam = (int)($_GET['exam'] ?? 0);
$students = [];

if ($selSubject && $selExam) {
    $subInfo = $db->selectOne("SELECT s.*,c.id as cid FROM subjects s JOIN courses c ON s.course_id=c.id WHERE s.id=:id",['id'=>$selSubject]);
    if ($subInfo) {
        $students = $db->select("SELECT st.id,st.first_name,st.last_name,st.enrollment_no,
            (SELECT r.marks_obtained FROM results r WHERE r.student_id=st.id AND r.subject_id=:subj AND r.exam_id=:exm) as marks,
            (SELECT r.grade FROM results r WHERE r.student_id=st.id AND r.subject_id=:subj2 AND r.exam_id=:exm2) as grade
            FROM students st JOIN enrollments e ON st.id=e.student_id WHERE e.course_id=:cid AND e.semester=:seme AND e.status='active' ORDER BY st.first_name",
            ['subj'=>$selSubject,'exm'=>$selExam,'subj2'=>$selSubject,'exm2'=>$selExam,'cid'=>$subInfo['cid'],'seme'=>$subInfo['semester']]);
    }
}

require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <div class="card mb-4"><div class="card-body">
                <form method="GET" class="d-flex gap-3 align-center flex-wrap">
                    <select name="subject" class="form-control" style="width:auto;min-width:200px;"><option value="">Select Subject</option><?php foreach($mySubjects as $s):?><option value="<?php echo $s['id'];?>" <?php echo $selSubject==$s['id']?'selected':'';?>><?php echo sanitizeOutput($s['name'].' ('.$s['code'].')');?></option><?php endforeach;?></select>
                    <select name="exam" class="form-control" style="width:auto;min-width:200px;"><option value="">Select Exam</option><?php foreach($exams as $e):?><option value="<?php echo $e['id'];?>" <?php echo $selExam==$e['id']?'selected':'';?>><?php echo sanitizeOutput($e['name']);?></option><?php endforeach;?></select>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Load</button>
                </form>
            </div></div>

            <?php if($selSubject && $selExam && !empty($students)):?>
            <div class="card">
                <div class="card-header"><h3><i class="fas fa-chart-line mr-2"></i>Marks Entry</h3></div>
                <form id="marksForm"><div class="card-body" style="padding:0;">
                    <input type="hidden" name="action" value="save_marks">
                    <input type="hidden" name="subject_id" value="<?php echo $selSubject;?>">
                    <input type="hidden" name="exam_id" value="<?php echo $selExam;?>">
                    <input type="hidden" name="total_marks" value="100">
                    <div class="table-responsive"><table class="data-table">
                        <thead><tr><th>#</th><th>Student</th><th>Enrollment</th><th>Marks (out of 100)</th><th>Grade</th></tr></thead>
                        <tbody>
                        <?php foreach($students as $i=>$st):?>
                        <tr>
                            <td><?php echo $i+1;?></td>
                            <td class="fw-semibold"><?php echo sanitizeOutput($st['first_name'].' '.$st['last_name']);?></td>
                            <td><code><?php echo $st['enrollment_no'];?></code></td>
                            <td><input type="number" name="marks[<?php echo $i;?>]" class="form-control" style="width:100px;" value="<?php echo $st['marks']??'';?>" min="0" max="100">
                                <input type="hidden" name="students[<?php echo $i;?>]" value="<?php echo $st['id'];?>"></td>
                            <td><span class="badge badge-<?php echo ($st['grade']??'')=='F'?'danger':'success';?>"><?php echo $st['grade']??'—';?></span></td>
                        </tr>
                        <?php endforeach;?>
                        </tbody>
                    </table></div>
                </div>
                <div class="card-footer"><button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Save Marks</button></div>
                </form>
            </div>
            <?php endif;?>
        </div>
    </main>
</div>

<script>
document.getElementById('marksForm')?.addEventListener('submit',async function(e){e.preventDefault();const r=await CMS.ajax('marks.php',{body:new FormData(this)});CMS.showToast(r.message,r.success?'success':'danger');if(r.success)setTimeout(()=>location.reload(),1500);});
</script>
<?php require_once '../includes/footer.php'; ?>
