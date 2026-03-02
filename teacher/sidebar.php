<?php
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<div class="mobile-overlay"></div>
<aside class="sidebar" style="--bg-sidebar: #0c4a6e; --bg-sidebar-hover: #075985;">
    <div class="sidebar-header">
        <div class="logo-icon" style="background:linear-gradient(135deg,#0ea5e9,#06b6d4);"><i class="fas fa-chalkboard-teacher"></i></div>
        <div class="logo-text"><h2>Teacher Portal</h2><span>Faculty Panel</span></div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section">
            <div class="nav-section-title">Main</div>
            <a href="index.php" class="nav-item <?php echo $currentPage==='index'?'active':'';?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        </div>
        <div class="nav-section">
            <div class="nav-section-title">Teaching</div>
            <a href="attendance.php" class="nav-item <?php echo $currentPage==='attendance'?'active':'';?>"><i class="fas fa-clipboard-check"></i> Attendance</a>
            <a href="assignments.php" class="nav-item <?php echo $currentPage==='assignments'?'active':'';?>"><i class="fas fa-tasks"></i> Assignments</a>
            <a href="materials.php" class="nav-item <?php echo $currentPage==='materials'?'active':'';?>"><i class="fas fa-file-alt"></i> Study Materials</a>
            <a href="marks.php" class="nav-item <?php echo $currentPage==='marks'?'active':'';?>"><i class="fas fa-chart-line"></i> Marks Entry</a>
        </div>
        <div class="nav-section">
            <div class="nav-section-title">Communication</div>
            <a href="notices.php" class="nav-item <?php echo $currentPage==='notices'?'active':'';?>"><i class="fas fa-bullhorn"></i> Announcements</a>
            <a href="messages.php" class="nav-item <?php echo $currentPage==='messages'?'active':'';?>"><i class="fas fa-envelope"></i> Messages</a>
        </div>
        <div class="nav-section">
            <div class="nav-section-title">Account</div>
            <a href="profile.php" class="nav-item <?php echo $currentPage==='profile'?'active':'';?>"><i class="fas fa-user"></i> Profile</a>
        </div>
    </nav>
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="user-avatar" style="background:linear-gradient(135deg,#0ea5e9,#06b6d4);"><?php echo strtoupper(substr($_SESSION['full_name']??'T',0,1));?></div>
            <div class="user-info"><div class="name"><?php echo sanitizeOutput($_SESSION['full_name']??'Teacher');?></div><div class="role-badge"><?php echo sanitizeOutput($_SESSION['designation']??'Faculty');?></div></div>
            <a href="../logout.php" style="color:var(--text-sidebar);margin-left:auto;"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </div>
</aside>
