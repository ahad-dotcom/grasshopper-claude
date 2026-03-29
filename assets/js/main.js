// ========== NAVBAR HAMBURGER ==========
const hamburger = document.querySelector('.hamburger');
const navLinks = document.querySelector('.nav-links');
if (hamburger) {
  hamburger.addEventListener('click', () => navLinks.classList.toggle('open'));
}

// ========== ANIMATE PROGRESS BARS ON SCROLL ==========
function animateProgressBars() {
  document.querySelectorAll('.progress-bar-fill').forEach(bar => {
    const target = bar.dataset.width || '0';
    setTimeout(() => { bar.style.width = target + '%'; }, 200);
  });
}

// ========== STAT COUNTER ANIMATION ==========
function animateCounters() {
  document.querySelectorAll('.counter').forEach(el => {
    const target = parseInt(el.dataset.target);
    let current = 0;
    const increment = Math.ceil(target / 60);
    const timer = setInterval(() => {
      current += increment;
      if (current >= target) { current = target; clearInterval(timer); }
      el.textContent = current;
    }, 20);
  });
}

// ========== PARTICLES (HERO) ==========
function createParticles() {
  const container = document.querySelector('.particles');
  if (!container) return;
  const colors = ['#6c63ff', '#00d2ff', '#4ade80', '#fbbf24', '#f472b6'];
  for (let i = 0; i < 30; i++) {
    const p = document.createElement('div');
    p.className = 'particle';
    const size = Math.random() * 6 + 3;
    p.style.cssText = `
      width: ${size}px;
      height: ${size}px;
      left: ${Math.random() * 100}%;
      background: ${colors[Math.floor(Math.random() * colors.length)]};
      animation-duration: ${Math.random() * 15 + 10}s;
      animation-delay: ${Math.random() * 10}s;
    `;
    container.appendChild(p);
  }
}

// ========== CODE EDITOR (CHALLENGE PAGE) ==========
let editor;

function initEditor(startCode) {
  const el = document.getElementById('code-editor');
  if (!el || typeof CodeMirror === 'undefined') return;
  editor = CodeMirror.fromTextArea(el, {
    mode: 'javascript',
    theme: 'dracula',
    lineNumbers: true,
    indentWithTabs: false,
    tabSize: 2,
    indentUnit: 2,
    lineWrapping: true,
    matchBrackets: true,
    autoCloseBrackets: true,
    extraKeys: { 'Ctrl-Enter': runCode, 'Cmd-Enter': runCode }
  });
  editor.setValue(startCode || '');
}

// ========== RUN CODE ==========
function runCode() {
  const output = document.getElementById('output-content');
  if (!output) return;

  let code = editor ? editor.getValue() : '';
  output.innerHTML = '<span class="output-info">Running...</span>';

  // Capture console.log in a sandboxed iframe
  const iframe = document.getElementById('sandbox-iframe');
  if (!iframe) return;

  const logs = [];

  // Message listener for sandbox output
  const handler = (e) => {
    if (e.data && e.data.type === 'log') {
      logs.push(e.data.value);
    } else if (e.data && e.data.type === 'done') {
      window.removeEventListener('message', handler);
      const result = logs.join('\n');
      output.innerHTML = result
        ? '<span class="output-success">' + escapeHtml(result) + '</span>'
        : '<span class="output-info">// No output</span>';
      checkAnswer(result.trim());
    } else if (e.data && e.data.type === 'error') {
      window.removeEventListener('message', handler);
      output.innerHTML = '<span class="output-error">❌ ' + escapeHtml(e.data.value) + '</span>';
    }
  };

  window.addEventListener('message', handler);
  iframe.contentWindow.postMessage({ type: 'run', code: code }, '*');

  // Timeout
  setTimeout(() => {
    window.removeEventListener('message', handler);
  }, 10000);
}

function escapeHtml(str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

// ========== CHECK ANSWER ==========
let hintLevel = 0;
let alreadyCompleted = false;

function checkAnswer(userOutput) {
  if (alreadyCompleted) return;
  const expected = (window.expectedOutput || '').trim();
  if (!expected) return;

  const normalize = s => s.replace(/\r\n/g, '\n').trim();
  if (normalize(userOutput) === normalize(expected)) {
    showSuccessModal();
  }
}

function showSuccessModal() {
  alreadyCompleted = true;
  const modal = document.getElementById('success-modal');
  if (modal) modal.classList.add('show');
  saveProgress();
}

function saveProgress() {
  const challengeId = window.challengeId;
  if (!challengeId) return;

  fetch('api/save_progress.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      challenge_id: challengeId,
      code: editor ? editor.getValue() : ''
    })
  })
  .then(r => r.json())
  .then(data => {
    if (data.badge) {
      setTimeout(() => showBadgeNotif(data.badge), 1200);
    }
    if (data.xp) {
      const xpEl = document.getElementById('modal-xp');
      if (xpEl) xpEl.textContent = '+' + data.xp + ' XP';
    }
  });
}

function showBadgeNotif(badge) {
  const notif = document.getElementById('badge-notif');
  if (!notif) return;
  document.getElementById('notif-badge-icon').textContent = badge.icon;
  document.getElementById('notif-badge-name').textContent = badge.name;
  document.getElementById('notif-badge-desc').textContent = badge.description;
  notif.classList.add('show');
  setTimeout(() => notif.classList.remove('show'), 4000);
}

// ========== HINTS ==========
function showHint() {
  hintLevel++;
  const hints = window.hints || [];
  const idx = hintLevel - 1;
  const hintBox = document.getElementById('hint-box');
  if (!hintBox) return;
  if (idx < hints.length && hints[idx]) {
    hintBox.textContent = '💡 ' + hints[idx];
    hintBox.classList.add('show');
  } else {
    hintBox.textContent = '💡 No more hints available!';
    hintBox.classList.add('show');
  }
}

function showSolution() {
  if (!window.solution) return;
  if (editor) editor.setValue(window.solution);
}

// ========== MODAL NAVIGATION ==========
function closeModal() {
  document.getElementById('success-modal')?.classList.remove('show');
}

function nextChallenge() {
  if (window.nextChallengeUrl) window.location.href = window.nextChallengeUrl;
  else window.location.href = 'lessons.php';
}

// ========== PAGE INIT ==========
document.addEventListener('DOMContentLoaded', () => {
  createParticles();
  animateProgressBars();
  animateCounters();

  // CodeMirror
  if (document.getElementById('code-editor')) {
    initEditor(window.starterCode || '');
  }

  // Scroll animations
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(e => {
      if (e.isIntersecting) e.target.classList.add('animate-in');
    });
  }, { threshold: 0.1 });

  document.querySelectorAll('.feature-card, .stat-card, .lesson-card').forEach(el => {
    observer.observe(el);
  });
});
