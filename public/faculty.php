<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';
$db = Database::getInstance();
$collegeName = getSettingValue('college_name') ?? 'SCT College of Technology';
$collegeShort = getSettingValue('college_short_name') ?? 'SCTC';

$teachers = $db->select("SELECT t.*, d.name as dept_name, d.code as dept_code FROM teachers t JOIN departments d ON t.department_id=d.id ORDER BY d.name, t.first_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty - <?php echo sanitizeOutput($collegeName);?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <section style="background:linear-gradient(135deg,#0f0c29,#302b63);padding:140px 0 80px;text-align:center;">
        <div style="max-width:1200px;margin:0 auto;padding:0 24px;">
            <h1 style="font-size:3rem;font-weight:900;color:#fff;margin-bottom:16px;">Our Faculty</h1>
            <p style="color:rgba(255,255,255,0.7);font-size:1.1rem;">Meet our experienced and dedicated teaching staff</p>
        </div>
    </section>
    <section style="padding:80px 0;">
        <div style="max-width:1200px;margin:0 auto;padding:0 24px;">
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:24px;">
                <?php foreach($teachers as $t):?>
                <div style="background:#fff;border-radius:16px;padding:32px;text-align:center;border:1px solid #e2e8f0;transition:all 0.3s;">
                    <div style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,#6366f1,#8b5cf6);display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:2rem;color:#fff;font-weight:800;"><?php echo strtoupper(substr($t['first_name'],0,1));?></div>
                    <h3 style="font-size:1.05rem;font-weight:700;color:#1e293b;margin-bottom:4px;"><?php echo sanitizeOutput($t['first_name'].' '.$t['last_name']);?></h3>
                    <p style="color:#6366f1;font-size:0.85rem;font-weight:600;margin-bottom:8px;"><?php echo sanitizeOutput($t['designation']??'Faculty');?></p>
                    <span style="display:inline-block;padding:4px 12px;background:rgba(99,102,241,0.1);color:#6366f1;border-radius:6px;font-size:0.75rem;font-weight:600;margin-bottom:12px;"><?php echo sanitizeOutput($t['dept_name']);?></span>
                    <?php if($t['qualification']):?><p style="color:#64748b;font-size:0.8rem;margin-bottom:4px;"><i class="fas fa-graduation-cap mr-1"></i><?php echo sanitizeOutput($t['qualification']);?></p><?php endif;?>
                    <?php if($t['specialization']):?><p style="color:#94a3b8;font-size:0.8rem;"><i class="fas fa-star mr-1"></i><?php echo sanitizeOutput($t['specialization']);?></p><?php endif;?>
                    <p style="color:#94a3b8;font-size:0.8rem;margin-top:8px;"><?php echo $t['experience_years'];?> years experience</p>
                </div>
                <?php endforeach;?>
            </div>
        </div>
    </section>
    <?php include 'footer.php'; ?>
</body>
</html>
