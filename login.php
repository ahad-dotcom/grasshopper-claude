<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (isLoggedIn()) redirect(BASE_URL . '/dashboard.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = sanitize($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$login || !$password) {
        $error = 'Please enter your username/email and password.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            redirect(BASE_URL . '/dashboard.php');
        } else {
            $error = 'Invalid username/email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — CodeHopper</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">
      <div class="logo-big">🦗</div>
      <h2>Welcome back!</h2>
      <p>Log in to continue learning</p>
    </div>

    <?php if ($error): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label>Username or Email</label>
        <input type="text" name="login" placeholder="Enter username or email" value="<?= sanitize($_POST['login'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="Your password" required>
      </div>
      <button type="submit" class="auth-btn">Log In <i class="fas fa-arrow-right"></i></button>
    </form>

    <div class="auth-switch">Don't have an account? <a href="signup.php">Sign up free</a></div>
    <div class="auth-switch mt-2"><a href="index.php">← Back to homepage</a></div>
  </div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
