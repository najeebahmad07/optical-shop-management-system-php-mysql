<?php
header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/permissions.php';
require_once __DIR__ . '/alerts.php';
$currentUser = current_user();
$isModalView = isset($_GET['modal']) && $_GET['modal'] === '1';
$shopName = get_setting('shop_name', 'VISION Plus Optics');
$softwareName = 'Vision Plus';
$pageTitle = $pageTitle ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — <?= e($softwareName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(app_url('assets/css/visiondesk.css')) ?>" rel="stylesheet">
    <script>
        (function () {
            const saved = localStorage.getItem('vd_theme') || 'light';
            document.documentElement.setAttribute('data-theme', saved);
        })();
    </script>
</head>
<body>
<div class="vd-wrapper">
    <?php if ($currentUser && !$isModalView): ?>
        <?php include __DIR__ . '/sidebar.php'; ?>
        <div class="vd-main">
            <?php include __DIR__ . '/topbar.php'; ?>
            <main class="vd-content">
                <?= render_flashes() ?>
    <?php elseif ($currentUser && $isModalView): ?>
        <div class="vd-main">
            <main class="vd-content p-3">
                <?= render_flashes() ?>
    <?php endif; ?>
