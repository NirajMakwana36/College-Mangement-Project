<?php
require_once '../includes/auth.php';
$auth->requireLogin('admin');
$pageTitle = 'Timetable Management';
$pageSubtitle = 'Manage class schedules';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'add') {
        // Check schedule conflict
        $conflict = $db->count("SELECT COUNT(*) FROM timetable WHERE teacher_id=:t AND day_of_week=:d AND status='active' AND ((start_time < :et AND end_time > :st))",
            ['t'=>(int)$_POST['teacher_id'],'d'=>$_POST['day'],'st'=>$_POST['start_time'],'et'=>$_POST['end_time']]);
        if ($conflict) { echo json_encode(['success'=>false,'message'=>'Schedule conflict: Teacher already has a class at this time']); exit; }
        
        $roomConflict = $db->count("SELECT COUNT(*) FROM timetable WHERE room=:r AND day_of_week=:d AND status='active' AND ((start_time < :et AND end_time > :st))",
            ['r'=>sanitize($_POST['room']),'d'=>$_POST['day'],'st'=>$_POST['start_time'],'et'=>$_POST['end_time']]);
        if ($roomConflict) { echo json_encode(['success'=>false,'message'=>'Schedule conflict: Room already booked at this time']); exit; }
        
        $db->insert("INSERT INTO timetable (subject_id,teacher_id,day_of_week,start_time,end_time,room,semester,course_id,academic_year) VALUES(:s,:t,:d,:st,:et,:r,:sem,:c,:ay)",
            ['s'=>(int)$_POST['subject_id'],'t'=>(int)$_POST['teacher_id'],'d'=>$_POST['day'],'st'=>$_POST['start_time'],'et'=>$_POST['end_time'],
             'r'=>sanitize($_POST['room']),'sem'=>(int)$_POST['semester'],'c'=>(int)$_POST['course_id'],'ay'=>getSettingValue('academic_year')]);
        echo json_encode(['success'=>true,'message'=>'Timetable entry added']); exit;
    }
    if ($_POST['action'] === 'delete') {
        $db->execute("DELETE FROM timetable WHERE id=:id",['id'=>(int)$_POST['tt_id']]);
        echo json_encode(['success'=>true,'message'=>'Entry deleted']); exit;
    }
}

$courseFilter = (int)($_GET['course'] ?? 0);
$semFilter = (int)($_GET['sem'] ?? 0);

$where = "tt.status='active'";
$params = [];
if ($courseFilter) { $where .= " AND tt.course_id=:c"; $params['c'] = $courseFilter; }
if ($semFilter) { $where .= " AND tt.semester=:s"; $params['s'] = $semFilter; }

$entries = $db->select("SELECT tt.*, sub.name as subject_name, sub.code as subject_code, 
    CONCAT(t.first_name,' ',t.last_name) as teacher_name, c.name as course_name, c.code as course_code
    FROM timetable tt JOIN subjects sub ON tt.subject_id=sub.id JOIN teachers t ON tt.teacher_id=t.id JOIN courses c ON tt.course_id=c.id
    WHERE $where ORDER BY FIELD(tt.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), tt.start_time", $params);

$courses = $db->select("SELECT * FROM courses WHERE status='active'");
$subjects = $db->select("SELECT s.id, s.name, s.code, s.course_id, s.semester FROM subjects s WHERE s.status='active'");
$teachers = $db->select("SELECT id, CONCAT(first_name,' ',last_name) as name FROM teachers");
$days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];

require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <div class="card mb-4"><div class="card-body">
                <form method="GET" class="d-flex gap-3 align-center flex-wrap">
                    <select name="course" class="form-control" style="width:auto;"><option value="">All Courses</option><?php foreach($courses as $c):?><option value="<?php echo $c['id'];?>" <?php echo $courseFilter==$c['id']?'selected':'';?>><?php echo sanitizeOutput($c['name']);?></option><?php endforeach;?></select>
                    <select name="sem" class="form-control" style="width:auto;"><option value="">All Semesters</option><?php for($i=1;$i<=8;$i++):?><option value="<?php echo $i;?>" <?php echo $semFilter==$i?'selected':'';?>>Sem <?php echo $i;?></option><?php endfor;?></select>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Filter</button>
                    <button type="button" class="btn btn-success btn-sm" data-modal="addTTModal"><i class="fas fa-plus"></i> Add Entry</button>
                </form>
            </div></div>
            
            <div class="card"><div class="card-body" style="padding:0;"><div class="table-responsive"><table class="data-table">
                <thead><tr><th>Day</th><th>Time</th><th>Subject</th><th>Teacher</th><th>Room</th><th>Course</th><th>Sem</th><th>Actions</th></tr></thead>
                <tbody>
                <?php $currentDay = ''; foreach($entries as $e): ?>
                <?php if ($e['day_of_week'] !== $currentDay): $currentDay = $e['day_of_week']; ?>
                <tr style="background:var(--primary-50);"><td colspan="8" class="fw-bold" style="color:var(--primary);font-size:0.9rem;"><i class="fas fa-calendar-day mr-2"></i><?php echo $currentDay; ?></td></tr>
                <?php endif; ?>
                <tr id="tt-<?php echo $e['id'];?>">
                    <td></td>
                    <td class="fw-semibold"><?php echo date('h:i A',strtotime($e['start_time'])).' - '.date('h:i A',strtotime($e['end_time']));?></td>
                    <td><span class="badge badge-primary"><?php echo sanitizeOutput($e['subject_code']);?></span> <?php echo sanitizeOutput($e['subject_name']);?></td>
                    <td><?php echo sanitizeOutput($e['teacher_name']);?></td>
                    <td><i class="fas fa-map-marker-alt mr-1 text-muted"></i><?php echo sanitizeOutput($e['room']);?></td>
                    <td><?php echo sanitizeOutput($e['course_code']);?></td>
                    <td>Sem <?php echo $e['semester'];?></td>
                    <td><button class="btn btn-sm btn-danger" onclick="deleteTT(<?php echo $e['id'];?>)"><i class="fas fa-trash"></i></button></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div></div></div>
        </div>
    </main>
</div>

<div class="modal-overlay" id="addTTModal"><div class="modal" style="max-width:600px;">
    <div class="modal-header"><h3>Add Timetable Entry</h3><button class="modal-close"><i class="fas fa-times"></i></button></div>
    <form id="addTTForm"><div class="modal-body"><input type="hidden" name="action" value="add">
        <div class="grid-2">
            <div class="form-group"><label>Course *</label><select name="course_id" class="form-control" required><option value="">Select</option><?php foreach($courses as $c):?><option value="<?php echo $c['id'];?>"><?php echo sanitizeOutput($c['name']);?></option><?php endforeach;?></select></div>
            <div class="form-group"><label>Semester *</label><select name="semester" class="form-control" required><?php for($i=1;$i<=8;$i++):?><option value="<?php echo $i;?>">Sem <?php echo $i;?></option><?php endfor;?></select></div>
            <div class="form-group"><label>Subject *</label><select name="subject_id" class="form-control" required><option value="">Select</option><?php foreach($subjects as $s):?><option value="<?php echo $s['id'];?>"><?php echo sanitizeOutput($s['name'].' ('.$s['code'].')');?></option><?php endforeach;?></select></div>
            <div class="form-group"><label>Teacher *</label><select name="teacher_id" class="form-control" required><option value="">Select</option><?php foreach($teachers as $t):?><option value="<?php echo $t['id'];?>"><?php echo sanitizeOutput($t['name']);?></option><?php endforeach;?></select></div>
            <div class="form-group"><label>Day *</label><select name="day" class="form-control" required><?php foreach($days as $d):?><option value="<?php echo $d;?>"><?php echo $d;?></option><?php endforeach;?></select></div>
            <div class="form-group"><label>Room *</label><input type="text" name="room" class="form-control" required placeholder="e.g. Room 301"></div>
            <div class="form-group"><label>Start Time *</label><input type="time" name="start_time" class="form-control" required></div>
            <div class="form-group"><label>End Time *</label><input type="time" name="end_time" class="form-control" required></div>
        </div>
    </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close>Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button></div></form>
</div></div>

<script>
document.getElementById('addTTForm').addEventListener('submit',async function(e){e.preventDefault();const r=await CMS.ajax('timetable.php',{body:new FormData(this)});if(r.success){CMS.showToast(r.message,'success');setTimeout(()=>location.reload(),1000);}else CMS.showToast(r.message,'danger');});
function deleteTT(id){CMS.confirm('Delete this entry?',async()=>{const fd=new FormData();fd.append('action','delete');fd.append('tt_id',id);const r=await CMS.ajax('timetable.php',{body:fd});if(r.success){CMS.showToast(r.message,'success');document.getElementById('tt-'+id)?.remove();}});}
</script>
<?php require_once '../includes/footer.php'; ?>
