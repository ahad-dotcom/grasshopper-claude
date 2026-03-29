<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$challengeId = intval($data['challenge_id'] ?? 0);
$code = $data['code'] ?? '';

if (!$challengeId) {
    echo json_encode(['success' => false]);
    exit;
}

$userId = $_SESSION['user_id'];

// Get challenge XP
$stmt = $pdo->prepare("SELECT xp_reward FROM challenges WHERE id = ?");
$stmt->execute([$challengeId]);
$challenge = $stmt->fetch();
if (!$challenge) {
    echo json_encode(['success' => false]);
    exit;
}

// Check if already completed
$stmt = $pdo->prepare("SELECT id, completed FROM user_progress WHERE user_id = ? AND challenge_id = ?");
$stmt->execute([$userId, $challengeId]);
$existing = $stmt->fetch();

$newBadge = null;

if (!$existing) {
    $pdo->prepare("INSERT INTO user_progress (user_id, challenge_id, completed, code_submitted, completed_at) VALUES (?,?,1,?,NOW())")
        ->execute([$userId, $challengeId, $code]);
    // Award XP
    $beforeBadges = getBadgeIds($pdo, $userId);
    addXP($pdo, $userId, $challenge['xp_reward']);
    $afterBadges = getBadgeIds($pdo, $userId);
    $newBadgeId = array_diff($afterBadges, $beforeBadges);
    if ($newBadgeId) {
        $bid = array_values($newBadgeId)[0];
        $stmt = $pdo->prepare("SELECT * FROM badges WHERE id = ?");
        $stmt->execute([$bid]);
        $newBadge = $stmt->fetch();
    }
} elseif (!$existing['completed']) {
    $pdo->prepare("UPDATE user_progress SET completed = 1, code_submitted = ?, completed_at = NOW() WHERE id = ?")
        ->execute([$code, $existing['id']]);
    $beforeBadges = getBadgeIds($pdo, $userId);
    addXP($pdo, $userId, $challenge['xp_reward']);
    $afterBadges = getBadgeIds($pdo, $userId);
    $newBadgeId = array_diff($afterBadges, $beforeBadges);
    if ($newBadgeId) {
        $bid = array_values($newBadgeId)[0];
        $stmt = $pdo->prepare("SELECT * FROM badges WHERE id = ?");
        $stmt->execute([$bid]);
        $newBadge = $stmt->fetch();
    }
}

// Get updated user
$stmt = $pdo->prepare("SELECT xp FROM users WHERE id = ?");
$stmt->execute([$userId]);
$updUser = $stmt->fetch();

echo json_encode([
    'success' => true,
    'xp' => $challenge['xp_reward'],
    'total_xp' => $updUser['xp'],
    'badge' => $newBadge
]);

function getBadgeIds($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT badge_id FROM user_badges WHERE user_id = ?");
    $stmt->execute([$userId]);
    return array_column($stmt->fetchAll(), 'badge_id');
}
?>
