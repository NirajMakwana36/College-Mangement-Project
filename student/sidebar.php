<?php
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<div class="mobile-overlay"></div>
<aside class="sidebar" style="--bg-sidebar: #1e1b4b; --bg-sidebar-hover: #312e81;">
    <div class="sidebar-header">
        <div class="logo-icon" style="background:linear-gradient(135deg,#8b5cf6,#a78bfa);"><i class="fas fa-graduation-cap"></i></div>
        <div class="logo-text"><h2>Student Portal</h2><span>Learning Hub</span></div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section"><div class="nav-section-title">Main</div>
            <a href="index.php" class="nav-item <?php echo $currentPage==='index'?'active':'';?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        </div>
        <div class="nav-section"><div class="nav-section-title">Academic</div>
            <a href="attendance.php" class="nav-item <?php echo $currentPage==='attendance'?'active':'';?>"><i class="fas fa-clipboard-check"></i> Attendance</a>
            <a href="assignments.php" class="nav-item <?php echo $currentPage==='assignments'?'active':'';?>"><i class="fas fa-tasks"></i> Assignments</a>
            <a href="materials.php" class="nav-item <?php echo $currentPage==='materials'?'active':'';?>"><i class="fas fa-book-open"></i> Study Materials</a>
            <a href="results.php" class="nav-item <?php echo $currentPage==='results'?'active':'';?>"><i class="fas fa-chart-line"></i> Results</a>
            <a href="timetable.php" class="nav-item <?php echo $currentPage==='timetable'?'active':'';?>"><i class="fas fa-calendar-week"></i> Timetable</a>
        </div>
        <div class="nav-section"><div class="nav-section-title">Campus</div>
            <a href="notices.php" class="nav-item <?php echo $currentPage==='notices'?'active':'';?>"><i class="fas fa-bullhorn"></i> Notices</a>
            <a href="messages.php" class="nav-item <?php echo $currentPage==='messages'?'active':'';?>"><i class="fas fa-envelope"></i> Messages</a>
            <a href="complaints.php" class="nav-item <?php echo $currentPage==='complaints'?'active':'';?>"><i class="fas fa-flag"></i> Complaints</a>
        </div>
        <div class="nav-section"><div class="nav-section-title">Account</div>
            <a href="profile.php" class="nav-item <?php echo $currentPage==='profile'?'active':'';?>"><i class="fas fa-user"></i> Profile</a>
        </div>
    </nav>
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="user-avatar" style="background:linear-gradient(135deg,#8b5cf6,#a78bfa);"><?php echo strtoupper(substr($_SESSION['full_name']??'S',0,1));?></div>
            <div class="user-info"><div class="name"><?php echo sanitizeOutput($_SESSION['full_name']??'Student');?></div><div class="role-badge">Semester <?php echo $_SESSION['semester']??'';?></div></div>
            <a href="../logout.php" style="color:var(--text-sidebar);margin-left:auto;"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </div>
</aside>
