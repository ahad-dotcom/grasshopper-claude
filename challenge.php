<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
$user = getCurrentUser($pdo);

$challengeId = intval($_GET['id'] ?? 0);
if (!$challengeId) redirect(BASE_URL . '/lessons.php');

$stmt = $pdo->prepare("SELECT c.*, l.title as lesson_title, l.id as lesson_id FROM challenges c JOIN lessons l ON c.lesson_id = l.id WHERE c.id = ?");
$stmt->execute([$challengeId]);
$challenge = $stmt->fetch();
if (!$challenge) redirect(BASE_URL . '/lessons.php');

// Already completed?
$isCompleted = false;
if ($user) {
    $stmt = $pdo->prepare("SELECT completed FROM user_progress WHERE user_id = ? AND challenge_id = ?");
    $stmt->execute([$user['id'], $challengeId]);
    $prog = $stmt->fetch();
    $isCompleted = $prog && $prog['completed'];
}

// Next challenge
$stmt = $pdo->prepare("SELECT id FROM challenges WHERE lesson_id = ? AND order_num > ? ORDER BY order_num LIMIT 1");
$stmt->execute([$challenge['lesson_id'], $challenge['order_num']]);
$nextChallenge = $stmt->fetch();

// All challenges in lesson for nav
$stmt = $pdo->prepare("SELECT id, title, order_num FROM challenges WHERE lesson_id = ? ORDER BY order_num");
$stmt->execute([$challenge['lesson_id']]);
$lessonChallenges = $stmt->fetchAll();
$completedIds = $user ? getUserProgress($pdo, $user['id']) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= sanitize($challenge['title']) ?> — CodeHopper</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/theme/dracula.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500&display=swap" rel="stylesheet">
</head>
<body>

<!-- NAVBAR (compact) -->
<nav class="navbar">
  <a href="index.php" class="navbar-brand"><div class="logo-icon"><i class="fa-solid fa-terminal"></i></div> CodeHopper</a>
  <div style="display:flex;align-items:center;gap:0.5rem;font-size:0.85rem;color:var(--text-muted)">
    <a href="lesson.php?id=<?= $challenge['lesson_id'] ?>" style="color:var(--primary);text-decoration:none"><?= sanitize($challenge['lesson_title']) ?></a>
    <span>/</span>
    <span><?= sanitize($challenge['title']) ?></span>
  </div>
  <div style="display:flex;align-items:center;gap:1rem">
    <?php if ($user): ?>
      <div class="nav-xp"><i class="fa-solid fa-bolt"></i> <?= $user['xp'] ?> XP</div>
    <?php else: ?>
      <a href="signup.php" class="btn btn-primary btn-sm">Sign Up to Save Progress</a>
    <?php endif; ?>
  </div>
</nav>

<!-- MAIN LAYOUT -->
<div class="challenge-layout">

  <!-- LEFT: Instructions Panel -->
  <div class="challenge-panel">
    <div class="challenge-header">
      <div class="challenge-breadcrumb">
        <a href="lessons.php">Lessons</a> / <a href="lesson.php?id=<?= $challenge['lesson_id'] ?>"><?= sanitize($challenge['lesson_title']) ?></a>
      </div>
      <div style="display:flex;align-items:center;justify-content:space-between">
        <div class="challenge-title"><?= sanitize($challenge['title']) ?></div>
        <?php if ($isCompleted): ?>
          <span style="color:var(--success);font-size:0.85rem;font-weight:600">✅ Done</span>
        <?php endif; ?>
      </div>
      <div class="challenge-xp">⚡ +<?= $challenge['xp_reward'] ?> XP</div>
    </div>

    <div class="challenge-body">
      <p><?= $challenge['description'] ?></p>
      <div style="background:rgba(108,99,255,0.08);border-left:3px solid var(--primary);border-radius:0 8px 8px 0;padding:1rem;margin:1rem 0;">
        <strong style="font-size:0.85rem;color:#a78bfa;display:block;margin-bottom:5px">📋 YOUR TASK</strong>
        <div style="font-size:0.9rem;color:var(--text);line-height:1.8"><?= $challenge['instructions'] ?></div>
      </div>

      <!-- Challenge nav dots -->
      <div style="margin-top:1.5rem;">
        <div style="font-size:0.8rem;color:var(--text-muted);margin-bottom:8px">Challenges in this lesson:</div>
        <div style="display:flex;flex-wrap:wrap;gap:6px">
          <?php foreach ($lessonChallenges as $lc):
            $isDone = in_array($lc['id'], $completedIds);
            $isCurrent = $lc['id'] == $challengeId;
          ?>
          <a href="challenge.php?id=<?= $lc['id'] ?>"
             style="width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:0.8rem;font-weight:700;text-decoration:none;
             background:<?= $isCurrent ? 'var(--primary)' : ($isDone ? 'rgba(74,222,128,0.2)' : 'var(--dark3)') ?>;
             color:<?= $isCurrent ? 'white' : ($isDone ? 'var(--success)' : 'var(--text-muted)') ?>;
             border:1px solid <?= $isCurrent ? 'var(--primary)' : ($isDone ? 'rgba(74,222,128,0.3)' : 'var(--border)') ?>;"
             title="<?= sanitize($lc['title']) ?>">
            <?= $isDone ? '✓' : $lc['order_num'] ?>
          </a>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Hint Box -->
      <div id="hint-box" class="hint-box"></div>
    </div>

    <div class="challenge-footer">
      <button onclick="showHint()" class="btn btn-outline btn-sm"><i class="fas fa-lightbulb"></i> Hint</button>
      <button onclick="showSolution()" class="btn btn-outline btn-sm"><i class="fas fa-eye"></i> Solution</button>
      <?php if ($nextChallenge): ?>
        <a href="challenge.php?id=<?= $nextChallenge['id'] ?>" class="btn btn-outline btn-sm" style="margin-left:auto">Next <i class="fas fa-arrow-right"></i></a>
      <?php else: ?>
        <a href="lesson.php?id=<?= $challenge['lesson_id'] ?>" class="btn btn-outline btn-sm" style="margin-left:auto">Back to Lesson</a>
      <?php endif; ?>
    </div>
  </div>

  <!-- RIGHT: Editor Panel -->
  <div class="editor-panel">
    <div class="editor-toolbar">
      <div style="display:flex;align-items:center;gap:10px">
        <span class="lang-badge">JavaScript</span>
        <span style="font-size:0.8rem;color:var(--text-muted)">Ctrl+Enter to run</span>
      </div>
      <div style="display:flex;gap:8px">
        <button onclick="resetCode()" class="btn btn-outline btn-sm"><i class="fas fa-redo"></i> Reset</button>
        <button onclick="runCode()" class="btn btn-success btn-sm" id="run-btn">
          <i class="fas fa-play"></i> Run Code
        </button>
      </div>
    </div>

    <div class="editor-wrap">
      <textarea id="code-editor"><?= htmlspecialchars($challenge['starter_code']) ?></textarea>
    </div>

    <div class="output-panel">
      <div class="output-header">
        <div style="display:flex;align-items:center">
          <div class="output-dot"></div>
          OUTPUT
        </div>
        <button onclick="clearOutput()" style="background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:0.8rem">Clear</button>
      </div>
      <div class="output-content" id="output-content"><span style="color:#484f58">// Click "Run Code" to see output here</span></div>
    </div>
  </div>
</div>

<!-- SANDBOX IFRAME (hidden) -->
<iframe id="sandbox-iframe" src="sandbox.php" style="display:none;width:0;height:0;border:none" sandbox="allow-scripts"></iframe>

<!-- SUCCESS MODAL -->
<div class="modal-overlay" id="success-modal">
  <div class="modal-card">
    <div class="modal-icon"><i class="fa-solid fa-circle-check" style="color:var(--success)"></i></div>
    <h2>Challenge Complete!</h2>
    <p>Great job! Your code is correct and the output matches perfectly.</p>
    <div class="xp-gained" id="modal-xp">⚡ +<?= $challenge['xp_reward'] ?> XP</div>
    <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap">
      <button onclick="closeModal()" class="btn btn-outline">Stay Here</button>
      <?php if ($nextChallenge): ?>
        <a href="challenge.php?id=<?= $nextChallenge['id'] ?>" class="btn btn-primary">Next Challenge <i class="fas fa-arrow-right"></i></a>
      <?php else: ?>
        <a href="lesson.php?id=<?= $challenge['lesson_id'] ?>" class="btn btn-primary">Back to Lesson <i class="fas fa-check"></i></a>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- BADGE NOTIFICATION -->
<div class="badge-notif" id="badge-notif">
  <div class="notif-icon" id="notif-badge-icon">🏆</div>
  <div>
    <h4>Badge Unlocked!</h4>
    <p id="notif-badge-name"></p>
    <p id="notif-badge-desc" style="font-size:0.75rem"></p>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/javascript/javascript.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/edit/matchbrackets.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/edit/closebrackets.min.js"></script>

<script>
window.challengeId = <?= $challengeId ?>;
window.starterCode = <?= json_encode($challenge['starter_code']) ?>;
window.solution = <?= json_encode($challenge['solution']) ?>;
window.expectedOutput = <?= json_encode($challenge['expected_output']) ?>;
window.hints = <?= json_encode(array_filter([$challenge['hint1'], $challenge['hint2'], $challenge['hint3']])) ?>;
window.nextChallengeUrl = <?= $nextChallenge ? json_encode(BASE_URL . '/challenge.php?id=' . $nextChallenge['id']) : 'null' ?>;
<?php if ($isCompleted): ?>window.__alreadyCompleted = true;<?php endif; ?>

function resetCode() {
  if (editor) editor.setValue(window.starterCode || '');
  document.getElementById('output-content').innerHTML = '<span style="color:#484f58">// Click "Run Code" to see output here</span>';
}

function clearOutput() {
  document.getElementById('output-content').innerHTML = '<span style="color:#484f58">// Output cleared</span>';
}
</script>
<script src="assets/js/main.js"></script>
</body>
</html>
