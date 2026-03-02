<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';
$db = Database::getInstance();
$collegeName = getSettingValue('college_name') ?? 'SCT College of Technology';
$collegeShort = getSettingValue('college_short_name') ?? 'SCTC';
$pageTitle = 'About Us';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About - <?php echo sanitizeOutput($collegeName);?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/public.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    
    <section style="background:linear-gradient(135deg,#0f0c29,#302b63);padding:140px 0 80px;text-align:center;">
        <div style="max-width:1200px;margin:0 auto;padding:0 24px;">
            <h1 style="font-size:3rem;font-weight:900;color:#fff;margin-bottom:16px;">About Our Institution</h1>
            <p style="color:rgba(255,255,255,0.7);font-size:1.1rem;">A legacy of excellence in education and innovation</p>
        </div>
    </section>

    <section style="padding:80px 0;">
        <div style="max-width:1000px;margin:0 auto;padding:0 24px;">
            <div style="background:#fff;border-radius:20px;padding:48px;box-shadow:0 10px 40px rgba(0,0,0,0.06);margin-bottom:40px;">
                <h2 style="font-size:2rem;font-weight:800;color:#1e293b;margin-bottom:20px;"><i class="fas fa-university mr-3 text-primary"></i>Our Story</h2>
                <p style="color:#64748b;line-height:1.8;font-size:1rem;"><?php echo sanitizeOutput($collegeName);?> was established with a vision to provide quality education that prepares students for the challenges of the modern world. Over the years, we have grown into a premier institution with state-of-the-art infrastructure, highly qualified faculty, and a vibrant campus life. Our commitment to academic excellence, research, and holistic development has made us a top destination for aspiring students from across the nation.</p>
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:24px;">
                <div style="background:#fff;border-radius:16px;padding:32px;text-align:center;box-shadow:0 4px 20px rgba(0,0,0,0.04);">
                    <div style="width:64px;height:64px;background:linear-gradient(135deg,#ede9fe,#e0e7ff);border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;"><i class="fas fa-bullseye" style="font-size:1.5rem;color:#6366f1;"></i></div>
                    <h3 style="font-size:1.1rem;font-weight:700;color:#1e293b;margin-bottom:12px;">Our Mission</h3>
                    <p style="color:#64748b;font-size:0.9rem;">To impart quality education, foster innovation, and develop responsible citizens who contribute positively to society and the global community.</p>
                </div>
                <div style="background:#fff;border-radius:16px;padding:32px;text-align:center;box-shadow:0 4px 20px rgba(0,0,0,0.04);">
                    <div style="width:64px;height:64px;background:linear-gradient(135deg,#ede9fe,#e0e7ff);border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;"><i class="fas fa-eye" style="font-size:1.5rem;color:#6366f1;"></i></div>
                    <h3 style="font-size:1.1rem;font-weight:700;color:#1e293b;margin-bottom:12px;">Our Vision</h3>
                    <p style="color:#64748b;font-size:0.9rem;">To be a globally recognized institution of higher education that leads in academic excellence, research, and innovation, setting new benchmarks in education.</p>
                </div>
                <div style="background:#fff;border-radius:16px;padding:32px;text-align:center;box-shadow:0 4px 20px rgba(0,0,0,0.04);">
                    <div style="width:64px;height:64px;background:linear-gradient(135deg,#ede9fe,#e0e7ff);border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;"><i class="fas fa-gem" style="font-size:1.5rem;color:#6366f1;"></i></div>
                    <h3 style="font-size:1.1rem;font-weight:700;color:#1e293b;margin-bottom:12px;">Our Values</h3>
                    <p style="color:#64748b;font-size:0.9rem;">Integrity, excellence, innovation, diversity, collaboration, and continuous improvement are the core values that guide our institution.</p>
                </div>
            </div>
        </div>
    </section>

    <?php include 'footer.php'; ?>
</body>
</html>
