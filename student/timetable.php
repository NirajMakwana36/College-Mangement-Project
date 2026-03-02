<?php
require_once '../includes/auth.php';
$auth->requireLogin('student');
$pageTitle = 'My Timetable';
$pageSubtitle = 'Weekly class schedule and course information';
$studentId = $_SESSION['student_id'];

// Get student's enrolled course information
$studentInfo = $db->selectOne("SELECT s.*, e.semester, c.name as course_name, c.code as course_code
    FROM students s JOIN enrollments e ON s.id=e.student_id JOIN courses c ON e.course_id=c.id
    WHERE s.id=:id AND e.status='active' LIMIT 1", ['id'=>$studentId]);

$schedule = $db->select("SELECT tt.*, sub.name as subject_name, sub.code as subject_code, sub.credit_hours, CONCAT(t.first_name,' ',t.last_name) as teacher_name
    FROM timetable tt JOIN subjects sub ON tt.subject_id=sub.id JOIN teachers t ON tt.teacher_id=t.id
    JOIN enrollments e ON tt.course_id=e.course_id AND tt.semester=e.semester
    WHERE e.student_id=:s AND e.status='active' AND tt.status='active'
    ORDER BY FIELD(tt.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), tt.start_time",['s'=>$studentId]);

$days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
$grouped = [];
foreach ($schedule as $s) {
    if (!isset($grouped[$s['day_of_week']])) {
        $grouped[$s['day_of_week']] = [];
    }
    $grouped[$s['day_of_week']][] = $s;
}

// Get total classes and subjects
$totalClasses = count($schedule);
$uniqueSubjects = [];
foreach ($schedule as $s) {
    $uniqueSubjects[$s['subject_id']] = $s['subject_name'];
}

require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <!-- Course Info Card -->
            <?php if($studentInfo):?>
            <div class="card mb-4" style="background:linear-gradient(135deg, rgba(66,133,244,0.1), rgba(51,35,156,0.1));border-left:4px solid var(--primary);">
                <div class="card-body">
                    <div class="d-flex justify-between align-center flex-wrap">
                        <div>
                            <h3 style="margin:0;margin-bottom:5px;"><?php echo sanitizeOutput($studentInfo['course_name']);?></h3>
                            <p class="text-muted mb-0"><strong>Code:</strong> <?php echo $studentInfo['course_code'];?> | <strong>Semester:</strong> <?php echo $studentInfo['semester'];?> | <strong>Subjects:</strong> <?php echo count($uniqueSubjects);?></p>
                        </div>
                        <div style="text-align:right;">
                            <div style="font-size:2rem;font-weight:800;color:var(--primary);"><?php echo $totalClasses;?></div>
                            <div class="text-muted" style="font-size:0.875rem;">Classes/Week</div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif;?>

            <!-- Filter/View Options -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="d-flex gap-3 align-center flex-wrap">
                        <button class="btn btn-outline btn-sm active" onclick="switchView('daily')"><i class="fas fa-bars mr-1"></i>Daily View</button>
                        <button class="btn btn-outline btn-sm" onclick="switchView('grid')"><i class="fas fa-th mr-1"></i>Grid View</button>
                        <button class="btn btn-outline btn-sm" onclick="switchView('list')"><i class="fas fa-list mr-1"></i>List View</button>
                    </div>
                </div>
            </div>

            <!-- Daily View (Default) -->
            <div id="daily-view">
            <?php foreach($days as $day):?>
                <div class="card mb-3" id="day-<?php echo $day;?>">
                    <div class="card-header" style="<?php echo date('l')===$day?'background:var(--primary-50);border-left:4px solid var(--primary);':'';?>">
                        <h3><i class="fas fa-calendar-day mr-2"></i><?php echo $day;?> <?php if(date('l')===$day):?><span class="badge badge-primary ml-2">Today</span><?php endif;?></h3>
                    </div>
                    <div class="card-body" style="padding:10px 20px;">
                        <?php if(empty($grouped[$day])):?>
                        <p class="text-muted text-center" style="padding:20px;"><i class="fas fa-coffee mr-2"></i>No classes scheduled</p>
                        <?php else: foreach($grouped[$day] as $c):
                            $isNow = (date('l') === $day && strtotime('now') >= strtotime($c['start_time']) && strtotime('now') < strtotime($c['end_time']));
                        ?>
                        <div class="d-flex align-center gap-3 mb-2" style="padding:12px;background:<?php echo $isNow?'var(--primary-50)':'var(--gray-50)';?>;border-radius:var(--border-radius-sm);border-left:3px solid <?php echo $isNow?'var(--primary)':'var(--gray-300)';?>;">
                            <div style="min-width:90px;text-align:center;">
                                <div class="fw-bold" style="font-size:0.9rem;color:var(--primary);"><?php echo date('h:i A',strtotime($c['start_time']));?></div>
                                <div class="text-muted" style="font-size:0.75rem;">to <?php echo date('h:i A',strtotime($c['end_time']));?></div>
                            </div>
                            <div>
                                <div class="fw-semibold" style="font-size:0.875rem;"><?php echo sanitizeOutput($c['subject_name']);?> <span class="badge badge-primary"><?php echo $c['subject_code'];?></span></div>
                                <div class="text-muted" style="font-size:0.75rem;"><i class="fas fa-user mr-1"></i><?php echo sanitizeOutput($c['teacher_name']);?> | <i class="fas fa-map-marker-alt mr-1"></i><?php echo sanitizeOutput($c['room']);?> | <i class="fas fa-book mr-1"></i><?php echo $c['credit_hours'];?> credits</div>
                            </div>
                            <?php if($isNow):?><span class="badge badge-success ml-auto" style="animation:pulse 2s infinite;">Ongoing Now</span><?php endif;?>
                        </div>
                        <?php endforeach; endif;?>
                    </div>
                </div>
            <?php endforeach;?>
            </div>

            <!-- Grid View (Hidden by default) -->
            <div id="grid-view" style="display:none;">
                <style>
                    .grid-timetable { display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:15px; }
                    .tt-slot { padding:15px; border-radius:var(--border-radius-sm); background:var(--gray-50); border-left:3px solid var(--primary); cursor:pointer; transition:all 0.3s; }
                    .tt-slot:hover { transform:translateY(-2px); box-shadow:var(--shadow-sm); }
                    .tt-slot.empty { opacity:0.5; border-left-color:var(--gray-300); }
                </style>
                <div class="grid-timetable">
                    <?php foreach($days as $day):
                        if (empty($grouped[$day])) {
                            echo '<div class="tt-slot empty"><div class="text-muted text-center" style="font-size:0.75rem;">No class</div><strong style="color:var(--gray);display:block;margin-top:5px;">'.$day.'</strong></div>';
                        } else {
                            foreach($grouped[$day] as $c) {
                                echo '<div class="tt-slot"><strong style="font-size:0.85rem;display:block;margin-bottom:8px;">'.$c['subject_code'].'</strong>';
                                echo '<div style="font-size:0.7rem;color:var(--gray);margin-bottom:5px;">'.date('h:i A',strtotime($c['start_time'])).'</div>';
                                echo '<div style="font-size:0.7rem;color:var(--gray);">'.$day.'</div>';
                                echo '<div style="font-size:0.7rem;color:var(--gray);margin-top:5px;">'.$c['room'].'</div></div>';
                            }
                        }
                    ?>
                    <?php endforeach;?>
                </div>
            </div>

            <!-- List View (Hidden by default) -->
            <div id="list-view" style="display:none;">
                <div class="card">
                    <div class="card-body" style="padding:0;">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr><th>Day</th><th>Time</th><th>Subject</th><th>Code</th><th>Teacher</th><th>Room</th><th>Credits</th></tr>
                                </thead>
                                <tbody>
                                <?php 
                                    $allClasses = [];
                                    foreach($days as $day) {
                                        if(!empty($grouped[$day])) {
                                            foreach($grouped[$day] as $c) {
                                                $allClasses[] = ['day'=>$day,'data'=>$c];
                                            }
                                        }
                                    }
                                    foreach($allClasses as $item):
                                ?>
                                    <tr>
                                        <td><strong><?php echo $item['day'];?></strong></td>
                                        <td><?php echo date('h:i A',strtotime($item['data']['start_time'])).' - '.date('h:i A',strtotime($item['data']['end_time']));?></td>
                                        <td><?php echo sanitizeOutput($item['data']['subject_name']);?></td>
                                        <td><code><?php echo $item['data']['subject_code'];?></code></td>
                                        <td><?php echo sanitizeOutput($item['data']['teacher_name']);?></td>
                                        <td><?php echo sanitizeOutput($item['data']['room']);?></td>
                                        <td><?php echo $item['data']['credit_hours'];?></td>
                                    </tr>
                                <?php endforeach;?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
function switchView(view) {
    document.getElementById('daily-view').style.display = view === 'daily' ? 'block' : 'none';
    document.getElementById('grid-view').style.display = view === 'grid' ? 'block' : 'none';
    document.getElementById('list-view').style.display = view === 'list' ? 'block' : 'none';
    document.querySelectorAll('.btn').forEach(b => b.classList.remove('active'));
    event.target.classList.add('active');
}
</script>

<?php require_once '../includes/footer.php'; ?>
