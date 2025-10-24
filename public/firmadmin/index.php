<?php
require_once __DIR__ . '/../../vendor/autoload.php';
use App\DB;
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'firm_admin') {
    header('Location: ../login.php'); exit;
}
// Navigasyon için $user değişkenini al
$user = $_SESSION['user'];
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Firma Admin Paneli</title>
    <!-- CSS dosyasını bir üst dizinden çağır -->
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<div class="container">
    <header><h1>Firma Admin Paneli</h1></header>
    
    <nav>
        <span>Hoşgeldiniz, <?=htmlspecialchars($user['name'])?></span> |
        <a href="../login.php?action=logout">Çıkış</a>
    </nav>

    <main>
        <!-- Admin Paneli ile aynı menü stilini kullanıyoruz -->
        <ul class="admin-menu">
            <li><a href="trips.php">Seferleri Yönet</a></li>
            <li><a href="coupons.php">Kuponları Yönet</a></li>
        </ul>
        
        <p class="admin-home-link" style="text-align:center; margin-top:30px;">
            <a href="../index.php">&larr; Ana Sayfaya Dön</a>
        </p>
    </main>
</div>
</body>
</html>
