<?php
require_once '../includes/auth.php';
$auth->requireLogin('student');
$pageTitle = 'My Profile';
$pageSubtitle = 'Personal information';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'update') {
        $db->execute("UPDATE students SET phone=:ph, address=:addr, city=:city, state=:state, guardian_name=:gn, guardian_phone=:gp WHERE id=:id",
            ['ph'=>sanitize($_POST['phone']),'addr'=>sanitize($_POST['address']),'city'=>sanitize($_POST['city']),
             'state'=>sanitize($_POST['state']),'gn'=>sanitize($_POST['guardian_name']),'gp'=>sanitize($_POST['guardian_phone']),'id'=>$_SESSION['student_id']]);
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

$student = $db->selectOne("SELECT s.*, u.email, u.username, u.profile_photo, d.name as dept_name, d.code as dept_code
    FROM students s JOIN users u ON s.user_id=u.id JOIN departments d ON s.department_id=d.id WHERE s.id=:id",['id'=>$_SESSION['student_id']]);
require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <div class="grid-2">
                <div class="card">
                    <div class="card-header"><h3><i class="fas fa-user mr-2"></i>Profile</h3></div>
                    <form id="profileForm" enctype="multipart/form-data"><div class="card-body"><input type="hidden" name="action" value="update">
                        <div class="text-center mb-4">
                            <div class="avatar avatar-xl" style="margin:0 auto;background:linear-gradient(135deg,#8b5cf6,#a78bfa);">
                                <?php if($student['profile_photo']):?><img src="<?php echo UPLOADS_URL.'/photos/'.$student['profile_photo'];?>"><?php else: echo strtoupper(substr($student['first_name'],0,1));endif;?>
                            </div>
                            <h3 class="mt-2"><?php echo sanitizeOutput($student['first_name'].' '.$student['last_name']);?></h3>
                            <p class="text-muted"><?php echo $student['enrollment_no'];?></p>
                            <input type="file" name="photo" class="form-control mt-2" accept="image/*">
                        </div>
                        <div class="grid-2">
                            <div class="form-group"><label>Email</label><input type="text" class="form-control" value="<?php echo sanitizeOutput($student['email']);?>" disabled></div>
                            <div class="form-group"><label>Department</label><input type="text" class="form-control" value="<?php echo sanitizeOutput($student['dept_name']);?>" disabled></div>
                            <div class="form-group"><label>Semester</label><input type="text" class="form-control" value="Semester <?php echo $student['semester'];?>" disabled></div>
                            <div class="form-group"><label>Admission Year</label><input type="text" class="form-control" value="<?php echo $student['admission_year'];?>" disabled></div>
                            <div class="form-group"><label>Gender</label><input type="text" class="form-control" value="<?php echo ucfirst($student['gender']);?>" disabled></div>
                            <div class="form-group"><label>DOB</label><input type="text" class="form-control" value="<?php echo formatDate($student['dob']);?>" disabled></div>
                            <div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control" value="<?php echo sanitizeOutput($student['phone']??'');?>"></div>
                            <div class="form-group"><label>Guardian Name</label><input type="text" name="guardian_name" class="form-control" value="<?php echo sanitizeOutput($student['guardian_name']??'');?>"></div>
                            <div class="form-group"><label>Guardian Phone</label><input type="text" name="guardian_phone" class="form-control" value="<?php echo sanitizeOutput($student['guardian_phone']??'');?>"></div>
                        </div>
                        <div class="form-group"><label>Address</label><textarea name="address" class="form-control" rows="2"><?php echo sanitizeOutput($student['address']??'');?></textarea></div>
                        <div class="grid-2">
                            <div class="form-group"><label>City</label><input type="text" name="city" class="form-control" value="<?php echo sanitizeOutput($student['city']??'');?>"></div>
                            <div class="form-group"><label>State</label><input type="text" name="state" class="form-control" value="<?php echo sanitizeOutput($student['state']??'');?>"></div>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                    </div></form>
                </div>
                <div class="card">
                    <div class="card-header"><h3><i class="fas fa-lock mr-2"></i>Change Password</h3></div>
                    <form id="passForm"><div class="card-body"><input type="hidden" name="action" value="change_password">
                        <div class="form-group"><label>Current Password</label><input type="password" name="current_password" class="form-control" required></div>
                        <div class="form-group"><label>New Password</label><input type="password" name="new_password" class="form-control" required minlength="6"></div>
                        <div class="form-group"><label>Confirm</label><input type="password" name="confirm_password" class="form-control" required></div>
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
