<?php
// Render a Font Awesome icon from stored class string e.g. "fa-solid fa-rocket"
function icon($classes, $extra = '') {
    return '<i class="' . htmlspecialchars($classes) . '"' . ($extra ? ' style="' . $extra . '"' : '') . '></i>';
}

// Return level-based FA icon class
function levelIcon($level) {
    if ($level <= 2) return 'fa-solid fa-seedling';
    if ($level <= 4) return 'fa-solid fa-code';
    if ($level <= 6) return 'fa-solid fa-bolt';
    if ($level <= 8) return 'fa-solid fa-rocket';
    return 'fa-solid fa-crown';
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function getCurrentUser($pdo) {
    if (!isLoggedIn()) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

function getLevelFromXP($xp) {
    if ($xp < 50)  return 1;
    if ($xp < 150) return 2;
    if ($xp < 300) return 3;
    if ($xp < 500) return 4;
    if ($xp < 750) return 5;
    if ($xp < 1100) return 6;
    if ($xp < 1500) return 7;
    if ($xp < 2100) return 8;
    if ($xp < 3000) return 9;
    return 10;
}

function getXPForNextLevel($level) {
    $levels = [0, 50, 150, 300, 500, 750, 1100, 1500, 2100, 3000, 9999];
    return $levels[min($level, 10)];
}

function getXPForCurrentLevel($level) {
    $levels = [0, 0, 50, 150, 300, 500, 750, 1100, 1500, 2100, 3000];
    return $levels[min($level, 10)];
}

function getLevelProgress($xp) {
    $level = getLevelFromXP($xp);
    $current = getXPForCurrentLevel($level);
    $next = getXPForNextLevel($level);
    if ($next == $current) return 100;
    return min(100, round((($xp - $current) / ($next - $current)) * 100));
}

function addXP($pdo, $userId, $amount) {
    $pdo->prepare("UPDATE users SET xp = xp + ? WHERE id = ?")->execute([$amount, $userId]);
    $stmt = $pdo->prepare("SELECT xp FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $newXp = $stmt->fetch()['xp'];
    $newLevel = getLevelFromXP($newXp);
    $pdo->prepare("UPDATE users SET level = ? WHERE id = ?")->execute([$newLevel, $userId]);
    checkAndAwardBadges($pdo, $userId);
}

function checkAndAwardBadges($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT xp FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    $xp = $user['xp'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM user_progress WHERE user_id = ? AND completed = 1");
    $stmt->execute([$userId]);
    $completed = $stmt->fetch()['cnt'];

    $stmt = $pdo->prepare("SELECT b.id FROM badges b LEFT JOIN user_badges ub ON b.id = ub.badge_id AND ub.user_id = ? WHERE ub.id IS NULL");
    $stmt->execute([$userId]);
    $unearned = $stmt->fetchAll();

    foreach ($unearned as $badge) {
        $stmt = $pdo->prepare("SELECT * FROM badges WHERE id = ?");
        $stmt->execute([$badge['id']]);
        $b = $stmt->fetch();

        $earned = false;
        if ($b['requirement_type'] === 'xp' && $xp >= $b['requirement_value']) $earned = true;
        if ($b['requirement_type'] === 'challenges' && $completed >= $b['requirement_value']) $earned = true;
        if ($b['requirement_type'] === 'level') {
            $level = getLevelFromXP($xp);
            if ($level >= $b['requirement_value']) $earned = true;
        }

        if ($earned) {
            $pdo->prepare("INSERT INTO user_badges (user_id, badge_id) VALUES (?, ?)")->execute([$userId, $b['id']]);
        }
    }
}

function getUserProgress($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT challenge_id FROM user_progress WHERE user_id = ? AND completed = 1");
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll();
    return array_column($rows, 'challenge_id');
}

function getLessonProgress($pdo, $userId, $lessonId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM challenges WHERE lesson_id = ?");
    $stmt->execute([$lessonId]);
    $total = $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as done FROM user_progress up JOIN challenges c ON up.challenge_id = c.id WHERE up.user_id = ? AND c.lesson_id = ? AND up.completed = 1");
    $stmt->execute([$userId, $lessonId]);
    $done = $stmt->fetch()['done'];

    return ['total' => $total, 'done' => $done, 'percent' => $total > 0 ? round(($done / $total) * 100) : 0];
}

function sanitize($str) {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header("Location: $url");
    exit;
}
