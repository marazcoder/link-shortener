<?php
require_once 'config.php';

$code = $_GET['code'] ?? '';
if (empty($code)) {
    header("Location: index.php");
    exit;
}

// Linki bul
$stmt = $pdo->prepare("SELECT * FROM links WHERE short_code = ? AND status = 'active'");
$stmt->execute([$code]);
$link = $stmt->fetch();

if (!$link) {
    header("Location: index.php");
    exit;
}

// Tıklama kaydı
$stmt = $pdo->prepare("INSERT INTO clicks (link_id, ip_address, user_agent, referer) VALUES (?, ?, ?, ?)");
$stmt->execute([
    $link['id'],
    $_SERVER['REMOTE_ADDR'],
    $_SERVER['HTTP_USER_AGENT'] ?? '',
    $_SERVER['HTTP_REFERER'] ?? ''
]);

// Tıklama sayısını güncelle
$stmt = $pdo->prepare("UPDATE links SET clicks = clicks + 1 WHERE id = ?");
$stmt->execute([$link['id']]);

// Yönlendir
header("Location: " . $link['original_url']);
exit;
?>
