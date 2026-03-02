<?php
/**
 * Teacher - Attendance Management
 */
require_once '../includes/auth.php';
$auth->requireLogin('teacher');
$pageTitle = 'Attendance';
$pageSubtitle = 'Mark & manage attendance';
$teacherId = $_SESSION['teacher_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'mark') {
        $subjectId = (int)$_POST['subject_id'];
        $date = sanitize($_POST['date']);
        $students = $_POST['students'] ?? [];
        $statuses = $_POST['status'] ?? [];
        
        $count = 0;
        foreach ($students as $i => $studentId) {
            $status = $statuses[$i] ?? 'present';
            $existing = $db->count("SELECT COUNT(*) FROM attendance WHERE student_id=:s AND subject_id=:sub AND date=:d",
                ['s'=>(int)$studentId,'sub'=>$subjectId,'d'=>$date]);
            if ($existing) {
                $db->execute("UPDATE attendance SET status=:st, marked_by=:m WHERE student_id=:s AND subject_id=:sub AND date=:d",
                    ['st'=>$status,'m'=>$teacherId,'s'=>(int)$studentId,'sub'=>$subjectId,'d'=>$date]);
            } else {
                $db->insert("INSERT INTO attendance (student_id,subject_id,date,status,marked_by) VALUES(:s,:sub,:d,:st,:m)",
                    ['s'=>(int)$studentId,'sub'=>$subjectId,'d'=>$date,'st'=>$status,'m'=>$teacherId]);
            }
            $count++;
        }
        echo json_encode(['success'=>true,'message'=>"Attendance marked for $count students"]);exit;
    }
}

// Get subjects assigned to teacher
$mySubjects = $db->select("SELECT s.*, c.name as course_name, c.code as course_code FROM subjects s JOIN courses c ON s.course_id=c.id WHERE s.teacher_id=:t AND s.status='active'",['t'=>$teacherId]);

// If subject selected, get students
$selectedSubject = (int)($_GET['subject'] ?? 0);
$selectedDate = sanitize($_GET['date'] ?? date('Y-m-d'));
$students = [];

if ($selectedSubject) {
    $subInfo = $db->selectOne("SELECT s.*, c.id as cid FROM subjects s JOIN courses c ON s.course_id=c.id WHERE s.id=:id",['id'=>$selectedSubject]);
    if ($subInfo) {
        $students = $db->select("SELECT st.id, st.first_name, st.last_name, st.enrollment_no,
            (SELECT a.status FROM attendance a WHERE a.student_id=st.id AND a.subject_id=:sub AND a.date=:d) as att_status
            FROM students st JOIN enrollments e ON st.id=e.student_id 
            WHERE e.course_id=:c AND e.semester=:sem AND e.status='active' ORDER BY st.first_name",
            ['sub'=>$selectedSubject, 'd'=>$selectedDate, 'c'=>$subInfo['cid'], 'sem'=>$subInfo['semester']]);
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
                    <select name="subject" class="form-control" style="width:auto;min-width:200px;" required>
                        <option value="">Select Subject</option>
                        <?php foreach($mySubjects as $s):?><option value="<?php echo $s['id'];?>" <?php echo $selectedSubject==$s['id']?'selected':'';?>><?php echo sanitizeOutput($s['name'].' ('.$s['course_code'].' - Sem '.$s['semester'].')');?></option><?php endforeach;?>
                    </select>
                    <input type="date" name="date" class="form-control" style="width:auto;" value="<?php echo $selectedDate;?>">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Load Students</button>
                </form>
            </div></div>

            <?php if($selectedSubject && !empty($students)):?>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-clipboard-check mr-2"></i>Mark Attendance — <?php echo formatDate($selectedDate);?></h3>
                    <div class="d-flex gap-2">
                        <button class="btn btn-sm btn-success" onclick="markAll('present')">All Present</button>
                        <button class="btn btn-sm btn-danger" onclick="markAll('absent')">All Absent</button>
                    </div>
                </div>
                <form id="attendanceForm"><div class="card-body" style="padding:0;">
                    <input type="hidden" name="action" value="mark">
                    <input type="hidden" name="subject_id" value="<?php echo $selectedSubject;?>">
                    <input type="hidden" name="date" value="<?php echo $selectedDate;?>">
                    <div class="table-responsive"><table class="data-table">
                        <thead><tr><th>#</th><th>Student</th><th>Enrollment</th><th>Present</th><th>Absent</th><th>Late</th><th>Excused</th></tr></thead>
                        <tbody>
                        <?php foreach($students as $i => $st): $status = $st['att_status'] ?? 'present'; ?>
                        <tr>
                            <td><?php echo $i+1;?></td>
                            <td class="fw-semibold"><?php echo sanitizeOutput($st['first_name'].' '.$st['last_name']);?></td>
                            <td><code><?php echo $st['enrollment_no'];?></code></td>
                            <td><input type="radio" name="status[<?php echo $i;?>]" value="present" <?php echo $status==='present'?'checked':'';?> class="att-radio"></td>
                            <td><input type="radio" name="status[<?php echo $i;?>]" value="absent" <?php echo $status==='absent'?'checked':'';?> class="att-radio"></td>
                            <td><input type="radio" name="status[<?php echo $i;?>]" value="late" <?php echo $status==='late'?'checked':'';?> class="att-radio"></td>
                            <td><input type="radio" name="status[<?php echo $i;?>]" value="excused" <?php echo $status==='excused'?'checked':'';?> class="att-radio"></td>
                            <input type="hidden" name="students[<?php echo $i;?>]" value="<?php echo $st['id'];?>">
                        </tr>
                        <?php endforeach;?>
                        </tbody>
                    </table></div>
                </div>
                <div class="card-footer"><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Attendance</button></div>
                </form>
            </div>
            <?php elseif($selectedSubject):?>
            <div class="card"><div class="empty-state"><i class="fas fa-users"></i><h3>No students enrolled</h3><p>No students found for this subject/semester.</p></div></div>
            <?php endif;?>
        </div>
    </main>
</div>

<script>
function markAll(status) {
    document.querySelectorAll(`input.att-radio[value="${status}"]`).forEach(r => r.checked = true);
}
document.getElementById('attendanceForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const r = await CMS.ajax('attendance.php', { body: new FormData(this) });
    CMS.showToast(r.message, r.success ? 'success' : 'danger');
});
</script>
<?php require_once '../includes/footer.php'; ?>
