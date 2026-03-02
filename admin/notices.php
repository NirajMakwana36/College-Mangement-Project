<?php
/**
 * Admin - Notice Management
 */
require_once '../includes/auth.php';
$auth->requireLogin('admin');
$pageTitle = 'Notice Management';
$pageSubtitle = 'Manage announcements';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    if ($action === 'add') {
        $filePath = null;
        if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['file'], UPLOAD_NOTICES);
            if ($upload['success']) $filePath = $upload['filename'];
        }
        $db->insert("INSERT INTO notices (title,content,type,target_audience,department_id,file_path,is_public,published,publish_date,created_by) VALUES(:t,:c,:ty,:ta,:d,:f,:ip,:p,:pd,:cb)",
            ['t'=>sanitize($_POST['title']),'c'=>$_POST['content'],'ty'=>sanitize($_POST['type']),
             'ta'=>sanitize($_POST['target_audience']),'d'=>$_POST['department_id']?(int)$_POST['department_id']:null,
             'f'=>$filePath,'ip'=>isset($_POST['is_public'])?1:0,'p'=>1,
             'pd'=>$_POST['publish_date']?:date('Y-m-d H:i:s'),'cb'=>$_SESSION['user_id']]);
        echo json_encode(['success'=>true,'message'=>'Notice published']);exit;
    }
    if ($action === 'delete') {
        $db->execute("DELETE FROM notices WHERE id=:id",['id'=>(int)$_POST['notice_id']]);
        echo json_encode(['success'=>true,'message'=>'Notice deleted']);exit;
    }
}

$notices = $db->select("SELECT n.*, u.username as author FROM notices n JOIN users u ON n.created_by=u.id ORDER BY n.created_at DESC");
$departments = $db->select("SELECT * FROM departments WHERE status='active'");
require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <div class="d-flex justify-between align-center mb-4">
                <h2>Notices (<?php echo count($notices); ?>)</h2>
                <button class="btn btn-success" data-modal="addNoticeModal"><i class="fas fa-plus"></i> Create Notice</button>
            </div>
            <div class="grid-2">
                <?php foreach($notices as $n): ?>
                <div class="card" id="notice-<?php echo $n['id']; ?>">
                    <div class="card-header">
                        <div>
                            <span class="badge badge-<?php echo $n['type']==='urgent'?'danger':($n['type']==='exam'?'warning':($n['type']==='event'?'info':'primary'));?>"><?php echo ucfirst($n['type']); ?></span>
                            <?php if($n['is_public']):?><span class="badge badge-success ml-2">Public</span><?php endif;?>
                        </div>
                        <small class="text-muted"><?php echo formatDateTime($n['created_at']); ?></small>
                    </div>
                    <div class="card-body">
                        <h3 style="font-size:1rem;" class="mb-2"><?php echo sanitizeOutput($n['title']); ?></h3>
                        <p style="font-size:0.85rem;" class="text-muted mb-3"><?php echo sanitizeOutput(substr($n['content'],0,200)); ?>...</p>
                        <div class="d-flex justify-between align-center">
                            <small class="text-muted"><i class="fas fa-user mr-1"></i><?php echo sanitizeOutput($n['author']); ?> | <i class="fas fa-users mr-1"></i><?php echo ucfirst($n['target_audience']); ?></small>
                            <button class="btn btn-sm btn-danger" onclick="deleteNotice(<?php echo $n['id']; ?>)"><i class="fas fa-trash"></i></button>
                        </div>
                        <?php if($n['file_path']):?>
                        <div class="mt-2"><a href="<?php echo UPLOADS_URL.'/notices/'.$n['file_path'];?>" target="_blank" class="btn btn-sm btn-outline"><i class="fas fa-download"></i> Attachment</a></div>
                        <?php endif;?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
</div>

<div class="modal-overlay" id="addNoticeModal"><div class="modal" style="max-width:600px;">
    <div class="modal-header"><h3>Create Notice</h3><button class="modal-close"><i class="fas fa-times"></i></button></div>
    <form id="addNoticeForm" enctype="multipart/form-data"><div class="modal-body"><input type="hidden" name="action" value="add">
        <div class="form-group"><label>Title *</label><input type="text" name="title" class="form-control" required></div>
        <div class="form-group"><label>Content *</label><textarea name="content" class="form-control" rows="4" required></textarea></div>
        <div class="grid-2">
            <div class="form-group"><label>Type</label><select name="type" class="form-control"><option value="general">General</option><option value="academic">Academic</option><option value="exam">Exam</option><option value="event">Event</option><option value="urgent">Urgent</option></select></div>
            <div class="form-group"><label>Target Audience</label><select name="target_audience" class="form-control"><option value="all">All</option><option value="students">Students</option><option value="teachers">Teachers</option><option value="department">Specific Department</option></select></div>
            <div class="form-group"><label>Department (if specific)</label><select name="department_id" class="form-control"><option value="">All</option><?php foreach($departments as $d):?><option value="<?php echo $d['id'];?>"><?php echo sanitizeOutput($d['name']);?></option><?php endforeach;?></select></div>
            <div class="form-group"><label>Publish Date</label><input type="datetime-local" name="publish_date" class="form-control"></div>
        </div>
        <div class="form-group"><div class="form-check"><input type="checkbox" name="is_public" id="is_public" value="1"><label for="is_public">Show on public website</label></div></div>
        <div class="form-group"><label>Attachment (optional)</label><input type="file" name="file" class="form-control"></div>
    </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close>Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-bullhorn"></i> Publish</button></div></form>
</div></div>

<script>
document.getElementById('addNoticeForm').addEventListener('submit',async function(e){e.preventDefault();const r=await CMS.ajax('notices.php',{body:new FormData(this)});if(r.success){CMS.showToast(r.message,'success');setTimeout(()=>location.reload(),1000);}else CMS.showToast(r.message,'danger');});
function deleteNotice(id){CMS.confirm('Delete this notice?',async()=>{const fd=new FormData();fd.append('action','delete');fd.append('notice_id',id);const r=await CMS.ajax('notices.php',{body:fd});if(r.success){CMS.showToast(r.message,'success');document.getElementById('notice-'+id)?.remove();}});}
</script>
<?php require_once '../includes/footer.php'; ?>
