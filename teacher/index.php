<?php
/**
 * Teacher Dashboard
 */
require_once '../includes/auth.php';
$auth->requireLogin('teacher');
$pageTitle = 'Dashboard';
$pageSubtitle = 'Welcome, ' . ($_SESSION['full_name'] ?? 'Teacher');
$teacherId = $_SESSION['teacher_id'];

// Today's lectures
$today = date('l');
$todayLectures = $db->select("SELECT tt.*, sub.name as subject_name, sub.code as subject_code, c.name as course_name
    FROM timetable tt JOIN subjects sub ON tt.subject_id=sub.id JOIN courses c ON tt.course_id=c.id
    WHERE tt.teacher_id=:t AND tt.day_of_week=:d AND tt.status='active' ORDER BY tt.start_time",
    ['t'=>$teacherId, 'd'=>$today]);

// My subjects
$mySubjects = $db->select("SELECT s.*, c.name as course_name FROM subjects s JOIN courses c ON s.course_id=c.id WHERE s.teacher_id=:t AND s.status='active'",['t'=>$teacherId]);

// Pending grading
$pendingGrading = $db->count("SELECT COUNT(*) FROM submissions sub JOIN assignments a ON sub.assignment_id=a.id WHERE a.teacher_id=:t AND sub.status='submitted'",['t'=>$teacherId]);

// Total students in my subjects
$totalStudents = $db->count("SELECT COUNT(DISTINCT e.student_id) FROM enrollments e JOIN subjects s ON e.course_id=s.course_id AND e.semester=s.semester WHERE s.teacher_id=:t AND e.status='active'",['t'=>$teacherId]);

// Recent submissions
$recentSubs = $db->select("SELECT sub.*, a.title as assignment_title, CONCAT(s.first_name,' ',s.last_name) as student_name, s.enrollment_no
    FROM submissions sub JOIN assignments a ON sub.assignment_id=a.id JOIN students s ON sub.student_id=s.id
    WHERE a.teacher_id=:t ORDER BY sub.submitted_at DESC LIMIT 5",['t'=>$teacherId]);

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
                    <div class="stat-info"><h4>Today's Lectures</h4><div class="stat-number"><?php echo count($todayLectures);?></div><div class="stat-change positive"><?php echo $today;?></div></div>
                    <div class="stat-icon primary"><i class="fas fa-chalkboard"></i></div>
                </div>
                <div class="stat-card warning">
                    <div class="stat-info"><h4>Pending Grading</h4><div class="stat-number"><?php echo $pendingGrading;?></div><div class="stat-change negative">Submissions</div></div>
                    <div class="stat-icon warning"><i class="fas fa-clipboard-list"></i></div>
                </div>
                <div class="stat-card success">
                    <div class="stat-info"><h4>My Students</h4><div class="stat-number"><?php echo $totalStudents;?></div></div>
                    <div class="stat-icon success"><i class="fas fa-users"></i></div>
                </div>
                <div class="stat-card info">
                    <div class="stat-info"><h4>Unread Messages</h4><div class="stat-number"><?php echo $unreadMsgs;?></div></div>
                    <div class="stat-icon info"><i class="fas fa-envelope"></i></div>
                </div>
            </div>

            <div class="grid-2">
                <!-- Today's Schedule -->
                <div class="card">
                    <div class="card-header"><h3><i class="fas fa-calendar-day mr-2 text-primary"></i>Today's Schedule</h3></div>
                    <div class="card-body">
                        <?php if(empty($todayLectures)):?>
                        <div class="empty-state" style="padding:30px;"><i class="fas fa-coffee"></i><h3>No lectures today</h3><p>Enjoy your day!</p></div>
                        <?php else: foreach($todayLectures as $lec):?>
                        <div class="d-flex align-center gap-3 mb-3" style="padding:12px;background:var(--gray-50);border-radius:var(--border-radius-sm);border-left:3px solid var(--primary);">
                            <div style="min-width:80px;text-align:center;">
                                <div class="fw-bold" style="font-size:0.875rem;color:var(--primary);"><?php echo date('h:i A',strtotime($lec['start_time']));?></div>
                                <div class="text-muted" style="font-size:0.75rem;"><?php echo date('h:i A',strtotime($lec['end_time']));?></div>
                            </div>
                            <div>
                                <div class="fw-semibold" style="font-size:0.875rem;"><?php echo sanitizeOutput($lec['subject_name']);?> <span class="badge badge-primary"><?php echo $lec['subject_code'];?></span></div>
                                <div class="text-muted" style="font-size:0.8rem;"><i class="fas fa-map-marker-alt mr-1"></i><?php echo sanitizeOutput($lec['room']);?> | <?php echo sanitizeOutput($lec['course_name']);?></div>
                            </div>
                        </div>
                        <?php endforeach; endif;?>
                    </div>
                </div>

                <!-- Recent Submissions -->
                <div class="card">
                    <div class="card-header"><h3><i class="fas fa-file-upload mr-2 text-warning"></i>Recent Submissions</h3><a href="assignments.php" class="btn btn-sm btn-outline">View All</a></div>
                    <div class="card-body" style="padding:0;">
                        <?php if(empty($recentSubs)):?>
                        <div class="empty-state" style="padding:30px;"><i class="fas fa-inbox"></i><h3>No submissions</h3></div>
                        <?php else:?>
                        <table class="data-table"><tbody>
                        <?php foreach($recentSubs as $s):?>
                        <tr>
                            <td><div class="fw-semibold" style="font-size:0.8125rem;"><?php echo sanitizeOutput($s['student_name']);?></div><div class="text-muted" style="font-size:0.7rem;"><?php echo $s['enrollment_no'];?></div></td>
                            <td style="font-size:0.8rem;"><?php echo sanitizeOutput($s['assignment_title']);?></td>
                            <td><span class="badge badge-<?php echo $s['status']==='graded'?'success':($s['status']==='late'?'danger':'warning');?>"><?php echo ucfirst($s['status']);?></span></td>
                            <td class="text-muted" style="font-size:0.75rem;"><?php echo timeAgo($s['submitted_at']);?></td>
                        </tr>
                        <?php endforeach;?>
                        </tbody></table>
                        <?php endif;?>
                    </div>
                </div>
            </div>

            <!-- My Subjects -->
            <div class="card mt-4">
                <div class="card-header"><h3><i class="fas fa-book mr-2 text-success"></i>My Subjects</h3></div>
                <div class="card-body">
                    <div class="grid-3">
                        <?php foreach($mySubjects as $sub):?>
                        <div style="padding:16px;background:var(--gray-50);border-radius:var(--border-radius-sm);border:1px solid var(--border-color);">
                            <div class="d-flex justify-between align-center mb-2">
                                <span class="badge badge-primary"><?php echo sanitizeOutput($sub['code']);?></span>
                                <span class="badge badge-<?php echo $sub['type']==='practical'?'warning':'success';?>"><?php echo ucfirst($sub['type']);?></span>
                            </div>
                            <h4 style="font-size:0.9rem;" class="mb-1"><?php echo sanitizeOutput($sub['name']);?></h4>
                            <p class="text-muted" style="font-size:0.8rem;"><?php echo sanitizeOutput($sub['course_name']);?> | Sem <?php echo $sub['semester'];?> | <?php echo $sub['credit_hours'];?> Credits</p>
                        </div>
                        <?php endforeach;?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
<?php require_once '../includes/footer.php'; ?>
