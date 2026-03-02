<?php
require_once '../includes/auth.php';
$auth->requireLogin('admin');
$pageTitle = 'Event Management';
$pageSubtitle = 'Manage college events';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'add') {
        $db->insert("INSERT INTO events (title,description,event_date,start_time,end_time,venue,type,is_public,status,created_by) VALUES(:t,:d,:ed,:st,:et,:v,:ty,:ip,'upcoming',:cb)",
            ['t'=>sanitize($_POST['title']),'d'=>$_POST['description'],'ed'=>$_POST['event_date'],'st'=>$_POST['start_time'],'et'=>$_POST['end_time'],
             'v'=>sanitize($_POST['venue']),'ty'=>sanitize($_POST['type']),'ip'=>isset($_POST['is_public'])?1:0,'cb'=>$_SESSION['user_id']]);
        echo json_encode(['success'=>true,'message'=>'Event created']);exit;
    }
    if ($_POST['action'] === 'delete') {
        $db->execute("DELETE FROM events WHERE id=:id",['id'=>(int)$_POST['event_id']]);
        echo json_encode(['success'=>true,'message'=>'Event deleted']);exit;
    }
}

$events = $db->select("SELECT * FROM events ORDER BY event_date DESC");
require_once '../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require_once 'sidebar.php'; ?>
    <main class="main-content">
        <?php require_once 'header.php'; ?>
        <div class="content-area">
            <div class="d-flex justify-between align-center mb-4">
                <h2>Events</h2>
                <button class="btn btn-success" data-modal="addEventModal"><i class="fas fa-plus"></i> Add Event</button>
            </div>
            <div class="grid-3">
                <?php foreach($events as $e): ?>
                <div class="card" id="event-<?php echo $e['id'];?>">
                    <div class="card-body">
                        <div class="d-flex justify-between align-center mb-2">
                            <span class="badge badge-<?php echo $e['type']==='academic'?'primary':($e['type']==='sports'?'success':($e['type']==='cultural'?'warning':'info'));?>"><?php echo ucfirst($e['type']);?></span>
                            <span class="badge badge-<?php echo $e['status']==='upcoming'?'info':($e['status']==='completed'?'success':'danger');?>"><?php echo ucfirst($e['status']);?></span>
                        </div>
                        <h3 style="font-size:1rem;" class="mb-2"><?php echo sanitizeOutput($e['title']);?></h3>
                        <p class="text-muted mb-3" style="font-size:0.8rem;"><?php echo sanitizeOutput(substr($e['description'],0,120));?>...</p>
                        <div style="font-size:0.8rem;" class="text-muted">
                            <p><i class="fas fa-calendar mr-2"></i><?php echo formatDate($e['event_date']);?></p>
                            <?php if($e['start_time']):?><p><i class="fas fa-clock mr-2"></i><?php echo date('h:i A',strtotime($e['start_time']));?> - <?php echo date('h:i A',strtotime($e['end_time']));?></p><?php endif;?>
                            <?php if($e['venue']):?><p><i class="fas fa-map-marker-alt mr-2"></i><?php echo sanitizeOutput($e['venue']);?></p><?php endif;?>
                        </div>
                        <button class="btn btn-sm btn-danger mt-3" onclick="deleteEvent(<?php echo $e['id'];?>)"><i class="fas fa-trash"></i> Delete</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
</div>

<div class="modal-overlay" id="addEventModal"><div class="modal" style="max-width:600px;">
    <div class="modal-header"><h3>Add Event</h3><button class="modal-close"><i class="fas fa-times"></i></button></div>
    <form id="addEventForm"><div class="modal-body"><input type="hidden" name="action" value="add">
        <div class="form-group"><label>Title *</label><input type="text" name="title" class="form-control" required></div>
        <div class="form-group"><label>Description *</label><textarea name="description" class="form-control" rows="3" required></textarea></div>
        <div class="grid-2">
            <div class="form-group"><label>Date *</label><input type="date" name="event_date" class="form-control" required></div>
            <div class="form-group"><label>Type</label><select name="type" class="form-control"><option value="academic">Academic</option><option value="cultural">Cultural</option><option value="sports">Sports</option><option value="seminar">Seminar</option><option value="workshop">Workshop</option></select></div>
            <div class="form-group"><label>Start Time</label><input type="time" name="start_time" class="form-control"></div>
            <div class="form-group"><label>End Time</label><input type="time" name="end_time" class="form-control"></div>
            <div class="form-group"><label>Venue</label><input type="text" name="venue" class="form-control"></div>
        </div>
        <div class="form-check mt-2"><input type="checkbox" name="is_public" id="evt_public" value="1" checked><label for="evt_public">Show on public website</label></div>
    </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close>Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create</button></div></form>
</div></div>

<script>
document.getElementById('addEventForm').addEventListener('submit',async function(e){e.preventDefault();const r=await CMS.ajax('events.php',{body:new FormData(this)});if(r.success){CMS.showToast(r.message,'success');setTimeout(()=>location.reload(),1000);}else CMS.showToast(r.message,'danger');});
function deleteEvent(id){CMS.confirm('Delete this event?',async()=>{const fd=new FormData();fd.append('action','delete');fd.append('event_id',id);const r=await CMS.ajax('events.php',{body:fd});if(r.success){CMS.showToast(r.message,'success');document.getElementById('event-'+id)?.remove();}});}
</script>
<?php require_once '../includes/footer.php'; ?>
