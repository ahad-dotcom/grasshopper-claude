<?php
require_once 'includes/config.php';

try {
    // Fix column sizes
    $pdo->exec("ALTER TABLE badges MODIFY icon VARCHAR(60) NOT NULL DEFAULT 'fa-solid fa-trophy'");
    $pdo->exec("ALTER TABLE lessons MODIFY icon VARCHAR(60) NOT NULL DEFAULT 'fa-solid fa-book'");

    // Update badge icons
    $badgeIcons = [
        1 => 'fa-solid fa-seedling',
        2 => 'fa-solid fa-bolt',
        3 => 'fa-solid fa-shield-halved',
        4 => 'fa-solid fa-gem',
        5 => 'fa-solid fa-rocket',
        6 => 'fa-solid fa-bullseye',
        7 => 'fa-solid fa-crown',
        8 => 'fa-solid fa-star',
    ];
    foreach ($badgeIcons as $id => $icon) {
        $pdo->prepare("UPDATE badges SET icon = ? WHERE id = ?")->execute([$icon, $id]);
    }

    // Update lesson icons
    $lessonIcons = [
        1 => ['fa-brands fa-js',        '#f59e0b'],
        2 => ['fa-solid fa-cube',        '#3b82f6'],
        3 => ['fa-solid fa-code-branch', '#ef4444'],
        4 => ['fa-solid fa-rotate',      '#22c55e'],
        5 => ['fa-solid fa-list-ul',     '#a855f7'],
        6 => ['fa-solid fa-layer-group', '#f97316'],
    ];
    foreach ($lessonIcons as $id => $data) {
        $pdo->prepare("UPDATE lessons SET icon = ?, color = ? WHERE id = ?")->execute([$data[0], $data[1], $id]);
    }

    echo "<p style='font-family:sans-serif;color:green;font-size:1.2rem'>✅ Icons updated successfully! <a href='index.php'>Go to site</a></p>";
} catch(Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}
?>
