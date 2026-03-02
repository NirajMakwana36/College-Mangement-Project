<?php
require_once '../includes/auth.php';
$auth->requireLogin('admin');
$pageTitle = 'Settings';
$pageSubtitle = 'System configuration';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'update_settings') {
        $keys = ['college_name','college_short_name','college_email','college_phone','college_address','college_website','academic_year','current_semester','attendance_warning_percent'];
        foreach ($keys as $key) {
            if (isset($_POST[$key])) {
                $db->execute("UPDATE settings SET setting_value=:v WHERE setting_key=:k",['v'=>sanitize($_POST[$key]),'k'=>$key]);
            }
        }
        echo json_encode(['success'=>true,'message'=>'Settings saved']);exit;
    }
    if ($_POST['action'] === 'change_password') {
        $result = $auth->changePassword($_SESSION['user_id'], $_POST['current_password'], $_POST['new_password']);
        echo json_encode($result);exit;
    }
}

$settings = $db->select("SELECT * FROM settings");
$settingsMap = [];
foreach ($settings as $s) $settingsMap[$s['setting_key']] = $s['setting_value'];
require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <div class="grid-2">
                <div class="card">
                    <div class="card-header"><h3><i class="fas fa-university mr-2"></i>College Information</h3></div>
                    <form id="settingsForm"><div class="card-body"><input type="hidden" name="action" value="update_settings">
                        <div class="form-group"><label>College Name</label><input type="text" name="college_name" class="form-control" value="<?php echo sanitizeOutput($settingsMap['college_name']??'');?>"></div>
                        <div class="form-group"><label>Short Name</label><input type="text" name="college_short_name" class="form-control" value="<?php echo sanitizeOutput($settingsMap['college_short_name']??'');?>"></div>
                        <div class="form-group"><label>Email</label><input type="email" name="college_email" class="form-control" value="<?php echo sanitizeOutput($settingsMap['college_email']??'');?>"></div>
                        <div class="form-group"><label>Phone</label><input type="text" name="college_phone" class="form-control" value="<?php echo sanitizeOutput($settingsMap['college_phone']??'');?>"></div>
                        <div class="form-group"><label>Website</label><input type="text" name="college_website" class="form-control" value="<?php echo sanitizeOutput($settingsMap['college_website']??'');?>"></div>
                        <div class="form-group"><label>Address</label><textarea name="college_address" class="form-control" rows="2"><?php echo sanitizeOutput($settingsMap['college_address']??'');?></textarea></div>
                        <div class="grid-2">
                            <div class="form-group"><label>Academic Year</label><input type="text" name="academic_year" class="form-control" value="<?php echo sanitizeOutput($settingsMap['academic_year']??'');?>"></div>
                            <div class="form-group"><label>Current Semester</label><input type="number" name="current_semester" class="form-control" value="<?php echo $settingsMap['current_semester']??1;?>"></div>
                        </div>
                        <div class="form-group"><label>Attendance Warning (%)</label><input type="number" name="attendance_warning_percent" class="form-control" value="<?php echo $settingsMap['attendance_warning_percent']??75;?>" min="0" max="100"></div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Settings</button>
                    </div></form>
                </div>
                
                <div class="card">
                    <div class="card-header"><h3><i class="fas fa-lock mr-2"></i>Change Password</h3></div>
                    <form id="passwordForm"><div class="card-body"><input type="hidden" name="action" value="change_password">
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
document.getElementById('settingsForm').addEventListener('submit',async function(e){e.preventDefault();const r=await CMS.ajax('settings.php',{body:new FormData(this)});CMS.showToast(r.message,r.success?'success':'danger');});
document.getElementById('passwordForm').addEventListener('submit',async function(e){e.preventDefault();
    const fd=new FormData(this);
    if(fd.get('new_password')!==fd.get('confirm_password')){CMS.showToast('Passwords do not match','danger');return;}
    const r=await CMS.ajax('settings.php',{body:fd});CMS.showToast(r.message,r.success?'success':'danger');if(r.success)this.reset();});
</script>
<?php require_once '../includes/footer.php'; ?>
