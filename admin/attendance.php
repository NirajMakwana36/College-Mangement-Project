<?php
/**
 * Admin - Attendance Analytics
 */
require_once '../includes/auth.php';
$auth->requireLogin('admin');
$pageTitle = 'Attendance Analytics';
$pageSubtitle = 'Department-wise attendance reports';

// Export CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $deptId = (int)($_GET['dept'] ?? 0);
    $month = sanitize($_GET['month'] ?? date('Y-m'));
    $where = "1=1";
    $params = [];
    if ($deptId) { $where .= " AND s.department_id = :d"; $params['d'] = $deptId; }
    $where .= " AND DATE_FORMAT(a.date, '%Y-%m') = :m";
    $params['m'] = $month;
    
    $data = $db->select("SELECT s.enrollment_no, CONCAT(s.first_name,' ',s.last_name) as name, d.name as department,
        COUNT(CASE WHEN a.status='present' THEN 1 END) as present, COUNT(CASE WHEN a.status='absent' THEN 1 END) as absent,
        COUNT(CASE WHEN a.status='late' THEN 1 END) as late, COUNT(a.id) as total
        FROM students s JOIN departments d ON s.department_id=d.id LEFT JOIN attendance a ON s.id=a.student_id AND $where
        GROUP BY s.id ORDER BY d.name, s.first_name", $params);
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="attendance_report_'.$month.'.csv"');
    $fp = fopen('php://output', 'w');
    fputcsv($fp, ['Enrollment No', 'Name', 'Department', 'Present', 'Absent', 'Late', 'Total', 'Percentage']);
    foreach ($data as $row) {
        $pct = $row['total'] > 0 ? round(($row['present'] / $row['total']) * 100, 1) : 0;
        fputcsv($fp, [$row['enrollment_no'], $row['name'], $row['department'], $row['present'], $row['absent'], $row['late'], $row['total'], $pct.'%']);
    }
    fclose($fp);
    exit;
}

$deptFilter = (int)($_GET['dept'] ?? 0);
$month = sanitize($_GET['month'] ?? date('Y-m'));

$where = "DATE_FORMAT(a.date, '%Y-%m') = :m";
$params = ['m' => $month];
if ($deptFilter) { $where .= " AND s.department_id = :d"; $params['d'] = $deptFilter; }

$report = $db->select("SELECT s.id, s.enrollment_no, CONCAT(s.first_name,' ',s.last_name) as name, d.name as dept_name, d.code as dept_code,
    COUNT(CASE WHEN a.status='present' THEN 1 END) as present, COUNT(CASE WHEN a.status='absent' THEN 1 END) as absent,
    COUNT(CASE WHEN a.status='late' THEN 1 END) as late, COUNT(a.id) as total
    FROM students s JOIN departments d ON s.department_id=d.id LEFT JOIN attendance a ON s.id=a.student_id AND $where
    GROUP BY s.id ORDER BY d.name, s.first_name", $params);

// Department summary
$deptSummary = $db->select("SELECT d.name, d.code,
    COUNT(CASE WHEN a.status='present' THEN 1 END) as present, COUNT(CASE WHEN a.status='absent' THEN 1 END) as absent, COUNT(a.id) as total
    FROM departments d LEFT JOIN students s ON d.id=s.department_id LEFT JOIN attendance a ON s.id=a.student_id AND DATE_FORMAT(a.date,'%Y-%m')=:m
    WHERE d.status='active' GROUP BY d.id ORDER BY d.name", ['m' => $month]);

$departments = $db->select("SELECT * FROM departments WHERE status='active'");
$warningPct = (int)(getSettingValue('attendance_warning_percent') ?? 75);

require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <div class="card mb-4"><div class="card-body">
                <form method="GET" class="d-flex gap-3 align-center flex-wrap">
                    <select name="dept" class="form-control" style="width:auto;min-width:180px;"><option value="">All Departments</option><?php foreach($departments as $d):?><option value="<?php echo $d['id'];?>" <?php echo $deptFilter==$d['id']?'selected':'';?>><?php echo sanitizeOutput($d['name']);?></option><?php endforeach;?></select>
                    <input type="month" name="month" class="form-control" style="width:auto;" value="<?php echo $month; ?>">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Filter</button>
                    <a href="attendance.php?export=csv&dept=<?php echo $deptFilter;?>&month=<?php echo $month;?>" class="btn btn-success btn-sm"><i class="fas fa-download"></i> Export CSV</a>
                </form>
            </div></div>

            <!-- Department Summary -->
            <div class="stat-cards mb-4">
                <?php foreach($deptSummary as $ds): $pct = $ds['total'] > 0 ? round(($ds['present']/$ds['total'])*100,1) : 0; ?>
                <div class="stat-card <?php echo $pct < $warningPct ? 'danger' : 'success'; ?>">
                    <div class="stat-info">
                        <h4><?php echo sanitizeOutput($ds['code']); ?></h4>
                        <div class="stat-number"><?php echo $pct; ?>%</div>
                        <div class="progress-bar mt-2" style="width:120px;"><div class="progress-fill <?php echo $pct<$warningPct?'danger':'success';?>" style="width:<?php echo $pct;?>%"></div></div>
                    </div>
                    <div class="stat-icon <?php echo $pct<$warningPct?'danger':'success';?>"><i class="fas fa-clipboard-check"></i></div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Student Detail -->
            <div class="card"><div class="card-header"><h3>Student Attendance Detail</h3></div>
                <div class="card-body" style="padding:0;"><div class="table-responsive"><table class="data-table">
                    <thead><tr><th>Student</th><th>Department</th><th>Present</th><th>Absent</th><th>Late</th><th>Total</th><th>Percentage</th></tr></thead>
                    <tbody>
                    <?php foreach($report as $r): $pct=$r['total']>0?round(($r['present']/$r['total'])*100,1):0; ?>
                    <tr>
                        <td><div class="fw-semibold" style="font-size:0.8125rem;"><?php echo sanitizeOutput($r['name']);?></div><div class="text-muted" style="font-size:0.7rem;"><?php echo $r['enrollment_no'];?></div></td>
                        <td><span class="badge badge-primary"><?php echo sanitizeOutput($r['dept_code']);?></span></td>
                        <td class="text-success fw-bold"><?php echo $r['present'];?></td>
                        <td class="text-danger fw-bold"><?php echo $r['absent'];?></td>
                        <td class="text-warning fw-bold"><?php echo $r['late'];?></td>
                        <td><?php echo $r['total'];?></td>
                        <td>
                            <div class="d-flex align-center gap-2">
                                <div class="progress-bar" style="width:80px;"><div class="progress-fill <?php echo $pct<$warningPct?'danger':($pct<85?'warning':'success');?>" style="width:<?php echo $pct;?>%"></div></div>
                                <span class="fw-bold <?php echo $pct<$warningPct?'text-danger':'text-success';?>"><?php echo $pct;?>%</span>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div></div>
            </div>
        </div>
    </main>
</div>
<?php require_once '../includes/footer.php'; ?>
