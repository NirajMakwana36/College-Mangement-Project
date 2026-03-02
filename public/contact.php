<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';
$db = Database::getInstance();
$collegeName = getSettingValue('college_name') ?? 'SCT College of Technology';
$collegeShort = getSettingValue('college_short_name') ?? 'SCTC';

$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db->insert("INSERT INTO contact_messages (name,email,subject,message) VALUES(:n,:e,:s,:m)",
        ['n'=>htmlspecialchars(trim($_POST['name'])),'e'=>htmlspecialchars(trim($_POST['email'])),
         's'=>htmlspecialchars(trim($_POST['subject'])),'m'=>htmlspecialchars(trim($_POST['message']))]);
    $success = 'Your message has been sent! We will get back to you soon.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - <?php echo sanitizeOutput($collegeName);?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <section style="background:linear-gradient(135deg,#0f0c29,#302b63);padding:140px 0 80px;text-align:center;">
        <div style="max-width:1200px;margin:0 auto;padding:0 24px;">
            <h1 style="font-size:3rem;font-weight:900;color:#fff;margin-bottom:16px;">Contact Us</h1>
            <p style="color:rgba(255,255,255,0.7);font-size:1.1rem;">We'd love to hear from you</p>
        </div>
    </section>
    <section style="padding:80px 0;">
        <div style="max-width:1000px;margin:0 auto;padding:0 24px;display:grid;grid-template-columns:1fr 1fr;gap:48px;">
            <div>
                <h2 style="font-size:1.5rem;font-weight:800;color:#1e293b;margin-bottom:24px;">Get in Touch</h2>
                <div style="margin-bottom:24px;">
                    <div style="display:flex;align-items:flex-start;gap:16px;margin-bottom:24px;">
                        <div style="width:48px;height:48px;background:rgba(99,102,241,0.1);border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="fas fa-map-marker-alt" style="color:#6366f1;"></i></div>
                        <div><h4 style="font-weight:700;color:#1e293b;margin-bottom:4px;">Address</h4><p style="color:#64748b;font-size:0.9rem;"><?php echo sanitizeOutput(getSettingValue('college_address')??'Main Campus Road, City - 380001');?></p></div>
                    </div>
                    <div style="display:flex;align-items:flex-start;gap:16px;margin-bottom:24px;">
                        <div style="width:48px;height:48px;background:rgba(99,102,241,0.1);border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="fas fa-phone" style="color:#6366f1;"></i></div>
                        <div><h4 style="font-weight:700;color:#1e293b;margin-bottom:4px;">Phone</h4><p style="color:#64748b;font-size:0.9rem;"><?php echo sanitizeOutput(getSettingValue('college_phone')??'+91 12345 67890');?></p></div>
                    </div>
                    <div style="display:flex;align-items:flex-start;gap:16px;margin-bottom:24px;">
                        <div style="width:48px;height:48px;background:rgba(99,102,241,0.1);border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="fas fa-envelope" style="color:#6366f1;"></i></div>
                        <div><h4 style="font-weight:700;color:#1e293b;margin-bottom:4px;">Email</h4><p style="color:#64748b;font-size:0.9rem;"><?php echo sanitizeOutput(getSettingValue('college_email')??'info@college.edu');?></p></div>
                    </div>
                </div>
            </div>
            <div style="background:#fff;border-radius:20px;padding:36px;box-shadow:0 10px 40px rgba(0,0,0,0.06);">
                <?php if($success):?><div style="padding:12px 20px;background:#dcfce7;color:#166534;border-radius:10px;margin-bottom:20px;font-size:0.9rem;"><i class="fas fa-check-circle mr-2"></i><?php echo $success;?></div><?php endif;?>
                <form method="POST">
                    <div style="margin-bottom:16px;"><label style="display:block;font-weight:600;color:#1e293b;margin-bottom:6px;font-size:0.9rem;">Name *</label><input type="text" name="name" required style="width:100%;padding:12px 16px;border:1px solid #e2e8f0;border-radius:10px;font-size:0.9rem;font-family:inherit;box-sizing:border-box;"></div>
                    <div style="margin-bottom:16px;"><label style="display:block;font-weight:600;color:#1e293b;margin-bottom:6px;font-size:0.9rem;">Email *</label><input type="email" name="email" required style="width:100%;padding:12px 16px;border:1px solid #e2e8f0;border-radius:10px;font-size:0.9rem;font-family:inherit;box-sizing:border-box;"></div>
                    <div style="margin-bottom:16px;"><label style="display:block;font-weight:600;color:#1e293b;margin-bottom:6px;font-size:0.9rem;">Subject *</label><input type="text" name="subject" required style="width:100%;padding:12px 16px;border:1px solid #e2e8f0;border-radius:10px;font-size:0.9rem;font-family:inherit;box-sizing:border-box;"></div>
                    <div style="margin-bottom:16px;"><label style="display:block;font-weight:600;color:#1e293b;margin-bottom:6px;font-size:0.9rem;">Message *</label><textarea name="message" rows="5" required style="width:100%;padding:12px 16px;border:1px solid #e2e8f0;border-radius:10px;font-size:0.9rem;font-family:inherit;resize:vertical;box-sizing:border-box;"></textarea></div>
                    <button type="submit" style="width:100%;padding:14px;background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;border:none;border-radius:12px;font-size:1rem;font-weight:700;cursor:pointer;font-family:inherit;">Send Message <i class="fas fa-paper-plane ml-2"></i></button>
                </form>
            </div>
        </div>
    </section>
    <?php include 'footer.php'; ?>
</body>
</html>
