<?php
require_once '../includes/auth.php';
$auth->requireLogin('student');
$pageTitle = 'Notices';
$pageSubtitle = 'Campus announcements';

$notices = $db->select("SELECT n.*, u.username as author FROM notices n JOIN users u ON n.created_by=u.id WHERE n.published=1 AND (n.target_audience='all' OR n.target_audience='students') ORDER BY n.created_at DESC");
require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <?php foreach($notices as $n):?>
            <div class="card mb-3"><div class="card-body">
                <div class="d-flex justify-between align-center mb-2">
                    <div>
                        <span class="badge badge-<?php echo $n['type']==='urgent'?'danger':($n['type']==='exam'?'warning':'info');?>"><?php echo ucfirst($n['type']);?></span>
                    </div>
                    <small class="text-muted"><?php echo formatDateTime($n['created_at']);?></small>
                </div>
                <h3 style="font-size:1rem;" class="mb-2"><?php echo sanitizeOutput($n['title']);?></h3>
                <p style="font-size:0.875rem;"><?php echo nl2br(sanitizeOutput($n['content']));?></p>
                <small class="text-muted"><i class="fas fa-user mr-1"></i>By <?php echo sanitizeOutput($n['author']);?></small>
                <?php if($n['file_path']):?><a href="<?php echo UPLOADS_URL.'/notices/'.$n['file_path'];?>" target="_blank" class="btn btn-sm btn-outline ml-3"><i class="fas fa-paperclip"></i></a><?php endif;?>
            </div></div>
            <?php endforeach;?>
            <?php if(empty($notices)):?><div class="card"><div class="empty-state"><i class="fas fa-bullhorn"></i><h3>No notices</h3></div></div><?php endif;?>
        </div>
    </main>
</div>
<?php require_once '../includes/footer.php'; ?>
