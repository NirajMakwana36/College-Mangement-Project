<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';
$db = Database::getInstance();
$collegeName = getSettingValue('college_name') ?? 'SCT College of Technology';
$collegeShort = getSettingValue('college_short_name') ?? 'SCTC';

$notices = $db->select("SELECT * FROM notices WHERE is_public=1 AND published=1 ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notices - <?php echo sanitizeOutput($collegeName);?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <section style="background:linear-gradient(135deg,#0f0c29,#302b63);padding:140px 0 80px;text-align:center;">
        <div style="max-width:1200px;margin:0 auto;padding:0 24px;">
            <h1 style="font-size:3rem;font-weight:900;color:#fff;margin-bottom:16px;">Notice Board</h1>
            <p style="color:rgba(255,255,255,0.7);font-size:1.1rem;">Important announcements and updates</p>
        </div>
    </section>
    <section style="padding:80px 0;background:#f8fafc;">
        <div style="max-width:800px;margin:0 auto;padding:0 24px;">
            <?php foreach($notices as $n):?>
            <div style="background:#fff;border-radius:16px;padding:24px 32px;margin-bottom:20px;border:1px solid #e2e8f0;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                    <span style="padding:4px 12px;background:<?php echo $n['type']==='urgent'?'rgba(239,68,68,0.1)':'rgba(99,102,241,0.1)';?>;color:<?php echo $n['type']==='urgent'?'#ef4444':'#6366f1';?>;border-radius:6px;font-size:0.8rem;font-weight:600;"><?php echo ucfirst($n['type']);?></span>
                    <small style="color:#94a3b8;"><?php echo formatDate($n['created_at']);?></small>
                </div>
                <h3 style="font-size:1.1rem;font-weight:700;color:#1e293b;margin-bottom:12px;"><?php echo sanitizeOutput($n['title']);?></h3>
                <p style="color:#64748b;font-size:0.9rem;line-height:1.7;"><?php echo nl2br(sanitizeOutput($n['content']));?></p>
                <?php if($n['file_path']):?>
                <a href="<?php echo UPLOADS_URL.'/notices/'.$n['file_path'];?>" target="_blank" style="display:inline-block;margin-top:12px;color:#6366f1;font-size:0.9rem;"><i class="fas fa-paperclip mr-1"></i>Download Attachment</a>
                <?php endif;?>
            </div>
            <?php endforeach;?>
            <?php if(empty($notices)):?>
            <div style="text-align:center;padding:80px 0;color:#94a3b8;"><i class="fas fa-bullhorn" style="font-size:3rem;margin-bottom:16px;display:block;"></i><h3 style="color:#64748b;">No notices at the moment</h3></div>
            <?php endif;?>
        </div>
    </section>
    <?php include 'footer.php'; ?>
</body>
</html>
