<?php
require_once '../includes/auth.php';
$auth->requireLogin('teacher');
$pageTitle = 'Study Materials';
$pageSubtitle = 'Upload learning resources';
$teacherId = $_SESSION['teacher_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'upload') {
        $filePath = null; $fileType = sanitize($_POST['file_type']);
        if ($fileType !== 'link' && isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['file'], UPLOAD_MATERIALS);
            if ($upload['success']) $filePath = $upload['filename'];
            else { echo json_encode(['success'=>false,'message'=>$upload['message']]);exit; }
        }
        $db->insert("INSERT INTO study_materials (title,description,subject_id,teacher_id,file_path,file_type,external_link) VALUES(:t,:d,:s,:ti,:f,:ft,:el)",
            ['t'=>sanitize($_POST['title']),'d'=>$_POST['description'],'s'=>(int)$_POST['subject_id'],'ti'=>$teacherId,
             'f'=>$filePath,'ft'=>$fileType,'el'=>$fileType==='link'?sanitize($_POST['external_link']):null]);
        echo json_encode(['success'=>true,'message'=>'Material uploaded']);exit;
    }
    if ($_POST['action'] === 'delete') {
        $db->execute("DELETE FROM study_materials WHERE id=:id AND teacher_id=:t",['id'=>(int)$_POST['material_id'],'t'=>$teacherId]);
        echo json_encode(['success'=>true,'message'=>'Material deleted']);exit;
    }
}

$mySubjects = $db->select("SELECT id,name,code FROM subjects WHERE teacher_id=:t AND status='active'",['t'=>$teacherId]);
$materials = $db->select("SELECT m.*, sub.name as subject_name, sub.code as subject_code FROM study_materials m JOIN subjects sub ON m.subject_id=sub.id WHERE m.teacher_id=:t ORDER BY m.created_at DESC",['t'=>$teacherId]);
require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <div class="d-flex justify-between align-center mb-4"><h2>Study Materials</h2>
                <button class="btn btn-success" data-modal="uploadModal"><i class="fas fa-upload"></i> Upload Material</button></div>
            <div class="grid-3">
                <?php foreach($materials as $m):?>
                <div class="card" id="material-<?php echo $m['id'];?>">
                    <div class="card-body">
                        <div class="d-flex justify-between align-center mb-2">
                            <span class="badge badge-<?php echo $m['file_type']==='pdf'?'danger':($m['file_type']==='link'?'info':'primary');?>"><i class="fas fa-<?php echo $m['file_type']==='pdf'?'file-pdf':($m['file_type']==='link'?'link':'file');?> mr-1"></i><?php echo strtoupper($m['file_type']);?></span>
                            <span class="badge badge-primary"><?php echo $m['subject_code'];?></span>
                        </div>
                        <h4 style="font-size:0.9375rem;" class="mb-2"><?php echo sanitizeOutput($m['title']);?></h4>
                        <p class="text-muted mb-3" style="font-size:0.8rem;"><?php echo sanitizeOutput(substr($m['description']??'',0,100));?></p>
                        <div class="d-flex justify-between align-center" style="font-size:0.8rem;">
                            <span class="text-muted"><i class="fas fa-download mr-1"></i><?php echo $m['download_count'];?> downloads</span>
                            <span class="text-muted"><?php echo timeAgo($m['created_at']);?></span>
                        </div>
                        <div class="d-flex gap-2 mt-3">
                            <?php if($m['file_type']==='link'):?>
                            <a href="<?php echo sanitizeOutput($m['external_link']);?>" target="_blank" class="btn btn-sm btn-info flex-1"><i class="fas fa-external-link-alt"></i> Open</a>
                            <?php else:?>
                            <a href="<?php echo UPLOADS_URL.'/materials/'.$m['file_path'];?>" target="_blank" class="btn btn-sm btn-info flex-1"><i class="fas fa-download"></i> Download</a>
                            <?php endif;?>
                            <button class="btn btn-sm btn-danger" onclick="deleteMaterial(<?php echo $m['id'];?>)"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                </div>
                <?php endforeach;?>
            </div>
        </div>
    </main>
</div>

<div class="modal-overlay" id="uploadModal"><div class="modal" style="max-width:550px;">
    <div class="modal-header"><h3>Upload Material</h3><button class="modal-close"><i class="fas fa-times"></i></button></div>
    <form id="uploadForm" enctype="multipart/form-data"><div class="modal-body"><input type="hidden" name="action" value="upload">
        <div class="form-group"><label>Title *</label><input type="text" name="title" class="form-control" required></div>
        <div class="form-group"><label>Subject *</label><select name="subject_id" class="form-control" required><option value="">Select</option><?php foreach($mySubjects as $s):?><option value="<?php echo $s['id'];?>"><?php echo sanitizeOutput($s['name']);?></option><?php endforeach;?></select></div>
        <div class="form-group"><label>Type</label><select name="file_type" id="matType" class="form-control" onchange="toggleFileInput()"><option value="pdf">PDF</option><option value="doc">Document</option><option value="ppt">Presentation</option><option value="link">External Link</option><option value="other">Other</option></select></div>
        <div class="form-group" id="fileInput"><label>File</label><input type="file" name="file" class="form-control"></div>
        <div class="form-group" id="linkInput" style="display:none;"><label>Link URL</label><input type="url" name="external_link" class="form-control" placeholder="https://..."></div>
        <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
    </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close>Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-upload"></i> Upload</button></div></form>
</div></div>

<script>
function toggleFileInput(){const t=document.getElementById('matType').value;document.getElementById('fileInput').style.display=t==='link'?'none':'block';document.getElementById('linkInput').style.display=t==='link'?'block':'none';}
document.getElementById('uploadForm').addEventListener('submit',async function(e){e.preventDefault();const r=await CMS.ajax('materials.php',{body:new FormData(this)});if(r.success){CMS.showToast(r.message,'success');setTimeout(()=>location.reload(),1000);}else CMS.showToast(r.message,'danger');});
function deleteMaterial(id){CMS.confirm('Delete this material?',async()=>{const fd=new FormData();fd.append('action','delete');fd.append('material_id',id);const r=await CMS.ajax('materials.php',{body:fd});if(r.success){CMS.showToast(r.message,'success');document.getElementById('material-'+id)?.remove();}});}
</script>
<?php require_once '../includes/footer.php'; ?>
