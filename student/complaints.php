<?php
require_once '../includes/auth.php';
$auth->requireLogin('student');
$pageTitle = 'Complaints';
$pageSubtitle = 'Submit grievances';
$studentId = $_SESSION['student_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'submit') {
        $complaintNo = 'CMP' . date('Ymd') . rand(100,999);
        $db->insert("INSERT INTO complaints (complaint_no,student_id,subject,description,category,priority) VALUES(:cn,:s,:sub,:d,:c,:p)",
            ['cn'=>$complaintNo,'s'=>$studentId,'sub'=>sanitize($_POST['subject']),'d'=>$_POST['description'],
             'c'=>sanitize($_POST['category']),'p'=>sanitize($_POST['priority'])]);
        echo json_encode(['success'=>true,'message'=>"Complaint #$complaintNo submitted"]);exit;
    }
}

$complaints = $db->select("SELECT * FROM complaints WHERE student_id=:s ORDER BY created_at DESC",['s'=>$studentId]);
require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <div class="d-flex justify-between align-center mb-4"><h2>My Complaints</h2>
                <button class="btn btn-success" data-modal="newComplaintModal"><i class="fas fa-plus"></i> New Complaint</button></div>
            <?php foreach($complaints as $c):?>
            <div class="card mb-3"><div class="card-body">
                <div class="d-flex justify-between align-center mb-2">
                    <div>
                        <span class="badge badge-<?php echo $c['status']==='resolved'?'success':($c['status']==='pending'?'warning':($c['status']==='rejected'?'danger':'info'));?>"><?php echo ucfirst(str_replace('_',' ',$c['status']));?></span>
                        <span class="badge badge-<?php echo $c['priority']==='urgent'?'danger':($c['priority']==='high'?'warning':'info');?> ml-1"><?php echo ucfirst($c['priority']);?></span>
                        <code class="ml-2">#<?php echo $c['complaint_no'];?></code>
                    </div>
                    <small class="text-muted"><?php echo formatDateTime($c['created_at']);?></small>
                </div>
                <h4 style="font-size:0.9375rem;" class="mb-2"><?php echo sanitizeOutput($c['subject']);?></h4>
                <p class="text-muted" style="font-size:0.8rem;"><?php echo nl2br(sanitizeOutput($c['description']));?></p>
                <?php if($c['admin_response']):?>
                <div class="alert alert-info mt-3" style="font-size:0.85rem;"><i class="fas fa-reply mr-2"></i><strong>Response:</strong> <?php echo nl2br(sanitizeOutput($c['admin_response']));?></div>
                <?php endif;?>
            </div></div>
            <?php endforeach;?>
            <?php if(empty($complaints)):?><div class="card"><div class="empty-state"><i class="fas fa-check-circle text-success"></i><h3>No complaints</h3></div></div><?php endif;?>
        </div>
    </main>
</div>

<div class="modal-overlay" id="newComplaintModal"><div class="modal">
    <div class="modal-header"><h3>Submit Complaint</h3><button class="modal-close"><i class="fas fa-times"></i></button></div>
    <form id="complaintForm"><div class="modal-body"><input type="hidden" name="action" value="submit">
        <div class="form-group"><label>Subject *</label><input type="text" name="subject" class="form-control" required></div>
        <div class="grid-2">
            <div class="form-group"><label>Category</label><select name="category" class="form-control"><option value="academic">Academic</option><option value="hostel">Hostel</option><option value="infrastructure">Infrastructure</option><option value="faculty">Faculty</option><option value="other">Other</option></select></div>
            <div class="form-group"><label>Priority</label><select name="priority" class="form-control"><option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option><option value="urgent">Urgent</option></select></div>
        </div>
        <div class="form-group"><label>Description *</label><textarea name="description" class="form-control" rows="4" required></textarea></div>
    </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close>Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Submit</button></div></form>
</div></div>

<script>
document.getElementById('complaintForm').addEventListener('submit',async function(e){e.preventDefault();const r=await CMS.ajax('complaints.php',{body:new FormData(this)});if(r.success){CMS.showToast(r.message,'success');setTimeout(()=>location.reload(),1000);}});
</script>
<?php require_once '../includes/footer.php'; ?>
