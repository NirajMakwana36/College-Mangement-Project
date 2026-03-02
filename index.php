<?php
/**
 * Public Website - Home Page
 */
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';
$db = Database::getInstance();

$collegeName = getSettingValue('college_name') ?? 'SCT College of Technology';
$collegeShort = getSettingValue('college_short_name') ?? 'SCTC';

// Stats
$totalStudents = $db->count("SELECT COUNT(*) FROM students");
$totalTeachers = $db->count("SELECT COUNT(*) FROM teachers");
$totalCourses = $db->count("SELECT COUNT(*) FROM courses WHERE status='active'");
$totalDepts = $db->count("SELECT COUNT(*) FROM departments WHERE status='active'");

// Recent notices
$publicNotices = $db->select("SELECT * FROM notices WHERE is_public=1 AND published=1 ORDER BY created_at DESC LIMIT 4");

// Upcoming events
$upcomingEvents = $db->select("SELECT * FROM events WHERE is_public=1 AND event_date >= CURDATE() ORDER BY event_date LIMIT 3");

// Departments
$departments = $db->select("SELECT * FROM departments WHERE status='active' ORDER BY name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo sanitizeOutput($collegeName);?> — Excellence in Education</title>
    <meta name="description" content="<?php echo sanitizeOutput($collegeName);?> - Leading institution for higher education with modern facilities and expert faculty.">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Public Website Styles */
        .public-nav{position:fixed;top:0;left:0;right:0;z-index:1000;padding:16px 0;transition:all 0.3s;background:transparent;}
        .public-nav.scrolled{background:rgba(255,255,255,0.95);backdrop-filter:blur(20px);box-shadow:0 2px 20px rgba(0,0,0,0.08);}
        .public-nav.scrolled .nav-link{color:#1e293b !important;}
        .nav-container{max-width:1200px;margin:0 auto;padding:0 24px;display:flex;align-items:center;justify-content:space-between;}
        .nav-brand{display:flex;align-items:center;gap:12px;text-decoration:none;}
        .nav-brand .logo-icon{width:44px;height:44px;background:linear-gradient(135deg,#6366f1,#8b5cf6);border-radius:12px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.25rem;}
        .nav-brand h1{font-size:1.25rem;font-weight:800;color:#fff;}
        .public-nav.scrolled .nav-brand h1{color:#1e293b;}
        .nav-links{display:flex;gap:32px;align-items:center;}
        .nav-link{color:#fff;text-decoration:none;font-weight:500;font-size:0.9rem;transition:all 0.3s;}
        .nav-link:hover{color:#a78bfa;}
        .nav-link.btn-nav{background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff !important;padding:10px 24px;border-radius:10px;font-weight:600;}
        
        .hero-section{background:linear-gradient(135deg,#0f0c29 0%,#302b63 50%,#24243e 100%);padding:160px 0 120px;position:relative;overflow:hidden;}
        .hero-section::before{content:'';position:absolute;inset:0;background:url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="30" fill="none" stroke="rgba(139,92,246,0.1)" stroke-width="0.5"/><circle cx="50" cy="50" r="50" fill="none" stroke="rgba(99,102,241,0.08)" stroke-width="0.5"/></svg>') center/cover;}
        .hero-content{max-width:1200px;margin:0 auto;padding:0 24px;text-align:center;position:relative;z-index:1;}
        .hero-content .badge-hero{display:inline-block;padding:8px 20px;background:rgba(139,92,246,0.2);border:1px solid rgba(139,92,246,0.3);color:#a78bfa;border-radius:50px;font-size:0.85rem;font-weight:600;margin-bottom:24px;}
        .hero-content h1{font-size:clamp(2.5rem,6vw,4.5rem);font-weight:900;color:#fff;line-height:1.1;margin-bottom:24px;letter-spacing:-0.02em;}
        .hero-content h1 span{background:linear-gradient(135deg,#a78bfa,#6366f1);-webkit-background-clip:text;-webkit-text-fill-color:transparent;}
        .hero-content p{font-size:1.2rem;color:rgba(255,255,255,0.7);max-width:600px;margin:0 auto 40px;line-height:1.7;}
        .hero-buttons{display:flex;gap:16px;justify-content:center;flex-wrap:wrap;}
        .hero-buttons .btn-hero{padding:16px 36px;border-radius:14px;font-size:1rem;font-weight:700;text-decoration:none;transition:all 0.3s;}
        .btn-hero.primary{background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;box-shadow:0 8px 30px rgba(99,102,241,0.4);}
        .btn-hero.primary:hover{transform:translateY(-2px);box-shadow:0 12px 40px rgba(99,102,241,0.5);}
        .btn-hero.outline{background:transparent;color:#fff;border:2px solid rgba(255,255,255,0.3);}
        .btn-hero.outline:hover{background:rgba(255,255,255,0.1);}
        
        .public-section{padding:100px 0;}
        .section-container{max-width:1200px;margin:0 auto;padding:0 24px;}
        .section-header{text-align:center;margin-bottom:60px;}
        .section-header .badge-section{display:inline-block;padding:6px 16px;background:rgba(99,102,241,0.1);color:#6366f1;border-radius:50px;font-size:0.8rem;font-weight:600;margin-bottom:16px;}
        .section-header h2{font-size:2.5rem;font-weight:800;color:#1e293b;margin-bottom:16px;letter-spacing:-0.02em;}
        .section-header p{color:#64748b;font-size:1.1rem;max-width:600px;margin:0 auto;}

        .stats-section{background:linear-gradient(135deg,#6366f1,#8b5cf6);padding:60px 0;}
        .stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:40px;max-width:1200px;margin:0 auto;padding:0 24px;text-align:center;}
        .stat-item h3{font-size:3rem;font-weight:900;color:#fff;}
        .stat-item p{color:rgba(255,255,255,0.8);font-size:1rem;margin-top:8px;}

        .dept-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:24px;}
        .dept-card{background:#fff;border-radius:16px;padding:32px;border:1px solid #e2e8f0;transition:all 0.3s;text-align:center;}
        .dept-card:hover{transform:translateY(-4px);box-shadow:0 20px 50px rgba(0,0,0,0.08);}
        .dept-card .icon{width:64px;height:64px;border-radius:16px;background:linear-gradient(135deg,#ede9fe,#e0e7ff);display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:1.5rem;color:#6366f1;}
        .dept-card h3{font-size:1.1rem;font-weight:700;color:#1e293b;margin-bottom:8px;}
        .dept-card p{color:#64748b;font-size:0.85rem;}

        .notice-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:24px;}
        .notice-card{background:#fff;border-radius:16px;padding:24px;border:1px solid #e2e8f0;transition:all 0.3s;}
        .notice-card:hover{box-shadow:0 10px 30px rgba(0,0,0,0.06);}

        .public-footer{background:#0f172a;padding:60px 0 30px;color:#94a3b8;}
        .footer-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:40px;max-width:1200px;margin:0 auto;padding:0 24px;}
        .footer-col h4{color:#fff;font-size:1rem;font-weight:700;margin-bottom:20px;}
        .footer-col a{color:#94a3b8;text-decoration:none;display:block;margin-bottom:10px;font-size:0.9rem;transition:color 0.3s;}
        .footer-col a:hover{color:#a78bfa;}
        .footer-bottom{text-align:center;padding-top:40px;margin-top:40px;border-top:1px solid #1e293b;font-size:0.85rem;}

        .mobile-menu-btn{display:none;background:none;border:none;color:#fff;font-size:1.5rem;cursor:pointer;}
        @media(max-width:768px){
            .nav-links{display:none;}
            .mobile-menu-btn{display:block;}
            .hero-content h1{font-size:2.5rem;}
            .stats-grid{grid-template-columns:repeat(2,1fr);}
        }
    </style>
</head>
<body>
    <nav class="public-nav" id="publicNav">
        <div class="nav-container">
            <a href="index.php" class="nav-brand">
                <div class="logo-icon"><i class="fas fa-graduation-cap"></i></div>
                <h1><?php echo sanitizeOutput($collegeShort);?></h1>
            </a>
            <div class="nav-links">
                <a href="index.php" class="nav-link">Home</a>
                <a href="public/about.php" class="nav-link">About</a>
                <a href="public/courses.php" class="nav-link">Courses</a>
                <a href="public/faculty.php" class="nav-link">Faculty</a>
                <a href="public/notices.php" class="nav-link">Notices</a>
                <a href="public/contact.php" class="nav-link">Contact</a>
                <a href="login.php" class="nav-link btn-nav">Login</a>
            </div>
            <button class="mobile-menu-btn" onclick="this.nextElementSibling?.classList.toggle('show')"><i class="fas fa-bars"></i></button>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="hero-content">
            <span class="badge-hero"><i class="fas fa-star mr-2"></i>Ranked #1 in Innovation</span>
            <h1>Shaping the <span>Future</span> of Education</h1>
            <p>Empowering students with world-class education, cutting-edge research facilities, and industry-ready skills for tomorrow's challenges.</p>
            <div class="hero-buttons">
                <a href="public/admission.php" class="btn-hero primary">Apply for Admission</a>
                <a href="public/courses.php" class="btn-hero outline">Explore Courses</a>
            </div>
        </div>
    </section>

    <!-- Stats -->
    <section class="stats-section">
        <div class="stats-grid">
            <div class="stat-item"><h3><?php echo $totalStudents;?>+</h3><p>Students Enrolled</p></div>
            <div class="stat-item"><h3><?php echo $totalTeachers;?>+</h3><p>Expert Faculty</p></div>
            <div class="stat-item"><h3><?php echo $totalCourses;?>+</h3><p>Programs Offered</p></div>
            <div class="stat-item"><h3><?php echo $totalDepts;?>+</h3><p>Departments</p></div>
        </div>
    </section>

    <!-- Departments -->
    <section class="public-section">
        <div class="section-container">
            <div class="section-header">
                <span class="badge-section">Our Departments</span>
                <h2>Academic Excellence Across Disciplines</h2>
                <p>Explore our diverse range of departments offering specialized programs</p>
            </div>
            <div class="dept-grid">
                <?php $icons=['fas fa-laptop-code','fas fa-microchip','fas fa-bolt','fas fa-cogs','fas fa-building','fas fa-flask','fas fa-calculator','fas fa-paint-brush'];
                foreach($departments as $i=>$d):?>
                <div class="dept-card">
                    <div class="icon"><i class="<?php echo $icons[$i%count($icons)];?>"></i></div>
                    <h3><?php echo sanitizeOutput($d['name']);?></h3>
                    <p><?php echo sanitizeOutput(substr($d['description']??'Leading the way in '.$d['name'],0,120));?></p>
                </div>
                <?php endforeach;?>
            </div>
        </div>
    </section>

    <!-- Notices -->
    <?php if(!empty($publicNotices)):?>
    <section class="public-section" style="background:#f8fafc;">
        <div class="section-container">
            <div class="section-header">
                <span class="badge-section">Latest Updates</span>
                <h2>Notices & Announcements</h2>
            </div>
            <div class="notice-grid">
                <?php foreach($publicNotices as $n):?>
                <div class="notice-card">
                    <div class="d-flex justify-between align-center mb-3">
                        <span class="badge badge-<?php echo $n['type']==='urgent'?'danger':'primary';?>"><?php echo ucfirst($n['type']);?></span>
                        <small style="color:#94a3b8;font-size:0.8rem;"><?php echo formatDate($n['created_at']);?></small>
                    </div>
                    <h3 style="font-size:1rem;font-weight:700;color:#1e293b;margin-bottom:8px;"><?php echo sanitizeOutput($n['title']);?></h3>
                    <p style="font-size:0.85rem;color:#64748b;"><?php echo sanitizeOutput(substr($n['content'],0,120));?>...</p>
                </div>
                <?php endforeach;?>
            </div>
        </div>
    </section>
    <?php endif;?>

    <!-- Events -->
    <?php if(!empty($upcomingEvents)):?>
    <section class="public-section">
        <div class="section-container">
            <div class="section-header">
                <span class="badge-section">Upcoming Events</span>
                <h2>Campus Life & Events</h2>
            </div>
            <div class="dept-grid">
                <?php foreach($upcomingEvents as $e):?>
                <div class="dept-card" style="text-align:left;">
                    <span class="badge badge-<?php echo $e['type']==='academic'?'primary':'success';?> mb-3"><?php echo ucfirst($e['type']);?></span>
                    <h3><?php echo sanitizeOutput($e['title']);?></h3>
                    <p><?php echo sanitizeOutput(substr($e['description'],0,120));?></p>
                    <div style="margin-top:16px;font-size:0.85rem;color:#6366f1;">
                        <i class="fas fa-calendar mr-2"></i><?php echo formatDate($e['event_date']);?>
                        <?php if($e['venue']):?> | <i class="fas fa-map-marker-alt mr-1"></i><?php echo sanitizeOutput($e['venue']);?><?php endif;?>
                    </div>
                </div>
                <?php endforeach;?>
            </div>
        </div>
    </section>
    <?php endif;?>

    <!-- CTA -->
    <section style="padding:100px 0;background:linear-gradient(135deg,#0f0c29,#302b63);text-align:center;">
        <div class="section-container">
            <h2 style="font-size:2.5rem;font-weight:900;color:#fff;margin-bottom:16px;">Ready to Begin Your Journey?</h2>
            <p style="color:rgba(255,255,255,0.7);font-size:1.1rem;margin-bottom:40px;">Join thousands of students who have transformed their careers with us.</p>
            <a href="public/admission.php" class="btn-hero primary" style="display:inline-block;">Apply Now <i class="fas fa-arrow-right ml-2"></i></a>
        </div>
    </section>

    <!-- Footer -->
    <footer class="public-footer">
        <div class="footer-grid">
            <div class="footer-col">
                <div class="d-flex align-center gap-2 mb-3">
                    <div class="logo-icon" style="width:36px;height:36px;background:linear-gradient(135deg,#6366f1,#8b5cf6);border-radius:10px;display:flex;align-items:center;justify-content:center;color:#fff;"><i class="fas fa-graduation-cap"></i></div>
                    <h4 style="margin:0;"><?php echo sanitizeOutput($collegeShort);?></h4>
                </div>
                <p style="font-size:0.85rem;"><?php echo sanitizeOutput($collegeName);?> — Excellence in higher education since establishment.</p>
            </div>
            <div class="footer-col">
                <h4>Quick Links</h4>
                <a href="public/about.php">About Us</a>
                <a href="public/courses.php">Courses</a>
                <a href="public/faculty.php">Faculty</a>
                <a href="public/notices.php">Notice Board</a>
            </div>
            <div class="footer-col">
                <h4>Student Zone</h4>
                <a href="login.php">Student Login</a>
                <a href="public/admission.php">Admissions</a>
                <a href="public/contact.php">Contact Us</a>
            </div>
            <div class="footer-col">
                <h4>Contact</h4>
                <p style="font-size:0.85rem;"><i class="fas fa-map-marker-alt mr-2"></i><?php echo sanitizeOutput(getSettingValue('college_address')??'Main Campus, City');?></p>
                <p style="font-size:0.85rem;margin-top:8px;"><i class="fas fa-phone mr-2"></i><?php echo sanitizeOutput(getSettingValue('college_phone')??'+1 234 567 890');?></p>
                <p style="font-size:0.85rem;margin-top:8px;"><i class="fas fa-envelope mr-2"></i><?php echo sanitizeOutput(getSettingValue('college_email')??'info@college.edu');?></p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y');?> <?php echo sanitizeOutput($collegeName);?>. All rights reserved.</p>
        </div>
    </footer>

    <script>
    window.addEventListener('scroll',()=>{document.getElementById('publicNav').classList.toggle('scrolled',window.scrollY>50);});
    </script>
</body>
</html>
