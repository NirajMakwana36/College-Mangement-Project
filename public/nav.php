<?php
// Public Navigation Bar Include
$collegeName = $collegeName ?? 'College';
$collegeShort = $collegeShort ?? 'CLG';
$currentPublicPage = basename($_SERVER['PHP_SELF'],'.php');
?>
<nav class="public-nav" id="publicNav" style="position:fixed;top:0;left:0;right:0;z-index:1000;padding:16px 0;transition:all 0.3s;background:rgba(15,12,41,0.9);backdrop-filter:blur(20px);">
    <div style="max-width:1200px;margin:0 auto;padding:0 24px;display:flex;align-items:center;justify-content:space-between;">
        <a href="../index.php" style="display:flex;align-items:center;gap:12px;text-decoration:none;">
            <div style="width:40px;height:40px;background:linear-gradient(135deg,#6366f1,#8b5cf6);border-radius:10px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.1rem;"><i class="fas fa-graduation-cap"></i></div>
            <h1 style="font-size:1.15rem;font-weight:800;color:#fff;"><?php echo sanitizeOutput($collegeShort);?></h1>
        </a>
        <div style="display:flex;gap:28px;align-items:center;">
            <a href="../index.php" style="color:#fff;text-decoration:none;font-weight:500;font-size:0.9rem;">Home</a>
            <a href="about.php" style="color:<?php echo $currentPublicPage==='about'?'#a78bfa':'#fff';?>;text-decoration:none;font-weight:500;font-size:0.9rem;">About</a>
            <a href="courses.php" style="color:<?php echo $currentPublicPage==='courses'?'#a78bfa':'#fff';?>;text-decoration:none;font-weight:500;font-size:0.9rem;">Courses</a>
            <a href="faculty.php" style="color:<?php echo $currentPublicPage==='faculty'?'#a78bfa':'#fff';?>;text-decoration:none;font-weight:500;font-size:0.9rem;">Faculty</a>
            <a href="notices.php" style="color:<?php echo $currentPublicPage==='notices'?'#a78bfa':'#fff';?>;text-decoration:none;font-weight:500;font-size:0.9rem;">Notices</a>
            <a href="contact.php" style="color:<?php echo $currentPublicPage==='contact'?'#a78bfa':'#fff';?>;text-decoration:none;font-weight:500;font-size:0.9rem;">Contact</a>
            <a href="../login.php" style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;padding:8px 20px;border-radius:10px;text-decoration:none;font-weight:600;font-size:0.9rem;">Login</a>
        </div>
    </div>
</nav>
