<?php
/**
 * Admin Top Header Include
 */
?>
<header class="top-header">
    <div class="header-left">
        <button class="sidebar-toggle" title="Toggle Sidebar">
            <i class="fas fa-bars"></i>
        </button>
        <div class="page-title-header">
            <h2><?php echo sanitizeOutput($pageTitle ?? 'Dashboard'); ?></h2>
            <p><?php echo sanitizeOutput($pageSubtitle ?? 'Admin Panel'); ?></p>
        </div>
    </div>
    <div class="header-right">
        <div class="search-bar">
            <i class="fas fa-search"></i>
            <input type="text" placeholder="Search anything..." id="globalSearch">
        </div>

        <button class="header-action theme-toggle" title="Toggle Theme">
            <i class="fas fa-moon"></i>
        </button>

        <div class="dropdown">
            <button class="header-action" data-dropdown="notifDropdown" title="Notifications">
                <i class="fas fa-bell"></i>
                <span class="notification-dot"></span>
            </button>
            <div class="dropdown-menu" id="notifDropdown" style="width: 300px; right: 0;">
                <div style="padding: 12px; border-bottom: 1px solid var(--border-color);">
                    <strong style="font-size: 0.875rem;">Notifications</strong>
                </div>
                <div id="notifList" style="max-height: 300px; overflow-y: auto;">
                    <div class="dropdown-item" style="flex-direction: column; align-items: flex-start; gap: 2px;">
                        <span style="font-size: 0.8125rem;">New student registration</span>
                        <small style="color: var(--text-muted); font-size: 0.7rem;">2 minutes ago</small>
                    </div>
                    <div class="dropdown-item" style="flex-direction: column; align-items: flex-start; gap: 2px;">
                        <span style="font-size: 0.8125rem;">Complaint #CMP001 needs review</span>
                        <small style="color: var(--text-muted); font-size: 0.7rem;">15 minutes ago</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="dropdown">
            <button class="header-action" data-dropdown="profileDropdown">
                <i class="fas fa-user-circle"></i>
            </button>
            <div class="dropdown-menu" id="profileDropdown">
                <a href="settings.php" class="dropdown-item">
                    <i class="fas fa-cog"></i> Settings
                </a>
                <div class="dropdown-divider"></div>
                <a href="../logout.php" class="dropdown-item" style="color: var(--danger);">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </div>
</header>
