<?php
/**
 * Teacher Header Include
 */
?>
<header class="top-header">
    <div class="header-left">
        <button class="sidebar-toggle"><i class="fas fa-bars"></i></button>
        <div class="page-title-header"><h2><?php echo sanitizeOutput($pageTitle??'Dashboard');?></h2><p><?php echo sanitizeOutput($pageSubtitle??'Teacher Portal');?></p></div>
    </div>
    <div class="header-right">
        <button class="header-action theme-toggle"><i class="fas fa-moon"></i></button>
        <div class="dropdown">
            <button class="header-action" data-dropdown="tProfileDrop"><i class="fas fa-user-circle"></i></button>
            <div class="dropdown-menu" id="tProfileDrop">
                <a href="profile.php" class="dropdown-item"><i class="fas fa-user"></i> Profile</a>
                <div class="dropdown-divider"></div>
                <a href="../logout.php" class="dropdown-item" style="color:var(--danger);"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </div>
</header>
