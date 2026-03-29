<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
$user = getCurrentUser($pdo);

$stmt = $pdo->query("SELECT * FROM lessons ORDER BY order_num");
$lessons = $stmt->fetchAll();

$completedIds = $user ? getUserProgress($pdo, $user['id']) : [];

// Get challenge counts per lesson
$challengeCounts = [];
$stmt = $pdo->query("SELECT lesson_id, COUNT(*) as cnt FROM challenges GROUP BY lesson_id");
foreach ($stmt->fetchAll() as $row) {
    $challengeCounts[$row['lesson_id']] = $row['cnt'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Lessons — CodeHopper</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<nav class="navbar">
  <a href="index.php" class="navbar-brand"><div class="logo-icon"><i class="fa-solid fa-terminal"></i></div> CodeHopper</a>
  <ul class="nav-links">
    <li><a href="lessons.php" class="active">Lessons</a></li>
    <?php if ($user): ?>
      <li><a href="dashboard.php">Dashboard</a></li>
      <li><a href="profile.php">Profile</a></li>
      <li><a href="leaderboard.php">Leaderboard</a></li>
    <?php endif; ?>
  </ul>
  <div style="display:flex;align-items:center;gap:1rem">
    <?php if ($user): ?>
      <div class="nav-xp"><i class="fa-solid fa-bolt"></i> <?= $user['xp'] ?> XP</div>
      <a href="logout.php" class="btn btn-outline btn-sm">Logout</a>
    <?php else: ?>
      <a href="login.php" class="btn btn-outline btn-sm">Login</a>
      <a href="signup.php" class="btn btn-primary btn-sm">Sign Up</a>
    <?php endif; ?>
    <div class="hamburger"><span></span><span></span><span></span></div>
  </div>
</nav>

<div class="page-container">
  <div class="page-header">
    <h1>Coding Lessons</h1>
    <p>Choose a module to start learning. Complete challenges to earn XP and unlock badges.</p>
  </div>

  <?php if (!$user): ?>
    <div class="alert alert-success" style="margin-bottom:2rem;">
      <i class="fas fa-info-circle"></i> <a href="signup.php" style="color:#4ade80;font-weight:600;">Create a free account</a> to save your progress and earn rewards!
    </div>
  <?php endif; ?>

  <div class="lessons-grid">
    <?php foreach ($lessons as $i => $lesson):
      $total = $challengeCounts[$lesson['id']] ?? 0;
      $done = 0;
      $status = 'locked';
      $pct = 0;

      if ($user) {
          $prog = getLessonProgress($pdo, $user['id'], $lesson['id']);
          $done = $prog['done'];
          $pct  = $prog['percent'];
          if ($pct == 100) $status = 'done';
          elseif ($done > 0) $status = 'progress';
          elseif ($i == 0) $status = 'progress';
          else $status = 'progress'; // all unlocked
      } else {
          $status = 'progress';
      }
    ?>
    <a href="lesson.php?id=<?= $lesson['id'] ?>" class="lesson-card" style="--card-color:<?= $lesson['color'] ?>">
      <div class="lesson-icon"><i class="<?= $lesson['icon'] ?>" style="color:<?= $lesson['color'] ?>"></i></div>
      <div>
        <div class="lesson-title"><?= sanitize($lesson['title']) ?></div>
        <div class="lesson-desc"><?= sanitize($lesson['description']) ?></div>
      </div>
      <?php if ($user): ?>
        <div class="progress-bar-wrap">
          <div class="progress-bar-fill <?= $pct == 100 ? 'green' : '' ?>" data-width="<?= $pct ?>"></div>
        </div>
      <?php endif; ?>
      <div class="lesson-footer">
        <span class="challenge-count"><i class="fa-solid fa-code"></i> <?= $total ?> challenges</span>
        <span class="lesson-status status-<?= $status ?>">
          <?php if ($status == 'done'): ?>✅ Complete
          <?php elseif ($status == 'progress' && $user && $done > 0): ?>⚡ In Progress
          <?php else: ?>▶ Start
          <?php endif; ?>
        </span>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
</div>

<footer class="footer"><p><i class="fa-solid fa-terminal" style="color:var(--primary)"></i> CodeHopper — Keep coding!</p></footer>
<script src="assets/js/main.js"></script>
</body>
</html>
