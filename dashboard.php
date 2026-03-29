<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
requireLogin();
$user = getCurrentUser($pdo);
$level = getLevelFromXP($user['xp']);
$levelPct = getLevelProgress($user['xp']);
$nextXP = getXPForNextLevel($level);

// Total challenges done
$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM user_progress WHERE user_id = ? AND completed = 1");
$stmt->execute([$user['id']]);
$totalDone = $stmt->fetch()['cnt'];

// Total available
$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM challenges");
$totalChallenges = $stmt->fetch()['cnt'];

// Badges
$stmt = $pdo->prepare("SELECT b.* FROM badges b JOIN user_badges ub ON b.id = ub.badge_id WHERE ub.user_id = ? ORDER BY ub.earned_at DESC LIMIT 4");
$stmt->execute([$user['id']]);
$earnedBadges = $stmt->fetchAll();

$stmt = $pdo->query("SELECT * FROM badges ORDER BY requirement_value ASC");
$allBadges = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT badge_id FROM user_badges WHERE user_id = ?");
$stmt->execute([$user['id']]);
$earnedIds = array_column($stmt->fetchAll(), 'badge_id');

// Lessons progress
$stmt = $pdo->query("SELECT * FROM lessons ORDER BY order_num");
$lessons = $stmt->fetchAll();

// Leaderboard rank
$stmt = $pdo->prepare("SELECT COUNT(*) + 1 as rank FROM users WHERE xp > (SELECT xp FROM users WHERE id = ?)");
$stmt->execute([$user['id']]);
$rank = $stmt->fetch()['rank'];

$avatar = levelIcon($level);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — CodeHopper</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<nav class="navbar">
  <a href="index.php" class="navbar-brand"><div class="logo-icon"><i class="fa-solid fa-terminal"></i></div> CodeHopper</a>
  <ul class="nav-links">
    <li><a href="lessons.php">Lessons</a></li>
    <li><a href="dashboard.php" class="active">Dashboard</a></li>
    <li><a href="profile.php">Profile</a></li>
    <li><a href="leaderboard.php">Leaderboard</a></li>
  </ul>
  <div style="display:flex;align-items:center;gap:1rem">
    <div class="nav-xp"><i class="fa-solid fa-bolt"></i> <?= $user['xp'] ?> XP</div>
    <a href="logout.php" class="btn btn-outline btn-sm">Logout</a>
    <div class="hamburger"><span></span><span></span><span></span></div>
  </div>
</nav>

<div class="page-container">
  <div class="page-header">
    <h1>Welcome back, <?= sanitize($user['username']) ?>! <i class="fa-solid fa-hand-wave" style="color:var(--warning)"></i></h1>
    <p>Keep up the momentum — you're doing great!</p>
  </div>

  <!-- Level Card -->
  <div class="user-level-card">
    <div class="level-avatar"><i class="<?= $avatar ?> avatar-icon"></i></div>
    <div class="level-info">
      <h2>Level <?= $level ?> Coder</h2>
      <div class="xp-text"><?= $user['xp'] ?> / <?= $nextXP ?> XP to Level <?= $level + 1 ?></div>
      <div class="progress-bar-wrap" style="margin-top:6px;">
        <div class="progress-bar-fill" data-width="<?= $levelPct ?>"></div>
      </div>
    </div>
    <div class="xp-badge">⚡ <?= $user['xp'] ?> XP</div>
  </div>

  <!-- Stats Row -->
  <div class="stats-row">
    <div class="mini-stat">
      <div class="value" style="color:var(--primary)"><?= $totalDone ?></div>
      <div class="label"><i class="fa-solid fa-check"></i> Done</div>
    </div>
    <div class="mini-stat">
      <div class="value" style="color:var(--success)"><?= $totalChallenges - $totalDone ?></div>
      <div class="label"><i class="fa-solid fa-hourglass-half"></i> Left</div>
    </div>
    <div class="mini-stat">
      <div class="value" style="color:var(--warning)">#<?= $rank ?></div>
      <div class="label"><i class="fa-solid fa-ranking-star"></i> Rank</div>
    </div>
  </div>

  <div class="dashboard-grid">
    <div>
      <!-- Lessons Progress -->
      <div class="card mb-3">
        <div class="card-header">
          <h3><i class="fa-solid fa-book-open" style="color:var(--primary)"></i> Your Lessons</h3>
          <a href="lessons.php" class="btn btn-outline btn-sm">View All</a>
        </div>
        <?php foreach ($lessons as $lesson):
          $prog = getLessonProgress($pdo, $user['id'], $lesson['id']);
        ?>
        <div style="margin-bottom:1.2rem;">
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:5px;">
            <div style="display:flex;align-items:center;gap:8px;font-size:0.9rem;font-weight:500;">
              <i class="<?= $lesson['icon'] ?>" style="color:<?= $lesson['color'] ?>;width:16px;text-align:center"></i>
              <a href="lesson.php?id=<?= $lesson['id'] ?>" style="color:var(--text);text-decoration:none;"><?= sanitize($lesson['title']) ?></a>
            </div>
            <span style="font-size:0.8rem;color:var(--text-muted)"><?= $prog['done'] ?>/<?= $prog['total'] ?></span>
          </div>
          <div class="progress-bar-wrap">
            <div class="progress-bar-fill <?= $prog['percent'] == 100 ? 'green' : '' ?>" data-width="<?= $prog['percent'] ?>"></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div>
      <!-- Badges -->
      <div class="card mb-3">
        <div class="card-header">
          <h3><i class="fa-solid fa-trophy" style="color:var(--warning)"></i> Badges</h3>
          <a href="profile.php" class="btn btn-outline btn-sm">View All</a>
        </div>
        <div class="badge-grid">
          <?php foreach ($allBadges as $badge):
            $isEarned = in_array($badge['id'], $earnedIds);
          ?>
          <div class="badge-item <?= $isEarned ? 'earned' : 'locked' ?>" title="<?= sanitize($badge['name']) ?>: <?= sanitize($badge['description']) ?>">
            <i class="<?= $badge['icon'] ?> badge-icon-fa" style="color:<?= $isEarned ? $badge['color'] : 'var(--text-muted)' ?>"></i>
            <div class="badge-name"><?= sanitize($badge['name']) ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Continue Learning -->
      <div class="card">
        <h3 style="margin-bottom:1rem;"><i class="fa-solid fa-bullseye" style="color:var(--primary)"></i> Continue Learning</h3>
        <?php
        // Find next incomplete challenge
        $stmt = $pdo->prepare("
          SELECT c.*, l.title as lesson_title FROM challenges c
          JOIN lessons l ON c.lesson_id = l.id
          LEFT JOIN user_progress up ON c.id = up.challenge_id AND up.user_id = ?
          WHERE up.completed IS NULL OR up.completed = 0
          ORDER BY l.order_num, c.order_num
          LIMIT 1
        ");
        $stmt->execute([$user['id']]);
        $next = $stmt->fetch();
        if ($next): ?>
          <div style="background:var(--dark3);border-radius:12px;padding:1.2rem;margin-bottom:1rem;">
            <div style="font-size:0.8rem;color:var(--text-muted);margin-bottom:4px;"><?= sanitize($next['lesson_title']) ?></div>
            <div style="font-size:1rem;font-weight:600;margin-bottom:0.75rem;"><?= sanitize($next['title']) ?></div>
            <a href="challenge.php?id=<?= $next['id'] ?>" class="btn btn-primary btn-sm w-full" style="justify-content:center;">
              Start Challenge <i class="fas fa-arrow-right"></i>
            </a>
          </div>
        <?php else: ?>
          <div style="text-align:center;padding:1.5rem;color:var(--success);">
            <i class="fa-solid fa-circle-check" style="font-size:1.5rem;display:block;margin-bottom:0.5rem"></i>
            You've completed all challenges! Amazing!
          </div>
        <?php endif; ?>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;">
          <a href="lessons.php" class="btn btn-outline btn-sm" style="justify-content:center;">All Lessons</a>
          <a href="leaderboard.php" class="btn btn-outline btn-sm" style="justify-content:center;">Leaderboard</a>
        </div>
      </div>
    </div>
  </div>
</div>

<footer class="footer"><p><i class="fa-solid fa-terminal" style="color:var(--primary)"></i> CodeHopper — Keep coding!</p></footer>
<script src="assets/js/main.js"></script>
</body>
</html>
