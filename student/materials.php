<?php
require_once '../includes/auth.php';
$auth->requireLogin('student');
$pageTitle = 'Study Materials';
$pageSubtitle = 'Download learning resources';
$studentId = $_SESSION['student_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'download') {
    $id = (int)$_POST['material_id'];
    $db->execute("UPDATE study_materials SET download_count = download_count + 1 WHERE id=:id",['id'=>$id]);
    echo json_encode(['success'=>true]);exit;
}

$materials = $db->select("SELECT m.*, sub.name as subject_name, sub.code as subject_code, CONCAT(t.first_name,' ',t.last_name) as teacher_name
    FROM study_materials m JOIN subjects sub ON m.subject_id=sub.id JOIN teachers t ON m.teacher_id=t.id
    JOIN enrollments e ON sub.course_id=e.course_id AND sub.semester=e.semester
    WHERE e.student_id=:s AND e.status='active' ORDER BY m.created_at DESC",['s'=>$studentId]);
require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <div class="grid-3">
                <?php foreach($materials as $m):?>
                <div class="card"><div class="card-body">
                    <div class="d-flex justify-between align-center mb-2">
                        <span class="badge badge-primary"><?php echo $m['subject_code'];?></span>
                        <span class="badge badge-<?php echo $m['file_type']==='pdf'?'danger':'info';?>"><?php echo strtoupper($m['file_type']);?></span>
                    </div>
                    <h4 style="font-size:0.9375rem;" class="mb-2"><?php echo sanitizeOutput($m['title']);?></h4>
                    <p class="text-muted mb-3" style="font-size:0.8rem;"><?php echo sanitizeOutput(substr($m['description']??'',0,100));?></p>
                    <div class="text-muted" style="font-size:0.75rem;">
                        <span><i class="fas fa-user mr-1"></i><?php echo sanitizeOutput($m['teacher_name']);?></span> |
                        <span><?php echo timeAgo($m['created_at']);?></span>
                    </div>
                    <?php if($m['file_type']==='link'):?>
                    <a href="<?php echo sanitizeOutput($m['external_link']);?>" target="_blank" class="btn btn-sm btn-info mt-3 w-100"><i class="fas fa-external-link-alt"></i> Open Link</a>
                    <?php else:?>
                    <a href="<?php echo UPLOADS_URL.'/materials/'.$m['file_path'];?>" target="_blank" class="btn btn-sm btn-primary mt-3 w-100"><i class="fas fa-download"></i> Download</a>
                    <?php endif;?>
                </div></div>
                <?php endforeach;?>
                <?php if(empty($materials)):?>
                <div class="card"><div class="empty-state"><i class="fas fa-book-open"></i><h3>No materials yet</h3><p>Your teachers will upload study materials here.</p></div></div>
                <?php endif;?>
            </div>
        </div>
    </main>
</div>
<?php require_once '../includes/footer.php'; ?>
