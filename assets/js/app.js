/**
 * College Management System - Main JavaScript
 */

const CMS = {
    baseUrl: document.querySelector('meta[name="base-url"]')?.content || '/CMS',
    
    init() {
        this.initTheme();
        this.initSidebar();
        this.initDropdowns();
        this.initModals();
        this.initAlerts();
        this.initTabs();
        this.initFileUpload();
        this.initFormValidation();
    },

    // ====== THEME TOGGLE ======
    initTheme() {
        const saved = localStorage.getItem('cms_theme') || 'light';
        document.documentElement.setAttribute('data-theme', saved);
        
        document.querySelectorAll('.theme-toggle').forEach(btn => {
            btn.addEventListener('click', () => {
                const current = document.documentElement.getAttribute('data-theme');
                const next = current === 'dark' ? 'light' : 'dark';
                document.documentElement.setAttribute('data-theme', next);
                localStorage.setItem('cms_theme', next);
                this.updateThemeIcon();
            });
        });
        this.updateThemeIcon();
    },

    updateThemeIcon() {
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        document.querySelectorAll('.theme-toggle i').forEach(icon => {
            icon.className = isDark ? 'fas fa-sun' : 'fas fa-moon';
        });
    },

    // ====== SIDEBAR ======
    initSidebar() {
        const toggle = document.querySelector('.sidebar-toggle');
        const sidebar = document.querySelector('.sidebar');
        const overlay = document.querySelector('.mobile-overlay');

        if (toggle && sidebar) {
            toggle.addEventListener('click', () => {
                sidebar.classList.toggle('active');
                if (overlay) overlay.classList.toggle('active');
            });
        }

        if (overlay) {
            overlay.addEventListener('click', () => {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            });
        }
    },

    // ====== DROPDOWNS ======
    initDropdowns() {
        document.addEventListener('click', (e) => {
            const trigger = e.target.closest('[data-dropdown]');
            if (trigger) {
                e.preventDefault();
                const menu = document.getElementById(trigger.dataset.dropdown);
                if (menu) {
                    document.querySelectorAll('.dropdown-menu.active').forEach(m => {
                        if (m !== menu) m.classList.remove('active');
                    });
                    menu.classList.toggle('active');
                }
            } else {
                document.querySelectorAll('.dropdown-menu.active').forEach(m => {
                    m.classList.remove('active');
                });
            }
        });
    },

    // ====== MODALS ======
    initModals() {
        document.addEventListener('click', (e) => {
            const openBtn = e.target.closest('[data-modal]');
            if (openBtn) {
                e.preventDefault();
                this.openModal(openBtn.dataset.modal);
            }

            const closeBtn = e.target.closest('.modal-close, [data-modal-close]');
            if (closeBtn) {
                const overlay = closeBtn.closest('.modal-overlay');
                if (overlay) this.closeModal(overlay.id);
            }

            if (e.target.classList.contains('modal-overlay')) {
                this.closeModal(e.target.id);
            }
        });
    },

    openModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    },

    closeModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
    },

    // ====== ALERTS ======
    initAlerts() {
        document.addEventListener('click', (e) => {
            if (e.target.closest('.alert-close')) {
                const alert = e.target.closest('.alert');
                if (alert) {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-10px)';
                    setTimeout(() => alert.remove(), 300);
                }
            }
        });

        // Auto-dismiss after 5 seconds
        document.querySelectorAll('.alert[data-auto-dismiss]').forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            }, 5000);
        });
    },

    // ====== TABS ======
    initTabs() {
        document.addEventListener('click', (e) => {
            const tab = e.target.closest('.tab-item');
            if (tab) {
                const container = tab.closest('.tabs-wrapper') || tab.parentElement.parentElement;
                const tabsBar = tab.parentElement;
                
                tabsBar.querySelectorAll('.tab-item').forEach(t => t.classList.remove('active'));
                tab.classList.add('active');

                const target = tab.dataset.tab;
                if (target) {
                    container.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                    const content = document.getElementById(target);
                    if (content) content.classList.add('active');
                }
            }
        });
    },

    // ====== FILE UPLOAD ======
    initFileUpload() {
        document.querySelectorAll('.file-upload-area').forEach(area => {
            const input = area.querySelector('input[type="file"]');
            
            area.addEventListener('click', () => input?.click());
            
            area.addEventListener('dragover', (e) => {
                e.preventDefault();
                area.classList.add('dragover');
            });
            
            area.addEventListener('dragleave', () => {
                area.classList.remove('dragover');
            });
            
            area.addEventListener('drop', (e) => {
                e.preventDefault();
                area.classList.remove('dragover');
                if (input && e.dataTransfer.files.length) {
                    input.files = e.dataTransfer.files;
                    input.dispatchEvent(new Event('change'));
                }
            });
        });
    },

    // ====== FORM VALIDATION ======
    initFormValidation() {
        document.querySelectorAll('form[data-validate]').forEach(form => {
            form.addEventListener('submit', (e) => {
                let valid = true;
                form.querySelectorAll('[required]').forEach(field => {
                    if (!field.value.trim()) {
                        field.classList.add('is-invalid');
                        valid = false;
                    } else {
                        field.classList.remove('is-invalid');
                    }
                });
                if (!valid) e.preventDefault();
            });

            form.querySelectorAll('[required]').forEach(field => {
                field.addEventListener('input', () => {
                    if (field.value.trim()) field.classList.remove('is-invalid');
                });
            });
        });
    },

    // ====== TOAST NOTIFICATIONS ======
    showToast(message, type = 'info', duration = 4000) {
        let container = document.querySelector('.toast-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'toast-container';
            document.body.appendChild(container);
        }

        const icons = {
            success: 'fa-check-circle',
            danger: 'fa-times-circle',
            warning: 'fa-exclamation-triangle',
            info: 'fa-info-circle'
        };

        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <i class="fas ${icons[type] || icons.info} toast-icon"></i>
            <span>${message}</span>
        `;

        container.appendChild(toast);

        setTimeout(() => {
            toast.classList.add('toast-out');
            setTimeout(() => toast.remove(), 300);
        }, duration);
    },

    // ====== AJAX HELPER ======
    async ajax(url, options = {}) {
        const defaults = {
            method: 'POST',
            headers: {},
        };

        const config = { ...defaults, ...options };

        // Don't set Content-Type for FormData
        if (!(config.body instanceof FormData)) {
            config.headers['Content-Type'] = 'application/x-www-form-urlencoded';
        }

        try {
            const response = await fetch(url, config);
            const text = await response.text();
            
            try {
                return JSON.parse(text);
            } catch {
                return { success: false, message: 'Invalid server response', raw: text };
            }
        } catch (error) {
            return { success: false, message: 'Network error: ' + error.message };
        }
    },

    // ====== CONFIRM DIALOG ======
    confirm(message, onConfirm, onCancel) {
        const overlay = document.createElement('div');
        overlay.className = 'modal-overlay active';
        overlay.innerHTML = `
            <div class="modal" style="max-width: 400px;">
                <div class="modal-header">
                    <h3><i class="fas fa-exclamation-triangle text-warning mr-2"></i> Confirm Action</h3>
                </div>
                <div class="modal-body">
                    <p>${message}</p>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" id="confirmCancel">Cancel</button>
                    <button class="btn btn-danger" id="confirmOk">Confirm</button>
                </div>
            </div>
        `;

        document.body.appendChild(overlay);
        document.body.style.overflow = 'hidden';

        overlay.querySelector('#confirmOk').addEventListener('click', () => {
            overlay.remove();
            document.body.style.overflow = '';
            if (onConfirm) onConfirm();
        });

        overlay.querySelector('#confirmCancel').addEventListener('click', () => {
            overlay.remove();
            document.body.style.overflow = '';
            if (onCancel) onCancel();
        });
    },

    // ====== LIVE SEARCH ======
    initLiveSearch(inputId, tableId, columns = []) {
        const input = document.getElementById(inputId);
        const table = document.getElementById(tableId);
        if (!input || !table) return;

        input.addEventListener('input', () => {
            const query = input.value.toLowerCase().trim();
            const rows = table.querySelectorAll('tbody tr');

            rows.forEach(row => {
                const cells = columns.length 
                    ? columns.map(i => row.cells[i]?.textContent || '') 
                    : Array.from(row.cells).map(c => c.textContent);
                
                const match = cells.some(text => text.toLowerCase().includes(query));
                row.style.display = match ? '' : 'none';
            });
        });
    },

    // ====== FORMAT HELPERS ======
    formatNumber(num) {
        return new Intl.NumberFormat('en-IN').format(num);
    },

    formatDate(date) {
        return new Date(date).toLocaleDateString('en-IN', {
            day: '2-digit',
            month: 'short',
            year: 'numeric'
        });
    }
};

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', () => CMS.init());
