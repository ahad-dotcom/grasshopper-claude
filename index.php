<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
$user = getCurrentUser($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CodeHopper — Learn to Code Interactively</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
.hero-code {
  background: #0d1117;
  border: 1px solid #2a2d35;
  border-top: 3px solid #5b5ef4;
  border-radius: 12px;
  padding: 0;
  text-align: left;
  font-family: 'Fira Code', 'Consolas', monospace;
  font-size: 0.88rem;
  line-height: 1.9;
  margin: 3rem auto 0;
  max-width: 520px;
  position: relative;
  animation: fade-in-up 0.6s ease 0.4s both;
  box-shadow: 0 20px 60px rgba(0,0,0,0.5);
  overflow: hidden;
}
.hero-code-bar {
  background: #16191f;
  border-bottom: 1px solid #2a2d35;
  padding: 8px 14px;
  display: flex;
  align-items: center;
  gap: 6px;
}
.dot { width: 11px; height: 11px; border-radius: 50%; }
.dot-red { background: #ff5f57; }
.dot-yellow { background: #febc2e; }
.dot-green { background: #28c840; }
.hero-code-body { padding: 1.2rem 1.5rem; }
.code-line { display: flex; gap: 1rem; }
.ln { color: #3a3d48; user-select: none; width: 20px; text-align: right; }
.kw { color: #ff7b72; }
.fn { color: #d2a8ff; }
.str { color: #a5d6ff; }
.cm { color: #6e7681; }
.cursor {
  display: inline-block; width: 2px; height: 1em;
  background: #5b5ef4;
  animation: blink 1s step-end infinite;
  vertical-align: middle;
}
@keyframes blink { 0%, 100% { opacity: 1; } 50% { opacity: 0; } }
.cta-section {
  padding: 5.5rem 2rem;
  text-align: center;
  background: var(--dark2);
  border-top: 1px solid var(--border);
}
.cta-section h2 { font-size: 2rem; font-weight: 700; margin-bottom: 0.75rem; letter-spacing: -0.03em; }
.cta-section p { color: var(--text-muted); font-size: 0.95rem; margin-bottom: 2rem; }
.how-section { padding: 5rem 2rem; border-top: 1px solid var(--border); }
.steps-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1.5rem; max-width: 960px; margin: 3rem auto 0; }
.step-card {
  text-align: center; padding: 2rem 1.5rem;
  background: var(--card-bg);
  border: 1px solid var(--border);
  border-radius: 12px;
  transition: border-color 0.2s, transform 0.2s;
}
.step-card:hover { transform: translateY(-3px); border-color: var(--border2); }
.step-icon {
  width: 52px; height: 52px;
  background: rgba(91,94,244,0.1);
  border: 1px solid rgba(91,94,244,0.2);
  border-radius: 12px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 1.2rem;
  color: #9b9cf8;
  margin-bottom: 1rem;
}
.step-num-badge {
  position: absolute;
  top: -8px; right: -8px;
  width: 20px; height: 20px;
  background: var(--primary);
  color: white;
  border-radius: 50%;
  font-size: 0.7rem;
  font-weight: 700;
  display: flex; align-items: center; justify-content: center;
}
.step-card-inner { position: relative; display: inline-block; margin-bottom: 1rem; }
.step-card h3 { font-size: 0.95rem; font-weight: 600; margin-bottom: 0.4rem; letter-spacing: -0.01em; }
.step-card p { font-size: 0.83rem; color: var(--text-muted); line-height: 1.6; }
/* stat icon styling */
.stat-icon { font-size: 1.4rem; margin-bottom: 0.5rem; color: var(--text-muted); }
</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
  <a href="index.php" class="navbar-brand">
    <div class="logo-icon"><i class="fa-solid fa-terminal"></i></div>
    CodeHopper
  </a>
  <ul class="nav-links">
    <li><a href="lessons.php">Lessons</a></li>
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
      <a href="signup.php" class="btn btn-primary btn-sm">Start Free</a>
    <?php endif; ?>
    <div class="hamburger"><span></span><span></span><span></span></div>
  </div>
</nav>

<!-- HERO -->
<section class="hero">
  <div class="particles"></div>
  <div class="hero-content">
    <div class="hero-badge"><i class="fa-solid fa-rocket"></i> Learn coding the fun way</div>
    <h1>Master Coding with<br><span class="gradient-text">Interactive Challenges</span></h1>
    <p>CodeHopper teaches you real programming skills through bite-sized lessons, instant feedback, and a rewarding progression system.</p>
    <div class="hero-btns">
      <?php if ($user): ?>
        <a href="lessons.php" class="btn btn-primary">Continue Learning <i class="fas fa-arrow-right"></i></a>
        <a href="dashboard.php" class="btn btn-outline"><i class="fa-solid fa-gauge"></i> My Dashboard</a>
      <?php else: ?>
        <a href="signup.php" class="btn btn-primary">Start Learning Free <i class="fas fa-arrow-right"></i></a>
        <a href="login.php" class="btn btn-outline"><i class="fas fa-sign-in-alt"></i> Login</a>
      <?php endif; ?>
    </div>
    <div class="hero-code">
      <div class="hero-code-bar">
        <span class="dot dot-red"></span>
        <span class="dot dot-yellow"></span>
        <span class="dot dot-green"></span>
        <span style="margin-left:8px;font-size:0.75rem;color:#3a3d48;font-family:monospace">
          <i class="fa-solid fa-file-code" style="margin-right:4px"></i>script.js
        </span>
      </div>
      <div class="hero-code-body">
        <div class="code-line"><span class="ln">1</span><span><span class="cm">// Your first program</span></span></div>
        <div class="code-line"><span class="ln">2</span><span><span class="kw">function</span> <span class="fn">greet</span>(name) {</span></div>
        <div class="code-line"><span class="ln">3</span><span>&nbsp;&nbsp;<span class="kw">return</span> <span class="str">"Hello, "</span> + name + <span class="str">"!"</span>;</span></div>
        <div class="code-line"><span class="ln">4</span><span>}</span></div>
        <div class="code-line"><span class="ln">5</span><span></span></div>
        <div class="code-line"><span class="ln">6</span><span>console.<span class="fn">log</span>(<span class="fn">greet</span>(<span class="str">"World"</span>));<span class="cursor"></span></span></div>
      </div>
    </div>
  </div>
</section>

<!-- STATS -->
<section class="stats-section">
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-icon"><i class="fa-solid fa-code"></i></div>
      <div class="stat-number"><span class="counter" data-target="20">0</span>+</div>
      <div class="stat-label">Coding Challenges</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon"><i class="fa-solid fa-book-open"></i></div>
      <div class="stat-number"><span class="counter" data-target="6">0</span></div>
      <div class="stat-label">Learning Modules</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon"><i class="fa-solid fa-trophy"></i></div>
      <div class="stat-number"><span class="counter" data-target="8">0</span></div>
      <div class="stat-label">Badges to Earn</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon"><i class="fa-solid fa-layer-group"></i></div>
      <div class="stat-number"><span class="counter" data-target="10">0</span></div>
      <div class="stat-label">Max Level</div>
    </div>
  </div>
</section>

<!-- FEATURES -->
<section class="features-section">
  <div class="container">
    <div class="section-header">
      <h2>Everything you need to <span style="color:var(--primary)">learn to code</span></h2>
      <p>A complete learning experience designed for beginners</p>
    </div>
    <div class="features-grid">
      <div class="feature-card">
        <div class="feature-icon"><i class="fa-solid fa-laptop-code"></i></div>
        <h3>Built-in Code Editor</h3>
        <p>Write and run real JavaScript code directly in your browser with syntax highlighting and instant feedback.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><i class="fa-solid fa-graduation-cap"></i></div>
        <h3>Structured Lessons</h3>
        <p>Progress through carefully designed lessons covering variables, functions, loops, arrays, and more.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><i class="fa-solid fa-lightbulb"></i></div>
        <h3>Hints & Solutions</h3>
        <p>Stuck? Get up to 3 progressive hints per challenge, or reveal the solution to learn from it.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><i class="fa-solid fa-trophy"></i></div>
        <h3>Badges & Rewards</h3>
        <p>Earn 8 unique badges as you complete challenges and level up. Show off your achievements!</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><i class="fa-solid fa-chart-line"></i></div>
        <h3>Progress Tracking</h3>
        <p>Visual progress bars and XP system keep you motivated and show how far you've come.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><i class="fa-solid fa-ranking-star"></i></div>
        <h3>Leaderboard</h3>
        <p>Compete with other learners on the leaderboard. Climb the ranks as you earn more XP.</p>
      </div>
    </div>
  </div>
</section>

<!-- HOW IT WORKS -->
<section class="how-section">
  <div class="container">
    <div class="section-header">
      <h2>How it works</h2>
      <p>Get coding in minutes — no setup required</p>
    </div>
    <div class="steps-grid">
      <div class="step-card">
        <div class="step-card-inner">
          <div class="step-icon"><i class="fa-solid fa-user-plus"></i></div>
          <span class="step-num-badge">1</span>
        </div>
        <h3>Create an account</h3>
        <p>Sign up for free and set up your learner profile</p>
      </div>
      <div class="step-card">
        <div class="step-card-inner">
          <div class="step-icon"><i class="fa-solid fa-book-open"></i></div>
          <span class="step-num-badge">2</span>
        </div>
        <h3>Pick a lesson</h3>
        <p>Choose from 6 modules starting with the basics</p>
      </div>
      <div class="step-card">
        <div class="step-card-inner">
          <div class="step-icon"><i class="fa-solid fa-code"></i></div>
          <span class="step-num-badge">3</span>
        </div>
        <h3>Solve challenges</h3>
        <p>Write real code and get instant results</p>
      </div>
      <div class="step-card">
        <div class="step-card-inner">
          <div class="step-icon"><i class="fa-solid fa-medal"></i></div>
          <span class="step-num-badge">4</span>
        </div>
        <h3>Earn rewards</h3>
        <p>Collect XP, level up, and unlock badges</p>
      </div>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="cta-section">
  <div class="container">
    <h2>Ready to start your coding journey?</h2>
    <p>Start writing your first program today — it's completely free.</p>
    <?php if (!$user): ?>
      <a href="signup.php" class="btn btn-primary">Create Free Account <i class="fas fa-arrow-right"></i></a>
    <?php else: ?>
      <a href="lessons.php" class="btn btn-primary">Continue Learning <i class="fas fa-arrow-right"></i></a>
    <?php endif; ?>
  </div>
</section>

<!-- FOOTER -->
<footer class="footer">
  <p><i class="fa-solid fa-terminal" style="color:var(--primary)"></i> CodeHopper &nbsp;|&nbsp; <a href="lessons.php">Start Learning</a></p>
</footer>

<script src="assets/js/main.js"></script>
</body>
</html>
