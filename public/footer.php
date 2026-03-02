<?php
// Public Footer Include
$collegeName = $collegeName ?? 'College';
$collegeShort = $collegeShort ?? 'CLG';
?>
<footer style="background:#0f172a;padding:60px 0 30px;">
    <div style="max-width:1200px;margin:0 auto;padding:0 24px;display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:40px;">
        <div>
            <h4 style="color:#fff;font-size:1rem;margin-bottom:16px;"><?php echo sanitizeOutput($collegeShort);?></h4>
            <p style="color:#94a3b8;font-size:0.85rem;"><?php echo sanitizeOutput($collegeName);?></p>
        </div>
        <div>
            <h4 style="color:#fff;font-size:1rem;margin-bottom:16px;">Links</h4>
            <a href="about.php" style="color:#94a3b8;text-decoration:none;display:block;margin-bottom:8px;font-size:0.9rem;">About</a>
            <a href="courses.php" style="color:#94a3b8;text-decoration:none;display:block;margin-bottom:8px;font-size:0.9rem;">Courses</a>
            <a href="notices.php" style="color:#94a3b8;text-decoration:none;display:block;margin-bottom:8px;font-size:0.9rem;">Notices</a>
        </div>
        <div>
            <h4 style="color:#fff;font-size:1rem;margin-bottom:16px;">Contact</h4>
            <p style="color:#94a3b8;font-size:0.85rem;margin-bottom:8px;"><i class="fas fa-phone mr-2"></i><?php echo sanitizeOutput(getSettingValue('college_phone')??'');?></p>
            <p style="color:#94a3b8;font-size:0.85rem;"><i class="fas fa-envelope mr-2"></i><?php echo sanitizeOutput(getSettingValue('college_email')??'');?></p>
        </div>
    </div>
    <div style="text-align:center;padding-top:30px;margin-top:30px;border-top:1px solid #1e293b;color:#64748b;font-size:0.8rem;">
        &copy; <?php echo date('Y');?> <?php echo sanitizeOutput($collegeName);?>. All rights reserved.
    </div>
</footer>
