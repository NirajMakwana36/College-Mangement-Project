<?php
/**
 * Admin Dashboard
 */
require_once '../includes/auth.php';
$auth->requireLogin('admin');

$pageTitle = 'Dashboard';
$pageSubtitle = 'Welcome back, Administrator';

// Get statistics
$totalStudents = $db->count("SELECT COUNT(*) FROM students");
$totalTeachers = $db->count("SELECT COUNT(*) FROM teachers");
$totalCourses = $db->count("SELECT COUNT(*) FROM courses WHERE status='active'");
$totalDepts = $db->count("SELECT COUNT(*) FROM departments WHERE status='active'");
$totalComplaints = $db->count("SELECT COUNT(*) FROM complaints WHERE status='pending'");
$totalNotices = $db->count("SELECT COUNT(*) FROM notices WHERE published=1");

// Recent students
$recentStudents = $db->select(
    "SELECT s.*, u.email, u.status as user_status, d.name as dept_name 
     FROM students s 
     JOIN users u ON s.user_id = u.id 
     JOIN departments d ON s.department_id = d.id 
     ORDER BY s.created_at DESC LIMIT 5"
);

// Recent notices
$recentNotices = $db->select(
    "SELECT n.*, u.username as created_by_name 
     FROM notices n 
     JOIN users u ON n.created_by = u.id 
     ORDER BY n.created_at DESC LIMIT 5"
);

// Department-wise student count
$deptStats = $db->select(
    "SELECT d.name, d.code, COUNT(s.id) as student_count 
     FROM departments d 
     LEFT JOIN students s ON d.id = s.department_id 
     WHERE d.status = 'active'
     GROUP BY d.id 
     ORDER BY student_count DESC"
);

// Attendance stats for current month
$attendanceStats = $db->select(
    "SELECT 
        COUNT(CASE WHEN status = 'present' THEN 1 END) as present,
        COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent,
        COUNT(CASE WHEN status = 'late' THEN 1 END) as late,
        COUNT(*) as total
     FROM attendance 
     WHERE MONTH(date) = MONTH(CURDATE()) AND YEAR(date) = YEAR(CURDATE())"
);
$attStats = $attendanceStats[0] ?? ['present' => 0, 'absent' => 0, 'late' => 0, 'total' => 0];

require_once '../includes/header.php';
?>

<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        
        <div class="content-area">
            <!-- Stat Cards -->
            <div class="stat-cards">
                <div class="stat-card primary">
                    <div class="stat-info">
                        <h4>Total Students</h4>
                        <div class="stat-number"><?php echo number_format($totalStudents); ?></div>
                        <div class="stat-change positive"><i class="fas fa-arrow-up"></i> Active</div>
                    </div>
                    <div class="stat-icon primary"><i class="fas fa-user-graduate"></i></div>
                </div>

                <div class="stat-card success">
                    <div class="stat-info">
                        <h4>Total Teachers</h4>
                        <div class="stat-number"><?php echo number_format($totalTeachers); ?></div>
                        <div class="stat-change positive"><i class="fas fa-arrow-up"></i> Active</div>
                    </div>
                    <div class="stat-icon success"><i class="fas fa-chalkboard-teacher"></i></div>
                </div>

                <div class="stat-card warning">
                    <div class="stat-info">
                        <h4>Active Courses</h4>
                        <div class="stat-number"><?php echo number_format($totalCourses); ?></div>
                        <div class="stat-change positive"><i class="fas fa-check"></i> Running</div>
                    </div>
                    <div class="stat-icon warning"><i class="fas fa-book"></i></div>
                </div>

                <div class="stat-card danger">
                    <div class="stat-info">
                        <h4>Pending Complaints</h4>
                        <div class="stat-number"><?php echo number_format($totalComplaints); ?></div>
                        <div class="stat-change negative"><i class="fas fa-exclamation"></i> Needs Action</div>
                    </div>
                    <div class="stat-icon danger"><i class="fas fa-exclamation-triangle"></i></div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="grid-2 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-bar mr-2 text-primary"></i> Department-wise Students</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="deptChart" height="250"></canvas>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-pie mr-2 text-primary"></i> Monthly Attendance</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="attendanceChart" height="250"></canvas>
                    </div>
                </div>
            </div>

            <!-- Recent Data Row -->
            <div class="grid-2">
                <!-- Recent Students -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-user-graduate mr-2 text-primary"></i> Recent Students</h3>
                        <a href="students.php" class="btn btn-sm btn-outline">View All</a>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Department</th>
                                        <th>Semester</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($recentStudents)): ?>
                                        <tr><td colspan="4" class="text-center text-muted p-4">No students found</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($recentStudents as $st): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-center gap-2">
                                                    <div class="avatar avatar-sm" style="background: linear-gradient(135deg, var(--primary), var(--accent));">
                                                        <?php echo strtoupper(substr($st['first_name'], 0, 1)); ?>
                                                    </div>
                                                    <div>
                                                        <div class="fw-semibold" style="font-size:0.8125rem;"><?php echo sanitizeOutput($st['first_name'] . ' ' . $st['last_name']); ?></div>
                                                        <div class="text-muted" style="font-size:0.7rem;"><?php echo sanitizeOutput($st['enrollment_no']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><span class="badge badge-primary"><?php echo sanitizeOutput($st['dept_name']); ?></span></td>
                                            <td>Sem <?php echo $st['semester']; ?></td>
                                            <td><span class="badge badge-success">Active</span></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Recent Notices -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-bullhorn mr-2 text-warning"></i> Recent Notices</h3>
                        <a href="notices.php" class="btn btn-sm btn-outline">View All</a>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <?php if (empty($recentNotices)): ?>
                            <div class="empty-state">
                                <i class="fas fa-bullhorn"></i>
                                <h3>No notices yet</h3>
                                <p>Create your first notice</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recentNotices as $notice): ?>
                            <div style="padding: 14px 20px; border-bottom: 1px solid var(--border-color);">
                                <div class="d-flex align-center justify-between mb-1">
                                    <span class="badge badge-<?php 
                                        echo $notice['type'] === 'urgent' ? 'danger' : 
                                            ($notice['type'] === 'exam' ? 'warning' : 
                                            ($notice['type'] === 'event' ? 'info' : 'primary')); 
                                    ?>"><?php echo ucfirst($notice['type']); ?></span>
                                    <small class="text-muted"><?php echo timeAgo($notice['created_at']); ?></small>
                                </div>
                                <h4 style="font-size: 0.875rem; margin-bottom: 4px;"><?php echo sanitizeOutput($notice['title']); ?></h4>
                                <p style="font-size: 0.8rem; color: var(--text-muted); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                    <?php echo sanitizeOutput(substr($notice['content'], 0, 120)); ?>...
                                </p>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
// Department Chart
const deptLabels = <?php echo json_encode(array_column($deptStats, 'code')); ?>;
const deptData = <?php echo json_encode(array_column($deptStats, 'student_count')); ?>;

new Chart(document.getElementById('deptChart'), {
    type: 'bar',
    data: {
        labels: deptLabels,
        datasets: [{
            label: 'Students',
            data: deptData,
            backgroundColor: [
                'rgba(99, 102, 241, 0.8)',
                'rgba(6, 182, 212, 0.8)',
                'rgba(16, 185, 129, 0.8)',
                'rgba(245, 158, 11, 0.8)',
                'rgba(239, 68, 68, 0.8)',
                'rgba(139, 92, 246, 0.8)',
                'rgba(59, 130, 246, 0.8)',
                'rgba(236, 72, 153, 0.8)'
            ],
            borderRadius: 8,
            borderSkipped: false,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: { stepSize: 1 },
                grid: { color: 'rgba(0,0,0,0.05)' }
            },
            x: {
                grid: { display: false }
            }
        }
    }
});

// Attendance Chart
new Chart(document.getElementById('attendanceChart'), {
    type: 'doughnut',
    data: {
        labels: ['Present', 'Absent', 'Late'],
        datasets: [{
            data: [<?php echo $attStats['present']; ?>, <?php echo $attStats['absent']; ?>, <?php echo $attStats['late']; ?>],
            backgroundColor: [
                'rgba(16, 185, 129, 0.8)',
                'rgba(239, 68, 68, 0.8)',
                'rgba(245, 158, 11, 0.8)'
            ],
            borderWidth: 0,
            cutout: '65%'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
                labels: { padding: 20, usePointStyle: true }
            }
        }
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
