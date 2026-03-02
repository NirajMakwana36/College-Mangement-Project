<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';
$db = Database::getInstance();
$collegeName = getSettingValue('college_name') ?? 'SCT College of Technology';
$collegeShort = getSettingValue('college_short_name') ?? 'SCTC';

$courses = $db->select("SELECT c.*, d.name as dept_name, d.code as dept_code FROM courses c JOIN departments d ON c.department_id=d.id WHERE c.status='active' ORDER BY d.name, c.name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courses - <?php echo sanitizeOutput($collegeName);?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <section style="background:linear-gradient(135deg,#0f0c29,#302b63);padding:140px 0 80px;text-align:center;">
        <div style="max-width:1200px;margin:0 auto;padding:0 24px;">
            <h1 style="font-size:3rem;font-weight:900;color:#fff;margin-bottom:16px;">Courses & Programs</h1>
            <p style="color:rgba(255,255,255,0.7);font-size:1.1rem;">Explore our wide range of academic programs</p>
        </div>
    </section>
    <section style="padding:80px 0;background:#f8fafc;">
        <div style="max-width:1200px;margin:0 auto;padding:0 24px;">
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:24px;">
                <?php foreach($courses as $c):?>
                <div style="background:#fff;border-radius:16px;padding:32px;border:1px solid #e2e8f0;transition:all 0.3s;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
                        <span style="display:inline-block;padding:4px 12px;background:rgba(99,102,241,0.1);color:#6366f1;border-radius:8px;font-size:0.8rem;font-weight:600;"><?php echo sanitizeOutput($c['dept_code']);?></span>
                        <code style="color:#94a3b8;font-size:0.8rem;"><?php echo sanitizeOutput($c['code']);?></code>
                    </div>
                    <h3 style="font-size:1.15rem;font-weight:700;color:#1e293b;margin-bottom:12px;"><?php echo sanitizeOutput($c['name']);?></h3>
                    <p style="color:#64748b;font-size:0.85rem;margin-bottom:16px;min-height:50px;"><?php echo sanitizeOutput(substr($c['description']??'Comprehensive program with industry-ready curriculum.',0,150));?></p>
                    <div style="display:flex;gap:16px;font-size:0.85rem;color:#94a3b8;margin-bottom:16px;">
                        <span><i class="fas fa-clock mr-1"></i><?php echo $c['duration_years'];?> Years</span>
                        <span><i class="fas fa-calendar mr-1"></i><?php echo $c['total_semesters'];?> Semesters</span>
                    </div>
                    <?php if($c['eligibility']):?>
                    <p style="font-size:0.8rem;color:#94a3b8;"><i class="fas fa-check-circle mr-1" style="color:#22c55e;"></i>Eligibility: <?php echo sanitizeOutput($c['eligibility']);?></p>
                    <?php endif;?>
                    <a href="admission.php" style="display:inline-block;margin-top:16px;padding:10px 24px;background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;border-radius:10px;text-decoration:none;font-weight:600;font-size:0.9rem;">Apply Now</a>
                </div>
                <?php endforeach;?>
            </div>
        </div>
    </section>
    <?php include 'footer.php'; ?>
</body>
</html>
