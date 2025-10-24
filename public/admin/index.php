<?php
require_once __DIR__ . '/../../vendor/autoload.php';
// Not: DB sınıfına gerek yok, sadece session kontrolü yapılıyor.
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../login.php'); exit; // Yol düzeltildi: ../
}
$user = $_SESSION['user']; // Navigasyon bar için kullanıcı bilgisi
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Paneli</title>
    <!-- CSS Yolu Düzeltildi: ../style.css -->
    <link rel="stylesheet" href="../style.css">
</head>
<body>

    <div class="container">
        
        <header>
            <h1>Admin Paneli</h1>
        </header>

        <!-- Standart Navigasyon Bar Eklendi -->
        <nav>
            <span>Hoşgeldiniz, <?=htmlspecialchars($user['name'])?></span> |
            <a href="index.php">Admin Paneli</a> |
            <a href="../login.php?action=logout">Çıkış</a>
        </nav>

        <main>
            <!-- Admin menüsüne class eklendi -->
            <ul class="admin-menu">
                <li><a href="firms.php">Firmalar</a></li>
                <li><a href="firmadmins.php">Firma Adminleri</a></li>
                <li><a href="coupons.php">Kuponlar</a></li>
            </ul>

            <p class="admin-home-link">
                <a href="../index.php">Ana Sayfaya Dön</a>
            </p>
        </main>
        
    </div> <!-- .container sonu -->

</body>
</html>
