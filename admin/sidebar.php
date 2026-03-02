<?php
/**
 * Admin Sidebar Include
 */
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<div class="mobile-overlay"></div>
<aside class="sidebar">
    <div class="sidebar-header">
        <div class="logo-icon"><i class="fas fa-graduation-cap"></i></div>
        <div class="logo-text">
            <h2>CMS Admin</h2>
            <span>Management Panel</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section">
            <div class="nav-section-title">Main</div>
            <a href="index.php" class="nav-item <?php echo $currentPage === 'index' ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
        </div>

        <div class="nav-section">
            <div class="nav-section-title">User Management</div>
            <a href="students.php" class="nav-item <?php echo $currentPage === 'students' ? 'active' : ''; ?>">
                <i class="fas fa-user-graduate"></i> Students
            </a>
            <a href="teachers.php" class="nav-item <?php echo $currentPage === 'teachers' ? 'active' : ''; ?>">
                <i class="fas fa-chalkboard-teacher"></i> Teachers
            </a>
        </div>

        <div class="nav-section">
            <div class="nav-section-title">Academic</div>
            <a href="departments.php" class="nav-item <?php echo $currentPage === 'departments' ? 'active' : ''; ?>">
                <i class="fas fa-building"></i> Departments
            </a>
            <a href="courses.php" class="nav-item <?php echo $currentPage === 'courses' ? 'active' : ''; ?>">
                <i class="fas fa-book"></i> Courses
            </a>
            <a href="subjects.php" class="nav-item <?php echo $currentPage === 'subjects' ? 'active' : ''; ?>">
                <i class="fas fa-book-open"></i> Subjects
            </a>
            <a href="timetable.php" class="nav-item <?php echo $currentPage === 'timetable' ? 'active' : ''; ?>">
                <i class="fas fa-calendar-alt"></i> Timetable
            </a>
        </div>

        <div class="nav-section">
            <div class="nav-section-title">Operations</div>
            <a href="attendance.php" class="nav-item <?php echo $currentPage === 'attendance' ? 'active' : ''; ?>">
                <i class="fas fa-clipboard-check"></i> Attendance
            </a>
            <a href="exams.php" class="nav-item <?php echo $currentPage === 'exams' ? 'active' : ''; ?>">
                <i class="fas fa-file-alt"></i> Exams & Results
            </a>
            <a href="notices.php" class="nav-item <?php echo $currentPage === 'notices' ? 'active' : ''; ?>">
                <i class="fas fa-bullhorn"></i> Notices
            </a>
            <a href="events.php" class="nav-item <?php echo $currentPage === 'events' ? 'active' : ''; ?>">
                <i class="fas fa-calendar-day"></i> Events
            </a>
            <a href="complaints.php" class="nav-item <?php echo $currentPage === 'complaints' ? 'active' : ''; ?>">
                <i class="fas fa-exclamation-triangle"></i> Complaints
            </a>
            <a href="messages.php" class="nav-item <?php echo $currentPage === 'messages' ? 'active' : ''; ?>">
                <i class="fas fa-envelope"></i> Messages
            </a>
        </div>

        <div class="nav-section">
            <div class="nav-section-title">Settings</div>
            <a href="settings.php" class="nav-item <?php echo $currentPage === 'settings' ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i> Settings
            </a>
        </div>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="user-avatar">
                <?php echo strtoupper(substr($_SESSION['full_name'] ?? 'A', 0, 1)); ?>
            </div>
            <div class="user-info">
                <div class="name"><?php echo sanitizeOutput($_SESSION['full_name'] ?? 'Admin'); ?></div>
                <div class="role-badge">Administrator</div>
            </div>
            <a href="../logout.php" title="Logout" style="color: var(--text-sidebar); margin-left: auto;">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
</aside>
