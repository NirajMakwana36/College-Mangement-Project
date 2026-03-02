<?php
require_once '../includes/auth.php';
$auth->requireLogin('admin');
$pageTitle = 'Messages';
$pageSubtitle = 'Communication center';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'send') {
        $db->insert("INSERT INTO messages (sender_id,receiver_id,subject,body) VALUES(:s,:r,:sub,:b)",
            ['s'=>$_SESSION['user_id'],'r'=>(int)$_POST['receiver_id'],'sub'=>sanitize($_POST['subject']),'b'=>$_POST['body']]);
        echo json_encode(['success'=>true,'message'=>'Message sent']);exit;
    }
    if ($_POST['action'] === 'mark_read') {
        $db->execute("UPDATE messages SET is_read=1, read_at=NOW() WHERE id=:id AND receiver_id=:r",
            ['id'=>(int)$_POST['message_id'],'r'=>$_SESSION['user_id']]);
        echo json_encode(['success'=>true]);exit;
    }
}

$inbox = $db->select("SELECT m.*, u.username as sender_name, u.role as sender_role FROM messages m JOIN users u ON m.sender_id=u.id WHERE m.receiver_id=:r ORDER BY m.created_at DESC",['r'=>$_SESSION['user_id']]);
$sent = $db->select("SELECT m.*, u.username as receiver_name FROM messages m JOIN users u ON m.receiver_id=u.id WHERE m.sender_id=:s ORDER BY m.created_at DESC",['s'=>$_SESSION['user_id']]);
$users = $db->select("SELECT id, username, email, role FROM users WHERE id != :me ORDER BY role, username",['me'=>$_SESSION['user_id']]);
require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <div class="d-flex justify-between align-center mb-4">
                <h2>Messages</h2>
                <button class="btn btn-success" data-modal="composeModal"><i class="fas fa-pen"></i> Compose</button>
            </div>
            
            <div class="tabs-wrapper">
                <div class="tabs">
                    <button class="tab-item active" data-tab="inboxTab">Inbox (<?php echo count($inbox);?>)</button>
                    <button class="tab-item" data-tab="sentTab">Sent (<?php echo count($sent);?>)</button>
                </div>
                <div class="tab-content active" id="inboxTab">
                    <?php foreach($inbox as $m): ?>
                    <div class="card mb-2" style="<?php echo !$m['is_read']?'border-left:3px solid var(--primary);':'';?>">
                        <div class="card-body" style="padding:14px 20px;">
                            <div class="d-flex justify-between align-center mb-1">
                                <div class="d-flex align-center gap-2">
                                    <div class="avatar avatar-sm" style="background:linear-gradient(135deg,var(--primary),var(--accent));"><?php echo strtoupper(substr($m['sender_name'],0,1));?></div>
                                    <div><div class="fw-semibold" style="font-size:0.875rem;"><?php echo sanitizeOutput($m['sender_name']);?></div><div class="text-muted" style="font-size:0.7rem;"><?php echo ucfirst($m['sender_role']);?></div></div>
                                </div>
                                <small class="text-muted"><?php echo timeAgo($m['created_at']);?></small>
                            </div>
                            <h4 style="font-size:0.875rem;" class="mb-1"><?php echo sanitizeOutput($m['subject']);?></h4>
                            <p class="text-muted" style="font-size:0.8rem;"><?php echo sanitizeOutput(substr($m['body'],0,150));?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if(empty($inbox)):?><div class="empty-state"><i class="fas fa-inbox"></i><h3>No messages</h3></div><?php endif;?>
                </div>
                <div class="tab-content" id="sentTab">
                    <?php foreach($sent as $m): ?>
                    <div class="card mb-2"><div class="card-body" style="padding:14px 20px;">
                        <div class="d-flex justify-between align-center mb-1">
                            <span class="fw-semibold" style="font-size:0.875rem;">To: <?php echo sanitizeOutput($m['receiver_name']);?></span>
                            <small class="text-muted"><?php echo timeAgo($m['created_at']);?></small>
                        </div>
                        <h4 style="font-size:0.875rem;" class="mb-1"><?php echo sanitizeOutput($m['subject']);?></h4>
                        <p class="text-muted" style="font-size:0.8rem;"><?php echo sanitizeOutput(substr($m['body'],0,150));?></p>
                    </div></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<div class="modal-overlay" id="composeModal"><div class="modal">
    <div class="modal-header"><h3>Compose Message</h3><button class="modal-close"><i class="fas fa-times"></i></button></div>
    <form id="composeForm"><div class="modal-body"><input type="hidden" name="action" value="send">
        <div class="form-group"><label>To *</label><select name="receiver_id" class="form-control" required><option value="">Select recipient</option>
            <?php foreach($users as $u):?><option value="<?php echo $u['id'];?>"><?php echo sanitizeOutput($u['username'].' ('.$u['role'].')');?></option><?php endforeach;?></select></div>
        <div class="form-group"><label>Subject *</label><input type="text" name="subject" class="form-control" required></div>
        <div class="form-group"><label>Message *</label><textarea name="body" class="form-control" rows="5" required></textarea></div>
    </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close>Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Send</button></div></form>
</div></div>

<script>
document.getElementById('composeForm').addEventListener('submit',async function(e){e.preventDefault();const r=await CMS.ajax('messages.php',{body:new FormData(this)});if(r.success){CMS.showToast(r.message,'success');setTimeout(()=>location.reload(),1000);}else CMS.showToast(r.message,'danger');});
</script>
<?php require_once '../includes/footer.php'; ?>
