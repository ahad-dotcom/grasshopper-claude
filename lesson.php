<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
$user = getCurrentUser($pdo);

$lessonId = intval($_GET['id'] ?? 0);
if (!$lessonId) { redirect(BASE_URL . '/lessons.php'); }

$stmt = $pdo->prepare("SELECT * FROM lessons WHERE id = ?");
$stmt->execute([$lessonId]);
$lesson = $stmt->fetch();
if (!$lesson) { redirect(BASE_URL . '/lessons.php'); }

$stmt = $pdo->prepare("SELECT * FROM challenges WHERE lesson_id = ? ORDER BY order_num");
$stmt->execute([$lessonId]);
$challenges = $stmt->fetchAll();

$completedIds = $user ? getUserProgress($pdo, $user['id']) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= sanitize($lesson['title']) ?> — CodeHopper</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
.challenge-list { display: flex; flex-direction: column; gap: 0.75rem; }
.challenge-row {
  display: flex;
  align-items: center;
  gap: 1rem;
  background: var(--card-bg);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 1.2rem 1.5rem;
  text-decoration: none;
  color: var(--text);
  transition: all 0.3s;
}
.challenge-row:hover { border-color: rgba(108,99,255,0.4); transform: translateX(4px); }
.challenge-row.completed { border-color: rgba(74,222,128,0.3); }
.ch-num {
  width: 36px; height: 36px;
  background: var(--dark3);
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 0.9rem;
  flex-shrink: 0;
}
.completed .ch-num { background: rgba(74,222,128,0.15); color: var(--success); }
.ch-info { flex: 1; }
.ch-title { font-size: 0.95rem; font-weight: 600; }
.ch-desc { font-size: 0.82rem; color: var(--text-muted); }
.ch-xp { font-size: 0.8rem; color: var(--warning); font-weight: 600; }
.ch-status { font-size: 1.2rem; }
</style>
</head>
<body>

<nav class="navbar">
  <a href="index.php" class="navbar-brand"><div class="logo-icon"><i class="fa-solid fa-terminal"></i></div> CodeHopper</a>
  <ul class="nav-links">
    <li><a href="lessons.php">Lessons</a></li>
    <?php if ($user): ?>
      <li><a href="dashboard.php">Dashboard</a></li>
      <li><a href="profile.php">Profile</a></li>
    <?php endif; ?>
  </ul>
  <div style="display:flex;align-items:center;gap:1rem">
    <?php if ($user): ?>
      <div class="nav-xp"><i class="fa-solid fa-bolt"></i> <?= $user['xp'] ?> XP</div>
      <a href="logout.php" class="btn btn-outline btn-sm">Logout</a>
    <?php else: ?>
      <a href="signup.php" class="btn btn-primary btn-sm">Sign Up</a>
    <?php endif; ?>
    <div class="hamburger"><span></span><span></span><span></span></div>
  </div>
</nav>

<div class="page-container" style="max-width:800px">
  <!-- Breadcrumb -->
  <div style="margin-bottom:1.5rem;font-size:0.85rem;color:var(--text-muted)">
    <a href="lessons.php" style="color:var(--primary);text-decoration:none">Lessons</a>
    <span style="margin:0 8px">/</span>
    <span><?= sanitize($lesson['title']) ?></span>
  </div>

  <!-- Lesson Header -->
  <div style="background:linear-gradient(135deg,rgba(108,99,255,0.12),rgba(0,210,255,0.06));border:1px solid var(--border);border-radius:18px;padding:2rem;margin-bottom:2rem;display:flex;align-items:center;gap:1.5rem;">
    <div style="font-size:1.8rem;width:72px;height:72px;background:var(--dark3);border:1px solid var(--border);border-radius:14px;display:flex;align-items:center;justify-content:center;flex-shrink:0;color:<?= $lesson['color'] ?>">
      <i class="<?= $lesson['icon'] ?>"></i>
    </div>
    <div style="flex:1">
      <h1 style="font-size:1.5rem;font-weight:700;margin-bottom:0.4rem"><?= sanitize($lesson['title']) ?></h1>
      <p style="color:var(--text-muted);font-size:0.9rem;margin-bottom:0.75rem"><?= sanitize($lesson['description']) ?></p>
      <?php if ($user):
        $prog = getLessonProgress($pdo, $user['id'], $lessonId);
      ?>
      <div style="display:flex;align-items:center;gap:1rem">
        <div style="flex:1;max-width:200px">
          <div class="progress-bar-wrap">
            <div class="progress-bar-fill green" data-width="<?= $prog['percent'] ?>"></div>
          </div>
        </div>
        <span style="font-size:0.8rem;color:var(--text-muted)"><?= $prog['done'] ?>/<?= $prog['total'] ?> completed</span>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Challenges List -->
  <div class="challenge-list">
    <?php foreach ($challenges as $i => $ch):
      $isCompleted = in_array($ch['id'], $completedIds);
    ?>
    <a href="challenge.php?id=<?= $ch['id'] ?>" class="challenge-row <?= $isCompleted ? 'completed' : '' ?>">
      <div class="ch-num"><?= $isCompleted ? '✓' : ($i + 1) ?></div>
      <div class="ch-info">
        <div class="ch-title"><?= sanitize($ch['title']) ?></div>
        <div class="ch-desc"><?= strip_tags($ch['description']) ?></div>
      </div>
      <div class="ch-xp">+<?= $ch['xp_reward'] ?> XP</div>
      <div class="ch-status">
        <?= $isCompleted ? '<i class="fa-solid fa-circle-check" style="color:var(--success)"></i>' : '<i class="fa-solid fa-circle-play" style="color:var(--text-muted)"></i>' ?>
      </div>
    </a>
    <?php endforeach; ?>
  </div>

  <div style="margin-top:2rem;display:flex;gap:1rem">
    <a href="lessons.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> All Lessons</a>
    <?php if ($challenges): ?>
      <a href="challenge.php?id=<?= $challenges[0]['id'] ?>" class="btn btn-primary">
        Start First Challenge <i class="fas fa-arrow-right"></i>
      </a>
    <?php endif; ?>
  </div>
</div>

<footer class="footer"><p><i class="fa-solid fa-terminal" style="color:var(--primary)"></i> CodeHopper — Keep coding!</p></footer>
<script src="assets/js/main.js"></script>
</body>
</html>
