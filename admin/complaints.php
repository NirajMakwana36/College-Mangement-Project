<?php
require_once '../includes/auth.php';
$auth->requireLogin('admin');
$pageTitle = 'Complaints';
$pageSubtitle = 'Student grievance management';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'respond') {
        $status = sanitize($_POST['status']);
        $response = sanitize($_POST['response']);
        $complaintId = (int)$_POST['complaint_id'];
        
        // Update complaint with conditional logic fixed for PDO
        if ($status === 'resolved') {
            $db->execute("UPDATE complaints SET status=:s, admin_response=:r, resolved_at=NOW(), updated_at=NOW() WHERE id=:id",
                ['s'=>$status,'r'=>$response,'id'=>$complaintId]);
        } else {
            $db->execute("UPDATE complaints SET status=:s, admin_response=:r, updated_at=NOW() WHERE id=:id",
                ['s'=>$status,'r'=>$response,'id'=>$complaintId]);
        }
        echo json_encode(['success'=>true,'message'=>'Response saved successfully']);exit;
    }
}

$statusFilter = sanitize($_GET['status'] ?? '');
$where = "1=1"; $params = [];
if ($statusFilter) { $where .= " AND c.status=:s"; $params['s'] = $statusFilter; }

$complaints = $db->select("SELECT c.*, CONCAT(s.first_name,' ',s.last_name) as student_name, s.enrollment_no, d.name as dept_name
    FROM complaints c JOIN students s ON c.student_id=s.id JOIN departments d ON s.department_id=d.id WHERE $where ORDER BY c.created_at DESC", $params);
require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <div class="card mb-4"><div class="card-body">
                <form method="GET" class="d-flex gap-3 align-center">
                    <select name="status" class="form-control" style="width:auto;"><option value="">All Statuses</option><option value="pending" <?php echo $statusFilter==='pending'?'selected':'';?>>Pending</option><option value="in_progress" <?php echo $statusFilter==='in_progress'?'selected':'';?>>In Progress</option><option value="resolved" <?php echo $statusFilter==='resolved'?'selected':'';?>>Resolved</option><option value="rejected" <?php echo $statusFilter==='rejected'?'selected':'';?>>Rejected</option></select>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Filter</button>
                </form>
            </div></div>

            <?php foreach($complaints as $c): ?>
            <div class="card mb-3" id="complaint-<?php echo $c['id'];?>">
                <div class="card-header">
                    <div>
                        <span class="badge badge-<?php echo $c['priority']==='urgent'?'danger':($c['priority']==='high'?'warning':($c['priority']==='medium'?'info':'success'));?>"><?php echo ucfirst($c['priority']);?></span>
                        <span class="badge badge-<?php echo $c['status']==='resolved'?'success':($c['status']==='pending'?'warning':($c['status']==='rejected'?'danger':'info'));?> ml-2"><?php echo ucfirst(str_replace('_',' ',$c['status']));?></span>
                        <span class="text-muted ml-2" style="font-size:0.8rem;">#<?php echo $c['complaint_no'];?></span>
                    </div>
                    <small class="text-muted"><?php echo formatDateTime($c['created_at']);?></small>
                </div>
                <div class="card-body">
                    <h4 class="mb-2"><?php echo sanitizeOutput($c['subject']);?></h4>
                    <p class="text-muted mb-3" style="font-size:0.875rem;"><?php echo nl2br(sanitizeOutput($c['description']));?></p>
                    <div class="d-flex gap-3 mb-3" style="font-size:0.8rem;">
                        <span><i class="fas fa-user mr-1"></i><?php echo sanitizeOutput($c['student_name']);?></span>
                        <span><i class="fas fa-id-card mr-1"></i><?php echo $c['enrollment_no'];?></span>
                        <span><i class="fas fa-building mr-1"></i><?php echo sanitizeOutput($c['dept_name']);?></span>
                    </div>
                    <?php if($c['admin_response']):?>
                    <div class="alert alert-info"><i class="fas fa-reply mr-2"></i><strong>Admin Response:</strong> <?php echo nl2br(sanitizeOutput($c['admin_response']));?></div>
                    <?php endif;?>
                    <?php if($c['status']!=='resolved' && $c['status']!=='rejected'):?>
                    <form onsubmit="respondComplaint(event,<?php echo $c['id'];?>)" class="mt-3">
                        <div class="grid-2">
                            <div class="form-group"><label>Update Status</label>
                                <select name="status" class="form-control"><option value="in_progress">In Progress</option><option value="resolved">Resolved</option><option value="rejected">Rejected</option></select>
                            </div>
                        </div>
                        <div class="form-group"><label>Response</label><textarea name="response" class="form-control" rows="2" placeholder="Type your response..."></textarea></div>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-paper-plane"></i> Send Response</button>
                    </form>
                    <?php endif;?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if(empty($complaints)):?>
            <div class="card"><div class="empty-state"><i class="fas fa-check-circle text-success"></i><h3>No complaints</h3><p>All clear!</p></div></div>
            <?php endif;?>
        </div>
    </main>
</div>

<script>
async function respondComplaint(e,id){e.preventDefault();const form=e.target;const fd=new FormData(form);fd.append('action','respond');fd.append('complaint_id',id);
const r=await CMS.ajax('complaints.php',{body:fd});if(r.success){CMS.showToast(r.message,'success');setTimeout(()=>location.reload(),1000);}else CMS.showToast(r.message,'danger');}
</script>
<?php require_once '../includes/footer.php'; ?>
