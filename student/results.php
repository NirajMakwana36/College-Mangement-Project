<?php
require_once '../includes/auth.php';
$auth->requireLogin('student');
$pageTitle = 'My Academic Performance';
$pageSubtitle = 'View exam results, grades, and assignment marks';
$studentId = $_SESSION['student_id'];

// Get exam results
$results = $db->select("SELECT r.*, sub.name as subject_name, sub.code as subject_code, sub.credit_hours,
    e.name as exam_name, e.exam_type, e.academic_year, e.start_date
    FROM results r JOIN subjects sub ON r.subject_id=sub.id JOIN exams e ON r.exam_id=e.id
    WHERE r.student_id=:s AND r.published=1 ORDER BY e.start_date DESC, sub.name",['s'=>$studentId]);

// Get assignment marks
$assignmentMarks = $db->select("SELECT sub.*, a.title as assignment_title, a.total_marks, s.name as subject_name
    FROM submissions sub JOIN assignments a ON sub.assignment_id=a.id JOIN subjects s ON a.subject_id=s.id
    WHERE sub.student_id=:s AND sub.status='graded' ORDER BY sub.graded_at DESC",['s'=>$studentId]);

// Calculate SGPA
$totalCredits = 0; $totalGradePoints = 0;
foreach ($results as $r) { 
    if ($r['grade_point']) {
        $totalCredits += $r['credit_hours']; 
        $totalGradePoints += $r['grade_point'] * $r['credit_hours'];
    }
}
$sgpa = $totalCredits > 0 ? round($totalGradePoints / $totalCredits, 2) : 0;

// Calculate average assignment score
$avgAssignScore = 0;
if (!empty($assignmentMarks)) {
    $totalAssignMarks = 0;
    $totalAssignPoints = 0;
    foreach ($assignmentMarks as $a) {
        $totalAssignMarks += $a['marks_obtained'] ?? 0;
        $totalAssignPoints += $a['total_marks'] ?? 100;
    }
    $avgAssignScore = $totalAssignPoints > 0 ? round(($totalAssignMarks / $totalAssignPoints) * 100, 1) : 0;
}

// Group exam results by exam
$examGroups = [];
foreach ($results as $r) { 
    if (!isset($examGroups[$r['exam_name']])) {
        $examGroups[$r['exam_name']] = [];
    }
    $examGroups[$r['exam_name']][] = $r;
}

require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <!-- Summary Cards -->
            <div class="grid-3" style="margin-bottom:30px;">
                <!-- SGPA Card -->
                <div class="card" style="text-align:center;">
                    <div class="card-body" style="padding:25px;">
                        <div style="width:90px;height:90px;border-radius:50%;margin:0 auto 15px;background:linear-gradient(135deg,var(--primary),var(--accent));display:flex;align-items:center;justify-content:center;">
                            <span style="font-size:1.8rem;font-weight:800;color:#fff;"><?php echo $sgpa;?></span>
                        </div>
                        <h4>Overall SGPA</h4>
                        <p class="text-muted" style="font-size:0.85rem;margin:0;">Cumulative Grade Point</p>
                        <p style="font-size:0.75rem;color:var(--gray);margin:8px 0 0 0;"><?php echo $totalCredits;?> credits | <?php echo count($results);?> subjects</p>
                    </div>
                </div>

                <!-- Exam Performance Card -->
                <div class="card" style="text-align:center;">
                    <div class="card-body" style="padding:25px;">
                        <div style="width:90px;height:90px;border-radius:50%;margin:0 auto 15px;background:linear-gradient(135deg,#FF6B6B,#FF8E72);display:flex;align-items:center;justify-content:center;">
                            <span style="font-size:1.8rem;font-weight:800;color:#fff;"><?php 
                                // Calculate exam average
                                $examTotal = 0; $examObtained = 0;
                                foreach($results as $r) { 
                                    $examTotal += $r['total_marks']; 
                                    $examObtained += $r['marks_obtained']; 
                                }
                                echo $examTotal > 0 ? round(($examObtained/$examTotal)*100) : '—';
                            ?>%</span>
                        </div>
                        <h4>Exam Average</h4>
                        <p class="text-muted" style="font-size:0.85rem;margin:0;">Total Exam Performance</p>
                        <p style="font-size:0.75rem;color:var(--gray);margin:8px 0 0 0;"><?php echo count($examGroups);?> exams attempted</p>
                    </div>
                </div>

                <!-- Assignment Performance Card -->
                <div class="card" style="text-align:center;">
                    <div class="card-body" style="padding:25px;">
                        <div style="width:90px;height:90px;border-radius:50%;margin:0 auto 15px;background:linear-gradient(135deg,#4ECDC4,#44A08D);display:flex;align-items:center;justify-content:center;">
                            <span style="font-size:1.8rem;font-weight:800;color:#fff;"><?php echo $avgAssignScore;?>%</span>
                        </div>
                        <h4>Assignment Score</h4>
                        <p class="text-muted" style="font-size:0.85rem;margin:0;">Cumulative Assignment Average</p>
                        <p style="font-size:0.75rem;color:var(--gray);margin:8px 0 0 0;"><?php echo count($assignmentMarks);?> assignments graded</p>
                    </div>
                </div>
            </div>

            <!-- Exam Results Section -->
            <?php if(!empty($results)):?>
            <h3 style="margin-bottom:20px;"><i class="fas fa-graduation-cap mr-2"></i>Exam Results</h3>
            
            <?php foreach($examGroups as $examName => $examResults):
                $examTotal = 0; $examObtained = 0;
                foreach($examResults as $r) { 
                    $examTotal += $r['total_marks']; 
                    $examObtained += $r['marks_obtained']; 
                }
                $examPct = $examTotal > 0 ? round(($examObtained/$examTotal)*100,1) : 0;
            ?>
            <div class="card mb-4">
                <div class="card-header">
                    <div class="d-flex justify-between align-center">
                        <h3><i class="fas fa-file-alt mr-2"></i><?php echo sanitizeOutput($examName);?></h3>
                        <div>
                            <span class="badge badge-primary" style="font-size:0.95rem;padding:6px 12px;"><?php echo $examObtained;?>/<?php echo $examTotal;?> marks</span>
                            <span class="badge badge-info" style="font-size:0.95rem;padding:6px 12px;margin-left:8px;"><?php echo $examPct;?>%</span>
                        </div>
                    </div>
                </div>
                <div class="card-body" style="padding:0;"><div class="table-responsive"><table class="data-table">
                    <thead><tr><th>Subject</th><th>Code</th><th>Credits</th><th>Marks Obtained</th><th>Percentage</th><th>Grade</th><th>Grade Point</th></tr></thead>
                    <tbody>
                    <?php foreach($examResults as $r):
                        $percentage = $r['total_marks'] > 0 ? round(($r['marks_obtained'] / $r['total_marks']) * 100, 1) : 0;
                    ?>
                    <tr>
                        <td class="fw-semibold"><?php echo sanitizeOutput($r['subject_name']);?></td>
                        <td><code><?php echo $r['subject_code'];?></code></td>
                        <td><?php echo $r['credit_hours'];?></td>
                        <td><strong><?php echo number_format($r['marks_obtained'],2);?></strong> / <?php echo $r['total_marks'];?></td>
                        <td><strong style="color:var(--primary);"><?php echo $percentage;?>%</strong></td>
                        <td><span class="badge badge-<?php echo $r['grade']==='F'?'danger':($r['grade'][0]==='A'?'success':($r['grade'][0]==='B'?'warning':'info'));?>"><?php echo $r['grade'];?></span></td>
                        <td class="fw-bold"><?php echo $r['grade_point'];?> / 10</td>
                    </tr>
                    <?php endforeach;?>
                    </tbody>
                </table></div></div>
            </div>
            <?php endforeach;?>
            <?php else:?>
            <div class="card"><div class="empty-state"><i class="fas fa-chart-line"></i><h3>No exam results published</h3><p>Exam results will appear here once they are graded and published by instructors.</p></div></div>
            <?php endif;?>

            <!-- Assignment Marks Section -->
            <?php if(!empty($assignmentMarks)):?>
            <h3 style="margin:30px 0 20px 0;"><i class="fas fa-tasks mr-2"></i>Assignment Performance</h3>
            
            <div class="card">
                <div class="card-body" style="padding:0;"><div class="table-responsive"><table class="data-table">
                    <thead><tr><th>Assignment</th><th>Marks Obtained</th><th>Grade/Status</th><th>Graded On</th></tr></thead>
                    <tbody>
                    <?php foreach($assignmentMarks as $a):
                        $percentage = $a['total_marks'] > 0 ? round(($a['marks_obtained'] / $a['total_marks']) * 100, 1) : 0;
                        $grade = $percentage >= 90 ? 'A+' : ($percentage >= 80 ? 'A' : ($percentage >= 70 ? 'B+' : ($percentage >= 60 ? 'B' : ($percentage >= 50 ? 'C' : 'F'))));
                    ?>
                    <tr>
                        <td class="fw-semibold"><?php echo sanitizeOutput($a['assignment_title']);?></td>
                        <td><strong><?php echo $a['marks_obtained'];?> / <?php echo $a['total_marks'];?></strong> <span style="color:var(--gray);">(<?php echo $percentage;?>%)</span></td>
                        <td><span class="badge badge-<?php echo $grade==='F'?'danger':($grade[0]==='A'?'success':'warning');?>"><?php echo $grade;?></span></td>
                        <td style="font-size:0.85rem;"><?php echo $a['graded_at'] ? formatDateTime($a['graded_at']) : '—';?></td>
                    </tr>
                    <?php endforeach;?>
                    </tbody>
                </table></div></div>
            </div>
            <?php else:?>
            <div style="margin:30px 0 0 0;">
            <div class="card"><div class="empty-state"><i class="fas fa-tasks"></i><h3>No graded assignments yet</h3><p>Your assignment marks will appear here once they are graded.</p></div></div>
            </div>
            <?php endif;?>

        </div>
    </main>
</div>
<?php require_once '../includes/footer.php'; ?>
