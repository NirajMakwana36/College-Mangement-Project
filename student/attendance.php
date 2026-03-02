<?php
require_once '../includes/auth.php';
$auth->requireLogin('student');
$pageTitle = 'My Attendance';
$pageSubtitle = 'View attendance records';
$studentId = $_SESSION['student_id'];

$subjects = $db->select("SELECT sub.id, sub.name, sub.code, sub.credit_hours,
    COUNT(CASE WHEN a.status='present' THEN 1 END) as present,
    COUNT(CASE WHEN a.status='absent' THEN 1 END) as absent,
    COUNT(CASE WHEN a.status='late' THEN 1 END) as late,
    COUNT(a.id) as total
    FROM subjects sub JOIN enrollments e ON sub.course_id=e.course_id AND sub.semester=e.semester
    LEFT JOIN attendance a ON a.subject_id=sub.id AND a.student_id=:s
    WHERE e.student_id=:s2 AND e.status='active' AND sub.status='active'
    GROUP BY sub.id ORDER BY sub.name",['s'=>$studentId,'s2'=>$studentId]);

$warningPct = (int)(getSettingValue('attendance_warning_percent') ?? 75);
$overallTotal = array_sum(array_column($subjects, 'total'));
$overallPresent = array_sum(array_column($subjects, 'present'));
$overallPct = $overallTotal > 0 ? round(($overallPresent/$overallTotal)*100,1) : 0;

require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <!-- Overall Attendance -->
            <div class="card mb-4">
                <div class="card-body text-center" style="padding:30px;">
                    <div style="width:120px;height:120px;border-radius:50%;margin:0 auto 16px;border:6px solid <?php echo $overallPct<$warningPct?'var(--danger)':'var(--success)';?>;display:flex;align-items:center;justify-content:center;flex-direction:column;">
                        <span style="font-size:2rem;font-weight:800;color:<?php echo $overallPct<$warningPct?'var(--danger)':'var(--success)';?>;"><?php echo $overallPct;?>%</span>
                    </div>
                    <h3>Overall Attendance</h3>
                    <p class="text-muted">Total: <?php echo $overallPresent;?> present out of <?php echo $overallTotal;?> classes</p>
                    <?php if($overallPct < $warningPct):?>
                    <div class="alert alert-danger mt-3"><i class="fas fa-exclamation-triangle mr-2"></i>Your attendance is below <?php echo $warningPct;?>%. Please attend more classes!</div>
                    <?php endif;?>
                </div>
            </div>

            <!-- Subject-wise Breakdown -->
            <div class="card">
                <div class="card-header"><h3>Subject-wise Attendance</h3></div>
                <div class="card-body" style="padding:0;"><div class="table-responsive"><table class="data-table">
                    <thead><tr><th>Subject</th><th>Present</th><th>Absent</th><th>Late</th><th>Total</th><th>Percentage</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach($subjects as $s): $pct = $s['total']>0?round(($s['present']/$s['total'])*100,1):0; ?>
                    <tr>
                        <td><div class="fw-semibold"><?php echo sanitizeOutput($s['name']);?></div><code class="text-muted" style="font-size:0.7rem;"><?php echo $s['code'];?></code></td>
                        <td class="text-success fw-bold"><?php echo $s['present'];?></td>
                        <td class="text-danger fw-bold"><?php echo $s['absent'];?></td>
                        <td class="text-warning fw-bold"><?php echo $s['late'];?></td>
                        <td><?php echo $s['total'];?></td>
                        <td>
                            <div class="d-flex align-center gap-2">
                                <div class="progress-bar" style="width:80px;"><div class="progress-fill <?php echo $pct<$warningPct?'danger':($pct<85?'warning':'success');?>" style="width:<?php echo $pct;?>%"></div></div>
                                <span class="fw-bold"><?php echo $pct;?>%</span>
                            </div>
                        </td>
                        <td>
                            <?php if($pct >= $warningPct):?><span class="badge badge-success"><i class="fas fa-check"></i> OK</span>
                            <?php else:?><span class="badge badge-danger"><i class="fas fa-exclamation-triangle"></i> Low</span><?php endif;?>
                        </td>
                    </tr>
                    <?php endforeach;?>
                    </tbody>
                </table></div></div>
            </div>
        </div>
    </main>
</div>
<?php require_once '../includes/footer.php'; ?>
