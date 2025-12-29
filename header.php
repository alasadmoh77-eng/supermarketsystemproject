<?php
// includes/header.php
require_once 'config/database.php';
require_once 'includes/functions.php';

requireLogin();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartMarket POS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
<div class="wrapper">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="topbar">
            <div class="toggle-btn">☰</div>
            <div>
                <h3 style="margin:0;">مرحباً، <?= htmlspecialchars($_SESSION['user_name']) ?></h3>
            </div>
            <div class="user-menu d-flex align-center gap-4">
                <!-- Theme Toggle -->
                <button id="darkModeToggle" class="btn btn-sm btn-secondary" style="font-size: 1.2rem;">🌙</button>

                <span class="badge" style="background: var(--bg-color); padding:5px 10px; border-radius:12px; font-size:0.85rem;">
                    <?= $_SESSION['user_role'] === 'admin' ? 'مدير النظام' : 'كاشير' ?>
                </span>
                <a href="logout.php" class="btn btn-sm btn-danger">تسجيل خروج</a>
            </div>
        </div>

        <?php if(isset($_SESSION['flash_message'])): ?>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    showToast("<?= $_SESSION['flash_message'] ?>", "<?= $_SESSION['flash_type'] ?>");
                });
            </script>
            <?php 
            unset($_SESSION['flash_message']);
            unset($_SESSION['flash_type']);
            ?>
        <?php endif; ?>
