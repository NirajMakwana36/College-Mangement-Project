<?php
require_once '../includes/auth.php';
$auth->requireLogin('teacher');
$pageTitle = 'My Profile';
$pageSubtitle = 'View and edit your profile';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'update_profile') {
        $db->execute("UPDATE teachers SET phone=:ph, bio=:bio, qualification=:q, specialization=:sp WHERE id=:id",
            ['ph'=>sanitize($_POST['phone']),'bio'=>$_POST['bio'],'q'=>sanitize($_POST['qualification']),
             'sp'=>sanitize($_POST['specialization']),'id'=>$_SESSION['teacher_id']]);
        
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['photo'], UPLOAD_PHOTOS, ALLOWED_IMAGE_TYPES);
            if ($upload['success']) {
                $db->execute("UPDATE users SET profile_photo=:p WHERE id=:id",['p'=>$upload['filename'],'id'=>$_SESSION['user_id']]);
                $_SESSION['profile_photo'] = $upload['filename'];
            }
        }
        echo json_encode(['success'=>true,'message'=>'Profile updated']);exit;
    }
    if ($_POST['action'] === 'change_password') {
        $result = $auth->changePassword($_SESSION['user_id'], $_POST['current_password'], $_POST['new_password']);
        echo json_encode($result);exit;
    }
}

$teacher = $db->selectOne("SELECT t.*, u.email, u.username, u.profile_photo, d.name as dept_name FROM teachers t JOIN users u ON t.user_id=u.id JOIN departments d ON t.department_id=d.id WHERE t.id=:id",['id'=>$_SESSION['teacher_id']]);
require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <div class="grid-2">
                <div class="card">
                    <div class="card-header"><h3><i class="fas fa-user mr-2"></i>Profile Information</h3></div>
                    <form id="profileForm" enctype="multipart/form-data"><div class="card-body"><input type="hidden" name="action" value="update_profile">
                        <div class="text-center mb-4">
                            <div class="avatar avatar-xl" style="margin:0 auto;background:linear-gradient(135deg,var(--primary),var(--accent));">
                                <?php if($teacher['profile_photo']):?><img src="<?php echo UPLOADS_URL.'/photos/'.$teacher['profile_photo'];?>" alt=""><?php else: echo strtoupper(substr($teacher['first_name'],0,1)); endif;?>
                            </div>
                            <input type="file" name="photo" class="form-control mt-2" accept="image/*">
                        </div>
                        <div class="grid-2">
                            <div class="form-group"><label>Name</label><input type="text" class="form-control" value="<?php echo sanitizeOutput($teacher['first_name'].' '.$teacher['last_name']);?>" disabled></div>
                            <div class="form-group"><label>Employee ID</label><input type="text" class="form-control" value="<?php echo sanitizeOutput($teacher['employee_id']);?>" disabled></div>
                            <div class="form-group"><label>Email</label><input type="text" class="form-control" value="<?php echo sanitizeOutput($teacher['email']);?>" disabled></div>
                            <div class="form-group"><label>Department</label><input type="text" class="form-control" value="<?php echo sanitizeOutput($teacher['dept_name']);?>" disabled></div>
                            <div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control" value="<?php echo sanitizeOutput($teacher['phone']??'');?>"></div>
                            <div class="form-group"><label>Designation</label><input type="text" class="form-control" value="<?php echo sanitizeOutput($teacher['designation']??'');?>" disabled></div>
                            <div class="form-group"><label>Qualification</label><input type="text" name="qualification" class="form-control" value="<?php echo sanitizeOutput($teacher['qualification']??'');?>"></div>
                            <div class="form-group"><label>Specialization</label><input type="text" name="specialization" class="form-control" value="<?php echo sanitizeOutput($teacher['specialization']??'');?>"></div>
                        </div>
                        <div class="form-group"><label>Bio</label><textarea name="bio" class="form-control" rows="3"><?php echo sanitizeOutput($teacher['bio']??'');?></textarea></div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Profile</button>
                    </div></form>
                </div>
                <div class="card">
                    <div class="card-header"><h3><i class="fas fa-lock mr-2"></i>Change Password</h3></div>
                    <form id="passForm"><div class="card-body"><input type="hidden" name="action" value="change_password">
                        <div class="form-group"><label>Current Password</label><input type="password" name="current_password" class="form-control" required></div>
                        <div class="form-group"><label>New Password</label><input type="password" name="new_password" class="form-control" required minlength="6"></div>
                        <div class="form-group"><label>Confirm Password</label><input type="password" name="confirm_password" class="form-control" required></div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-key"></i> Change Password</button>
                    </div></form>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
document.getElementById('profileForm').addEventListener('submit',async function(e){e.preventDefault();const r=await CMS.ajax('profile.php',{body:new FormData(this)});CMS.showToast(r.message,r.success?'success':'danger');});
document.getElementById('passForm').addEventListener('submit',async function(e){e.preventDefault();const fd=new FormData(this);if(fd.get('new_password')!==fd.get('confirm_password')){CMS.showToast('Passwords do not match','danger');return;}const r=await CMS.ajax('profile.php',{body:fd});CMS.showToast(r.message,r.success?'success':'danger');if(r.success)this.reset();});
</script>
<?php require_once '../includes/footer.php'; ?>
