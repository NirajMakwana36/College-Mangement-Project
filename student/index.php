<?php
require_once '../includes/auth.php';
$auth->requireLogin('student');
$pageTitle = 'Dashboard';
$pageSubtitle = 'Welcome, ' . ($_SESSION['full_name'] ?? 'Student');
$studentId = $_SESSION['student_id'];
$semester = $_SESSION['semester'];

// Today's schedule
$today = date('l');
$todayClasses = $db->select("SELECT tt.*, sub.name as subject_name, sub.code as subject_code, CONCAT(t.first_name,' ',t.last_name) as teacher_name
    FROM timetable tt JOIN subjects sub ON tt.subject_id=sub.id JOIN teachers t ON tt.teacher_id=t.id
    JOIN enrollments e ON tt.course_id=e.course_id AND tt.semester=e.semester
    WHERE e.student_id=:s AND e.status='active' AND tt.day_of_week=:d AND tt.status='active' ORDER BY tt.start_time",
    ['s'=>$studentId,'d'=>$today]);

// Attendance percentage
$attTotal = $db->count("SELECT COUNT(*) FROM attendance WHERE student_id=:s",['s'=>$studentId]);
$attPresent = $db->count("SELECT COUNT(*) FROM attendance WHERE student_id=:s AND status='present'",['s'=>$studentId]);
$attPct = $attTotal > 0 ? round(($attPresent/$attTotal)*100,1) : 0;

// Pending assignments
$pendingAssign = $db->select("SELECT a.*, sub.name as subject_name, sub.code as subject_code
    FROM assignments a JOIN subjects sub ON a.subject_id=sub.id
    JOIN enrollments e ON sub.course_id=e.course_id AND sub.semester=e.semester
    WHERE e.student_id=:s AND e.status='active' AND a.due_date >= NOW()
    AND a.id NOT IN (SELECT assignment_id FROM submissions WHERE student_id=:s2)
    ORDER BY a.due_date LIMIT 5",['s'=>$studentId,'s2'=>$studentId]);

// Recent results
$recentResults = $db->select("SELECT r.*, sub.name as subject_name, sub.code as subject_code, ex.name as exam_name
    FROM results r JOIN subjects sub ON r.subject_id=sub.id JOIN exams ex ON r.exam_id=ex.id
    WHERE r.student_id=:s ORDER BY r.created_at DESC LIMIT 5",['s'=>$studentId]);

// Recent notices
$notices = $db->select("SELECT * FROM notices WHERE published=1 AND (target_audience='all' OR target_audience='students') ORDER BY created_at DESC LIMIT 5");

// Unread messages
$unreadMsgs = $db->count("SELECT COUNT(*) FROM messages WHERE receiver_id=:r AND is_read=0",['r'=>$_SESSION['user_id']]);

require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <div class="stat-cards">
                <div class="stat-card primary">
                    <div class="stat-info"><h4>Today's Classes</h4><div class="stat-number"><?php echo count($todayClasses);?></div><div class="stat-change positive"><?php echo $today;?></div></div>
                    <div class="stat-icon primary"><i class="fas fa-calendar-day"></i></div>
                </div>
                <div class="stat-card <?php echo $attPct<75?'danger':'success';?>">
                    <div class="stat-info"><h4>Attendance</h4><div class="stat-number"><?php echo $attPct;?>%</div>
                        <div class="progress-bar mt-1" style="width:100px;"><div class="progress-fill <?php echo $attPct<75?'danger':'success';?>" style="width:<?php echo $attPct;?>%"></div></div>
                    </div>
                    <div class="stat-icon <?php echo $attPct<75?'danger':'success';?>"><i class="fas fa-clipboard-check"></i></div>
                </div>
                <div class="stat-card warning">
                    <div class="stat-info"><h4>Pending Tasks</h4><div class="stat-number"><?php echo count($pendingAssign);?></div></div>
                    <div class="stat-icon warning"><i class="fas fa-tasks"></i></div>
                </div>
                <div class="stat-card info">
                    <div class="stat-info"><h4>Messages</h4><div class="stat-number"><?php echo $unreadMsgs;?></div></div>
                    <div class="stat-icon info"><i class="fas fa-envelope"></i></div>
                </div>
            </div>

            <div class="grid-2">
                <!-- Today's Schedule -->
                <div class="card">
                    <div class="card-header"><h3><i class="fas fa-clock mr-2 text-primary"></i>Today's Schedule</h3></div>
                    <div class="card-body">
                        <?php if(empty($todayClasses)):?>
                        <div class="empty-state" style="padding:30px;"><i class="fas fa-umbrella-beach"></i><h3>No classes today!</h3></div>
                        <?php else: foreach($todayClasses as $c):?>
                        <div class="d-flex align-center gap-3 mb-3" style="padding:12px;background:var(--gray-50);border-radius:var(--border-radius-sm);border-left:3px solid var(--primary);">
                            <div style="min-width:70px;text-align:center;">
                                <div class="fw-bold" style="font-size:0.8rem;color:var(--primary);"><?php echo date('h:i A',strtotime($c['start_time']));?></div>
                                <div class="text-muted" style="font-size:0.7rem;"><?php echo date('h:i A',strtotime($c['end_time']));?></div>
                            </div>
                            <div>
                                <div class="fw-semibold" style="font-size:0.875rem;"><?php echo sanitizeOutput($c['subject_name']);?></div>
                                <div class="text-muted" style="font-size:0.75rem;"><i class="fas fa-user mr-1"></i><?php echo sanitizeOutput($c['teacher_name']);?> | <i class="fas fa-map-marker-alt mr-1"></i><?php echo sanitizeOutput($c['room']);?></div>
                            </div>
                        </div>
                        <?php endforeach; endif;?>
                    </div>
                </div>

                <!-- Pending Assignments -->
                <div class="card">
                    <div class="card-header"><h3><i class="fas fa-tasks mr-2 text-warning"></i>Pending Assignments</h3><a href="assignments.php" class="btn btn-sm btn-outline">View All</a></div>
                    <div class="card-body">
                        <?php if(empty($pendingAssign)):?>
                        <div class="empty-state" style="padding:30px;"><i class="fas fa-check-circle text-success"></i><h3>All caught up!</h3></div>
                        <?php else: foreach($pendingAssign as $a):
                            $daysLeft = max(0, (int)((strtotime($a['due_date']) - time()) / 86400));
                        ?>
                        <div class="d-flex justify-between align-center mb-3" style="padding:10px;background:var(--gray-50);border-radius:var(--border-radius-sm);">
                            <div>
                                <div class="fw-semibold" style="font-size:0.8125rem;"><?php echo sanitizeOutput($a['title']);?></div>
                                <div class="text-muted" style="font-size:0.75rem;"><span class="badge badge-primary"><?php echo $a['subject_code'];?></span> <?php echo $a['total_marks'];?> marks</div>
                            </div>
                            <span class="badge badge-<?php echo $daysLeft<=1?'danger':($daysLeft<=3?'warning':'success');?>"><?php echo $daysLeft;?>d left</span>
                        </div>
                        <?php endforeach; endif;?>
                    </div>
                </div>
            </div>

            <div class="grid-2 mt-4">
                <!-- Recent Results -->
                <div class="card">
                    <div class="card-header"><h3><i class="fas fa-chart-line mr-2 text-success"></i>Recent Results</h3></div>
                    <div class="card-body" style="padding:0;">
                        <table class="data-table"><tbody>
                        <?php foreach($recentResults as $r):?>
                        <tr><td><span class="badge badge-primary"><?php echo $r['subject_code'];?></span> <?php echo sanitizeOutput($r['subject_name']);?></td>
                            <td class="fw-bold"><?php echo $r['marks_obtained'];?>/<?php echo $r['total_marks'];?></td>
                            <td><span class="badge badge-<?php echo $r['grade']==='F'?'danger':'success';?>"><?php echo $r['grade'];?></span></td></tr>
                        <?php endforeach;?>
                        <?php if(empty($recentResults)):?><tr><td class="text-center p-4 text-muted">No results yet</td></tr><?php endif;?>
                        </tbody></table>
                    </div>
                </div>

                <!-- Notices -->
                <div class="card">
                    <div class="card-header"><h3><i class="fas fa-bullhorn mr-2 text-info"></i>Recent Notices</h3></div>
                    <div class="card-body">
                        <?php foreach($notices as $n):?>
                        <div class="mb-3" style="padding:10px;background:var(--gray-50);border-radius:var(--border-radius-sm);">
                            <div class="d-flex justify-between align-center mb-1">
                                <span class="badge badge-<?php echo $n['type']==='urgent'?'danger':'info';?>"><?php echo ucfirst($n['type']);?></span>
                                <small class="text-muted"><?php echo timeAgo($n['created_at']);?></small>
                            </div>
                            <h4 style="font-size:0.875rem;"><?php echo sanitizeOutput($n['title']);?></h4>
                        </div>
                        <?php endforeach;?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
<?php require_once '../includes/footer.php'; ?>
