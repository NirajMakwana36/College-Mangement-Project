<?php
/**
 * Login Page
 */
require_once 'includes/auth.php';

// Redirect if already logged in
if ($auth->isLoggedIn()) {
    $role = $auth->getRole();
    if ($role === 'admin') header('Location: admin/index.php');
    elseif ($role === 'teacher') header('Location: teacher/index.php');
    elseif ($role === 'student') header('Location: student/index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Please fill in all fields';
    } else {
        $result = $auth->login($username, $password);
        if ($result['success']) {
            if ($result['role'] === 'admin') header('Location: admin/index.php');
            elseif ($result['role'] === 'teacher') header('Location: teacher/index.php');
            elseif ($result['role'] === 'student') header('Location: student/index.php');
            exit;
        } else {
            $error = $result['message'];
        }
    }
}

if (isset($_GET['error'])) {
    $error = sanitize($_GET['error']);
}
if (isset($_GET['success'])) {
    $success = sanitize($_GET['success']);
}
if (isset($_GET['logout'])) {
    $success = 'You have been logged out successfully';
}

$pageTitle = 'Login';
$bodyClass = 'login-page';
require_once 'includes/header.php';
?>

<div class="login-container">
    <div class="login-card">
        <div class="login-logo">
            <div class="logo-icon">
                <i class="fas fa-graduation-cap"></i>
            </div>
            <h1>College Management</h1>
            <p>Sign in to your portal</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger" data-auto-dismiss>
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
                <button class="alert-close"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success" data-auto-dismiss>
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
                <button class="alert-close"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>

        <form method="POST" action="" data-validate id="loginForm">
            <div class="form-group">
                <label for="username">Username or Email</label>
                <div class="input-icon-wrapper">
                    <input type="text" id="username" name="username" class="form-control" 
                           placeholder="Enter your username or email" required
                           value="<?php echo sanitizeOutput($username ?? ''); ?>">
                    <i class="fas fa-user input-icon"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-icon-wrapper">
                    <input type="password" id="password" name="password" class="form-control" 
                           placeholder="Enter your password" required>
                    <i class="fas fa-lock input-icon"></i>
                </div>
            </div>

            <div class="form-group d-flex justify-between align-center">
                <div class="form-check">
                    <input type="checkbox" id="remember" name="remember">
                    <label for="remember">Remember me</label>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg" id="loginBtn">
                <i class="fas fa-sign-in-alt"></i>
                Sign In
            </button>
        </form>

        <div class="mt-4 text-center">
            <p style="font-size: 0.8rem; color: var(--text-muted);">
                <a href="index.php" style="color: var(--primary);">
                    <i class="fas fa-arrow-left"></i> Back to Website
                </a>
            </p>
        </div>

        <div class="mt-3" style="background: var(--gray-50); border-radius: var(--border-radius-sm); padding: 14px; border: 1px dashed var(--border-color);">
            <p style="font-size: 0.75rem; font-weight: 600; color: var(--text-secondary); margin-bottom: 6px;">Demo Credentials:</p>
            <p style="font-size: 0.75rem; color: var(--text-muted); line-height: 1.8;">
                <strong>Admin:</strong> admin / password<br>
                <strong>Teacher:</strong> prof.sharma / password<br>
                <strong>Student:</strong> rahul.cs / password
            </p>
        </div>
    </div>
</div>

<script>
// Re-enable button on page load (fixes stuck spinner after failed login)
window.addEventListener('DOMContentLoaded', function() {
    const btn = document.getElementById('loginBtn');
    btn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Sign In';
    btn.disabled = false;
});
document.getElementById('loginForm').addEventListener('submit', function(e) {
    const btn = document.getElementById('loginBtn');
    btn.innerHTML = '<div class="spinner" style="width:20px;height:20px;border-width:2px;"></div> Signing in...';
    btn.disabled = true;
});
</script>

<?php require_once 'includes/footer.php'; ?>
