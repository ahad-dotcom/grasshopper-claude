<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
requireLogin();
$user = getCurrentUser($pdo);
$level = getLevelFromXP($user['xp']);
$levelPct = getLevelProgress($user['xp']);

$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM user_progress WHERE user_id = ? AND completed = 1");
$stmt->execute([$user['id']]);
$totalDone = $stmt->fetch()['cnt'];

$stmt = $pdo->query("SELECT * FROM badges ORDER BY requirement_value");
$allBadges = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT badge_id, earned_at FROM user_badges WHERE user_id = ? ORDER BY earned_at");
$stmt->execute([$user['id']]);
$earnedRows = $stmt->fetchAll();
$earnedMap = [];
foreach ($earnedRows as $r) $earnedMap[$r['badge_id']] = $r['earned_at'];

$stmt = $pdo->prepare("SELECT COUNT(*) + 1 as rank FROM users WHERE xp > (SELECT xp FROM users WHERE id = ?)");
$stmt->execute([$user['id']]);
$rank = $stmt->fetch()['rank'];

$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM users");
$totalUsers = $stmt->fetch()['cnt'];

$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM challenges");
$totalChallenges = $stmt->fetch()['cnt'];

$joinDate = date('F Y', strtotime($user['created_at']));
$avatar = levelIcon($level);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Profile — CodeHopper</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
.badge-full-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
  gap: 1rem;
}
.badge-full-item {
  background: var(--dark3);
  border: 1px solid var(--border);
  border-radius: 14px;
  padding: 1.5rem 1rem;
  text-align: center;
  transition: all 0.3s;
}
.badge-full-item.earned {
  border-color: rgba(251,191,36,0.35);
  background: rgba(251,191,36,0.04);
}
.badge-full-item:hover { transform: translateY(-3px); }
.badge-full-item .big-icon { font-size: 2.2rem; margin-bottom: 0.6rem; display: block; }
.badge-full-item.locked .big-icon { opacity: 0.2; }
.badge-full-item .b-name { font-size: 0.9rem; font-weight: 600; margin-bottom: 3px; }
.badge-full-item .b-desc { font-size: 0.78rem; color: var(--text-muted); }
.badge-full-item .b-date { font-size: 0.75rem; color: var(--success); margin-top: 5px; }
</style>
</head>
<body>

<nav class="navbar">
  <a href="index.php" class="navbar-brand"><div class="logo-icon"><i class="fa-solid fa-terminal"></i></div> CodeHopper</a>
  <ul class="nav-links">
    <li><a href="lessons.php">Lessons</a></li>
    <li><a href="dashboard.php">Dashboard</a></li>
    <li><a href="profile.php" class="active">Profile</a></li>
    <li><a href="leaderboard.php">Leaderboard</a></li>
  </ul>
  <div style="display:flex;align-items:center;gap:1rem">
    <div class="nav-xp"><i class="fa-solid fa-bolt"></i> <?= $user['xp'] ?> XP</div>
    <a href="logout.php" class="btn btn-outline btn-sm">Logout</a>
    <div class="hamburger"><span></span><span></span><span></span></div>
  </div>
</nav>

<div class="page-container">
  <!-- Profile Header -->
  <div class="profile-header">
    <div class="profile-avatar"><i class="<?= $avatar ?> avatar-icon"></i></div>
    <div class="profile-info">
      <h1><?= sanitize($user['username']) ?></h1>
      <div class="profile-meta">
        <span><i class="fa-solid fa-bolt" style="color:var(--warning)"></i> <?= $user['xp'] ?> XP</span>
        <span><i class="fa-solid fa-layer-group" style="color:var(--primary)"></i> Level <?= $level ?></span>
        <span><i class="fa-solid fa-ranking-star" style="color:#fbbf24"></i> Rank #<?= $rank ?> of <?= $totalUsers ?></span>
        <span><i class="fa-solid fa-circle-check" style="color:var(--success)"></i> <?= $totalDone ?>/<?= $totalChallenges ?> Challenges</span>
        <span><i class="fa-solid fa-calendar-days" style="color:var(--text-muted)"></i> Joined <?= $joinDate ?></span>
      </div>

      <div style="margin-top:1rem;max-width:300px">
        <div style="display:flex;justify-content:space-between;font-size:0.8rem;color:var(--text-muted);margin-bottom:5px">
          <span>Level <?= $level ?></span>
          <span><?= $user['xp'] ?> / <?= getXPForNextLevel($level) ?> XP</span>
        </div>
        <div class="progress-bar-wrap" style="height:8px">
          <div class="progress-bar-fill" data-width="<?= $levelPct ?>"></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Badges Section -->
  <div class="card">
    <div class="card-header">
      <h3>🏆 Badges (<?= count($earnedMap) ?>/<?= count($allBadges) ?> earned)</h3>
    </div>
    <div class="badge-full-grid">
      <?php foreach ($allBadges as $badge):
        $isEarned = isset($earnedMap[$badge['id']]);
      ?>
      <div class="badge-full-item <?= $isEarned ? 'earned' : 'locked' ?>">
        <i class="<?= $badge['icon'] ?> big-icon" style="color:<?= $isEarned ? $badge['color'] : '#3a3d48' ?>"></i>
        <div class="b-name"><?= sanitize($badge['name']) ?></div>
        <div class="b-desc"><?= sanitize($badge['description']) ?></div>
        <?php if ($isEarned): ?>
          <div class="b-date">✓ <?= date('M d, Y', strtotime($earnedMap[$badge['id']])) ?></div>
        <?php else: ?>
          <div style="font-size:0.75rem;color:var(--text-muted);margin-top:5px">
            <?php if ($badge['requirement_type'] === 'challenges'): ?>
              Complete <?= $badge['requirement_value'] ?> challenges
            <?php elseif ($badge['requirement_type'] === 'xp'): ?>
              Earn <?= $badge['requirement_value'] ?> XP
            <?php elseif ($badge['requirement_type'] === 'level'): ?>
              Reach Level <?= $badge['requirement_value'] ?>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<footer class="footer"><p><i class="fa-solid fa-terminal" style="color:var(--primary)"></i> CodeHopper — Keep coding!</p></footer>
<script src="assets/js/main.js"></script>
</body>
</html>
