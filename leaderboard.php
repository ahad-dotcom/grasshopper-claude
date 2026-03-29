<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
$user = getCurrentUser($pdo);

$stmt = $pdo->query("
  SELECT u.id, u.username, u.xp, u.level,
    (SELECT COUNT(*) FROM user_progress WHERE user_id = u.id AND completed = 1) as challenges_done,
    (SELECT COUNT(*) FROM user_badges WHERE user_id = u.id) as badge_count
  FROM users u
  ORDER BY u.xp DESC, challenges_done DESC
  LIMIT 50
");
$leaders = $stmt->fetchAll();

$rankIcons = ['fa-solid fa-trophy', 'fa-solid fa-medal', 'fa-solid fa-award'];
$rankColors = ['#f59e0b', '#94a3b8', '#b45309'];
$avatarIcons = ['fa-solid fa-user-ninja', 'fa-solid fa-user-astronaut', 'fa-solid fa-robot', 'fa-solid fa-user-secret', 'fa-solid fa-dragon', 'fa-solid fa-ghost', 'fa-solid fa-person-running', 'fa-solid fa-fire'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Leaderboard — CodeHopper</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<nav class="navbar">
  <a href="index.php" class="navbar-brand"><div class="logo-icon"><i class="fa-solid fa-terminal"></i></div> CodeHopper</a>
  <ul class="nav-links">
    <li><a href="lessons.php">Lessons</a></li>
    <?php if ($user): ?>
      <li><a href="dashboard.php">Dashboard</a></li>
      <li><a href="profile.php">Profile</a></li>
      <li><a href="leaderboard.php" class="active">Leaderboard</a></li>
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

<div class="page-container" style="max-width:900px">
  <div class="page-header">
    <h1>🏆 Leaderboard</h1>
    <p>Top coders ranked by XP earned</p>
  </div>

  <!-- Top 3 Podium -->
  <?php if (count($leaders) >= 3): ?>
  <div style="display:grid;grid-template-columns:1fr 1.1fr 1fr;gap:1rem;margin-bottom:2.5rem;align-items:end">
    <?php
    $podiumOrder = [1, 0, 2];
    foreach ($podiumOrder as $idx):
      if (!isset($leaders[$idx])) continue;
      $l = $leaders[$idx];
      $rank = $idx + 1;
      $isGold = $rank === 1;
      $av = $avatarIcons[($l['id'] - 1) % count($avatarIcons)];
      $rIcon = $rankIcons[$rank - 1];
      $rColor = $rankColors[$rank - 1];
    ?>
    <div style="background:var(--card-bg);border:1px solid <?= $isGold ? 'rgba(245,158,11,0.35)' : 'var(--border)' ?>;border-radius:14px;padding:1.5rem;text-align:center;<?= $isGold ? 'transform:scale(1.04)' : '' ?>">
      <i class="<?= $rIcon ?>" style="font-size:1.6rem;color:<?= $rColor ?>;display:block;margin-bottom:8px"></i>
      <div style="width:52px;height:52px;background:var(--dark3);border:1px solid var(--border);border-radius:12px;display:inline-flex;align-items:center;justify-content:center;margin-bottom:0.5rem">
        <i class="<?= $av ?>" style="font-size:1.3rem;color:var(--text-muted)"></i>
      </div>
      <div style="font-weight:700;font-size:0.92rem"><?= sanitize($l['username']) ?></div>
      <div style="color:var(--warning);font-size:0.82rem;font-weight:600"><i class="fa-solid fa-bolt"></i> <?= $l['xp'] ?> XP</div>
      <div style="color:var(--text-muted);font-size:0.75rem;margin-top:2px">Level <?= $l['level'] ?></div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Full Table -->
  <div class="card">
    <table class="leaderboard-table">
      <thead>
        <tr>
          <th>#</th>
          <th>Coder</th>
          <th>Level</th>
          <th>XP</th>
          <th>Challenges</th>
          <th>Badges</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($leaders as $i => $l):
          $rank = $i + 1;
          $isMe = $user && $l['id'] == $user['id'];
          $av = $avatarIcons[($l['id'] - 1) % count($avatarIcons)];
        ?>
        <tr class="<?= $isMe ? 'user-row-highlight' : '' ?>">
          <td>
            <span class="rank-badge rank-<?= $rank <= 3 ? $rank : 'other' ?>"><?= $rank ?></span>
          </td>
          <td>
            <div style="display:flex;align-items:center;gap:8px">
              <i class="<?= $av ?>" style="font-size:1.1rem;color:var(--text-muted);width:20px;text-align:center"></i>
              <span style="font-weight:<?= $isMe ? '700' : '400' ?>">
                <?= sanitize($l['username']) ?>
                <?php if ($isMe): ?><span style="font-size:0.75rem;color:var(--primary);margin-left:5px">(you)</span><?php endif; ?>
              </span>
            </div>
          </td>
          <td><span style="color:var(--primary);font-weight:600">Lvl <?= $l['level'] ?></span></td>
          <td><span style="color:var(--warning);font-weight:600"><i class="fa-solid fa-bolt"></i> <?= $l['xp'] ?></span></td>
          <td><i class="fa-solid fa-code" style="color:var(--text-muted);margin-right:4px"></i><?= $l['challenges_done'] ?></td>
          <td><i class="fa-solid fa-trophy" style="color:var(--warning);margin-right:4px"></i><?= $l['badge_count'] ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($leaders)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:2rem">No coders yet — be the first!</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<footer class="footer"><p><i class="fa-solid fa-terminal" style="color:var(--primary)"></i> CodeHopper — Keep coding!</p></footer>
<script src="assets/js/main.js"></script>
</body>
</html>
