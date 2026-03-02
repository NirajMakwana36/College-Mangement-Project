<?php
require_once '../includes/auth.php';
$auth->requireLogin('teacher');
$pageTitle = 'Announcements';
$pageSubtitle = 'Send class notices';
$teacherId = $_SESSION['teacher_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'create') {
        $db->insert("INSERT INTO notices (title,content,type,target_audience,is_public,published,created_by) VALUES(:t,:c,'academic','students',0,1,:cb)",
            ['t'=>sanitize($_POST['title']),'c'=>$_POST['content'],'cb'=>$_SESSION['user_id']]);
        echo json_encode(['success'=>true,'message'=>'Announcement published']);exit;
    }
}

$notices = $db->select("SELECT * FROM notices WHERE created_by=:u ORDER BY created_at DESC",['u'=>$_SESSION['user_id']]);
require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <div class="d-flex justify-between align-center mb-4"><h2>My Announcements</h2>
                <button class="btn btn-success" data-modal="createNoticeModal"><i class="fas fa-plus"></i> New Announcement</button></div>
            <?php foreach($notices as $n):?>
            <div class="card mb-3">
                <div class="card-body">
                    <div class="d-flex justify-between align-center mb-2">
                        <span class="badge badge-primary"><?php echo ucfirst($n['type']);?></span>
                        <small class="text-muted"><?php echo formatDateTime($n['created_at']);?></small>
                    </div>
                    <h3 style="font-size:1rem;" class="mb-2"><?php echo sanitizeOutput($n['title']);?></h3>
                    <p class="text-muted" style="font-size:0.875rem;"><?php echo nl2br(sanitizeOutput($n['content']));?></p>
                </div>
            </div>
            <?php endforeach;?>
        </div>
    </main>
</div>

<div class="modal-overlay" id="createNoticeModal"><div class="modal">
    <div class="modal-header"><h3>New Announcement</h3><button class="modal-close"><i class="fas fa-times"></i></button></div>
    <form id="noticeForm"><div class="modal-body"><input type="hidden" name="action" value="create">
        <div class="form-group"><label>Title *</label><input type="text" name="title" class="form-control" required></div>
        <div class="form-group"><label>Content *</label><textarea name="content" class="form-control" rows="5" required></textarea></div>
    </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close>Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-bullhorn"></i> Publish</button></div></form>
</div></div>

<script>
document.getElementById('noticeForm').addEventListener('submit',async function(e){e.preventDefault();const r=await CMS.ajax('notices.php',{body:new FormData(this)});if(r.success){CMS.showToast(r.message,'success');setTimeout(()=>location.reload(),1000);}});
</script>
<?php require_once '../includes/footer.php'; ?>
