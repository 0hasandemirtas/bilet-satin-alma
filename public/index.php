<?php
require_once __DIR__ . '/../vendor/autoload.php';
use App\DB;
session_start();

$pdo = DB::getConnection();

$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';

$query = 'SELECT t.*, f.name as firm_name FROM trips t LEFT JOIN firms f ON f.id = t.firm_id WHERE 1=1';
$params = [];
if ($from !== '') { $query .= ' AND from_city LIKE ?'; $params[] = "%$from%"; }
if ($to !== '') { $query .= ' AND to_city LIKE ?'; $params[] = "%$to%"; }

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$trips = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ana Sayfa - Seferler</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="container">
        
        <header>
            <h1>Otobüs Seferleri</h1>
        </header>

        <nav>
            <?php if (isset($_SESSION['user'])): ?>
                <span>Hoşgeldiniz, <?=htmlspecialchars($_SESSION['user']['name'])?></span> |
                <?php if ($_SESSION['user']['role']==='admin'): ?>
                    <a href="admin/index.php">Admin Paneli</a> |
                <?php elseif ($_SESSION['user']['role']==='firm_admin'): ?>
                    <a href="firmadmin/index.php">Firma Admin Paneli</a> |
                <?php elseif ($_SESSION['user']['role']==='user'): ?>
                    <a href="mytickets.php">Biletlerim</a> |
                <?php endif; ?>
                <a href="login.php?action=logout">Çıkış</a>
            <?php else: ?>
                <a href="login.php">Giriş Yap</a> | <a href="register.php">Kayıt Ol</a>
            <?php endif; ?>
        </nav>

        <main>
            <!-- DÜZELTME: CSS'in bu formu stilize edebilmesi için "search-form" class'ı eklendi -->
            <form method="get" class="search-form">
                <input type="text" name="from" value="<?=htmlspecialchars($from)?>" placeholder="Kalkış Yeri"> 
                <input type="text" name="to" value="<?=htmlspecialchars($to)?>" placeholder="Varış Yeri"> 
                <button type="submit">Ara</button>
            </form>

            <ul>
                <?php foreach ($trips as $t): ?>
                    <li>
                        <div class="trip-info">
                            <strong><?=htmlspecialchars($t['from_city'])?> &rarr; <?=htmlspecialchars($t['to_city'])?></strong>
                            <span><?=htmlspecialchars($t['date'])?> - <?=htmlspecialchars($t['time'])?></span>
                            <span>Firma: <?=htmlspecialchars($t['firm_name'])?></span>
                        </div>
                        <div class="trip-price-details">
                            <span class="price"><?=number_format($t['price'],2)?> TL</span>
                            <a href="trip.php?id=<?= $t['id'] ?>">Detay</a>
                        </div>
                    </li>
                <?php endforeach; ?>

                <?php if (empty($trips)): ?>
                    <p style="text-align: center;">Aradığınız kriterlere uygun sefer bulunamadı.</p>
                <?php endif; ?>
            </ul>

        </main>
        
    </div> <!-- .container sonu -->

</body>
</html>
