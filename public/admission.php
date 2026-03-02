<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';
$db = Database::getInstance();
$collegeName = getSettingValue('college_name') ?? 'SCT College of Technology';
$collegeShort = getSettingValue('college_short_name') ?? 'SCTC';

$success = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $courses = $db->select("SELECT * FROM courses WHERE status='active'");
    $name = htmlspecialchars(trim($_POST['name']));
    $email = htmlspecialchars(trim($_POST['email']));
    $phone = htmlspecialchars(trim($_POST['phone']));
    $courseId = (int)$_POST['course_id'];
    $qualification = htmlspecialchars(trim($_POST['qualification']));
    $percentage = (float)$_POST['percentage'];
    $dob = $_POST['dob'];
    $gender = $_POST['gender'];
    $address = htmlspecialchars(trim($_POST['address']));
    $appNo = 'APP' . date('Ymd') . rand(1000,9999);
    
    $db->insert("INSERT INTO admission_applications (application_no,name,email,phone,course_id,qualification,percentage,dob,gender,address) VALUES(:an,:n,:e,:ph,:c,:q,:p,:d,:g,:a)",
        ['an'=>$appNo,'n'=>$name,'e'=>$email,'ph'=>$phone,'c'=>$courseId,'q'=>$qualification,'p'=>$percentage,'d'=>$dob,'g'=>$gender,'a'=>$address]);
    $success = "Application submitted! Your Application No: <strong>$appNo</strong>. Please save this for your reference.";
}

$courses = $db->select("SELECT c.*, d.name as dept_name FROM courses c JOIN departments d ON c.department_id=d.id WHERE c.status='active' ORDER BY c.name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admission - <?php echo sanitizeOutput($collegeName);?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <section style="background:linear-gradient(135deg,#0f0c29,#302b63);padding:140px 0 80px;text-align:center;">
        <div style="max-width:1200px;margin:0 auto;padding:0 24px;">
            <h1 style="font-size:3rem;font-weight:900;color:#fff;margin-bottom:16px;">Online Admission</h1>
            <p style="color:rgba(255,255,255,0.7);font-size:1.1rem;">Apply online — it's fast and easy</p>
        </div>
    </section>
    <section style="padding:80px 0;background:#f8fafc;">
        <div style="max-width:700px;margin:0 auto;padding:0 24px;">
            <div style="background:#fff;border-radius:20px;padding:40px;box-shadow:0 10px 40px rgba(0,0,0,0.06);">
                <?php if($success):?><div style="padding:16px 20px;background:#dcfce7;color:#166534;border-radius:12px;margin-bottom:24px;font-size:0.95rem;line-height:1.6;"><i class="fas fa-check-circle mr-2"></i><?php echo $success;?></div><?php endif;?>
                <form method="POST">
                    <h2 style="font-size:1.25rem;font-weight:800;color:#1e293b;margin-bottom:24px;"><i class="fas fa-file-alt mr-2" style="color:#6366f1;"></i>Admission Application Form</h2>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                        <div style="grid-column:span 2;"><label style="display:block;font-weight:600;color:#1e293b;margin-bottom:6px;font-size:0.85rem;">Full Name *</label><input type="text" name="name" required style="width:100%;padding:12px 16px;border:1px solid #e2e8f0;border-radius:10px;font-size:0.9rem;font-family:inherit;box-sizing:border-box;"></div>
                        <div><label style="display:block;font-weight:600;color:#1e293b;margin-bottom:6px;font-size:0.85rem;">Email *</label><input type="email" name="email" required style="width:100%;padding:12px 16px;border:1px solid #e2e8f0;border-radius:10px;font-size:0.9rem;font-family:inherit;box-sizing:border-box;"></div>
                        <div><label style="display:block;font-weight:600;color:#1e293b;margin-bottom:6px;font-size:0.85rem;">Phone *</label><input type="text" name="phone" required style="width:100%;padding:12px 16px;border:1px solid #e2e8f0;border-radius:10px;font-size:0.9rem;font-family:inherit;box-sizing:border-box;"></div>
                        <div><label style="display:block;font-weight:600;color:#1e293b;margin-bottom:6px;font-size:0.85rem;">Date of Birth *</label><input type="date" name="dob" required style="width:100%;padding:12px 16px;border:1px solid #e2e8f0;border-radius:10px;font-size:0.9rem;font-family:inherit;box-sizing:border-box;"></div>
                        <div><label style="display:block;font-weight:600;color:#1e293b;margin-bottom:6px;font-size:0.85rem;">Gender *</label><select name="gender" required style="width:100%;padding:12px 16px;border:1px solid #e2e8f0;border-radius:10px;font-size:0.9rem;font-family:inherit;box-sizing:border-box;background:#fff;"><option value="">Select</option><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select></div>
                        <div style="grid-column:span 2;"><label style="display:block;font-weight:600;color:#1e293b;margin-bottom:6px;font-size:0.85rem;">Course *</label><select name="course_id" required style="width:100%;padding:12px 16px;border:1px solid #e2e8f0;border-radius:10px;font-size:0.9rem;font-family:inherit;box-sizing:border-box;background:#fff;"><option value="">Select Course</option><?php foreach($courses as $c):?><option value="<?php echo $c['id'];?>"><?php echo sanitizeOutput($c['name'].' ('.$c['dept_name'].')');?></option><?php endforeach;?></select></div>
                        <div><label style="display:block;font-weight:600;color:#1e293b;margin-bottom:6px;font-size:0.85rem;">Previous Qualification</label><input type="text" name="qualification" style="width:100%;padding:12px 16px;border:1px solid #e2e8f0;border-radius:10px;font-size:0.9rem;font-family:inherit;box-sizing:border-box;" placeholder="e.g. 12th Science"></div>
                        <div><label style="display:block;font-weight:600;color:#1e293b;margin-bottom:6px;font-size:0.85rem;">Percentage Obtained</label><input type="number" name="percentage" step="0.01" min="0" max="100" style="width:100%;padding:12px 16px;border:1px solid #e2e8f0;border-radius:10px;font-size:0.9rem;font-family:inherit;box-sizing:border-box;"></div>
                        <div style="grid-column:span 2;"><label style="display:block;font-weight:600;color:#1e293b;margin-bottom:6px;font-size:0.85rem;">Address</label><textarea name="address" rows="3" style="width:100%;padding:12px 16px;border:1px solid #e2e8f0;border-radius:10px;font-size:0.9rem;font-family:inherit;resize:vertical;box-sizing:border-box;"></textarea></div>
                    </div>
                    <button type="submit" style="width:100%;padding:16px;background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;border:none;border-radius:12px;font-size:1rem;font-weight:700;cursor:pointer;margin-top:24px;font-family:inherit;">Submit Application <i class="fas fa-paper-plane ml-2"></i></button>
                </form>
            </div>
        </div>
    </section>
    <?php include 'footer.php'; ?>
</body>
</html>
