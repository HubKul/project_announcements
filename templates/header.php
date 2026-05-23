<?php
if (!isset($rootPath)) {
    $rootPath = './'; 
}
session_start();
require_once $rootPath . 'db_connect.php'; 
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'System Ogłoszeń'; ?></title>
    <link rel="stylesheet" href="<?php echo $rootPath; ?>css/style.css?v=2.0">
</head>
<body>

<nav>
    <div class="nav-container">
        <a href="<?php echo $rootPath; ?>index.php" class="nav-logo">
            Ogłoszenia<span style="color:#3498db;">24</span>
        </a>

        <div class="nav-links">
            <a href="<?php echo $rootPath; ?>index.php">Start</a>
            <a href="<?php echo $rootPath; ?>ads/lista.php">Przeglądaj</a>
            
            <?php if (isset($_SESSION["user_id"])): ?>
                <a href="<?php echo $rootPath; ?>ads/my_announcements.php">Moje konto</a>
                <a href="<?php echo $rootPath; ?>ads/dodaj.php" class="nav-btn-highlight">+ Dodaj</a>
                <a href="<?php echo $rootPath; ?>auth/logout.php">Wyloguj</a>
            <?php else: ?>
                <a href="<?php echo $rootPath; ?>auth/login.php">Logowanie</a>
                <a href="<?php echo $rootPath; ?>auth/register.php" class="nav-btn-highlight">Rejestracja</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container">