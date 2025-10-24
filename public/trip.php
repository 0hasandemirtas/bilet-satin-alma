<?php
require_once __DIR__ . '/../vendor/autoload.php';
use App\DB;
session_start();
$pdo = DB::getConnection();

$tripId = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$tripId) { 
    // Ana sayfaya yönlendir ve hata mesajı göster (daha kullanıcı dostu)
    $_SESSION['error_message'] = 'Geçersiz sefer IDsi.';
    header('Location: index.php');
    exit; 
}

$stmt = $pdo->prepare('SELECT t.*, f.name as firm_name FROM trips t LEFT JOIN firms f ON f.id = t.firm_id WHERE t.id = ?');
$stmt->execute([$tripId]);
$trip = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$trip) { 
    $_SESSION['error_message'] = 'Sefer bulunamadı.';
    header('Location: index.php');
    exit; 
}

// Alınmış koltukları çek
$stmt2 = $pdo->prepare('SELECT seat_no FROM tickets WHERE trip_id = ? AND canceled_at IS NULL');
$stmt2->execute([$tripId]);
$taken = array_column($stmt2->fetchAll(PDO::FETCH_ASSOC), 'seat_no');

$seatCount = intval($trip['seats']);

// Navigasyon bar için
$user = $_SESSION['user'] ?? null;
function is_logged_in() { return isset($_SESSION['user']); }
function user_role() { return $_SESSION['user']['role'] ?? null; }
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sefer Detay - <?=htmlspecialchars($trip['from_city'])?> &rarr; <?=htmlspecialchars($trip['to_city'])?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    
    <header>
        <h1>Sefer Detayları</h1>
    </header>

    <nav>
        <?php if ($user): ?>
            <span>Hoşgeldiniz, <?=htmlspecialchars($user['name'])?></span> |
            <?php if (user_role() ==='admin'): ?>
                <a href="admin/index.php">Admin Paneli</a> |
            <?php elseif (user_role() ==='firm_admin'): ?>
                <a href="firmadmin/index.php">Firma Admin Paneli</a> |
            <?php elseif (user_role() ==='user'): ?>
                <a href="mytickets.php">Biletlerim</a> |
            <?php endif; ?>
            <a href="login.php?action=logout">Çıkış</a>
        <?php else: ?>
            <a href="login.php">Giriş Yap</a> | <a href="register.php">Kayıt Ol</a>
        <?php endif; ?>
    </nav>

    <main>
        <p><a href="index.php" class="back-link">&larr; Seferlere Geri Dön</a></p>

        <!-- Sefer Bilgileri -->
        <ul class="trip-details-list">
            <li><strong>Firma:</strong> <?=htmlspecialchars($trip['firm_name'])?></li>
            <li><strong>Kalkış:</strong> <?=htmlspecialchars($trip['from_city'])?></li>
            <li><strong>Varış:</strong> <?=htmlspecialchars($trip['to_city'])?></li>
            <li><strong>Tarih:</strong> <?=htmlspecialchars($trip['date'])?> Saat: <?=htmlspecialchars($trip['time'])?></li>
        </ul>

        <!-- Bilet Alım Formu -->
        <form method="post" action="buy.php" id="buyform">
            <input type="hidden" name="trip_id" value="<?=$tripId?>">
            
            <div class="seat-selection-container">
                <div class="seat-info-box">
                    <h3>Koltuk Seçimi</h3>
                    <div class="seat-legend">
                        <span class="seat-box-legend available"></span> Boş
                        <span class="seat-box-legend taken"></span> Dolu
                        <span class="seat-box-legend selected"></span> Seçili
                    </div>
                </div>

                <!-- Koltuk Izgarası -->
                <div class="seat-grid" style="--seat-count: <?= $seatCount; ?>;">
                    <?php for ($i=1; $i<=$seatCount; $i++): ?>
                        <div class="seat-box">
                            <input 
                                type="radio" 
                                name="seat_no" 
                                value="<?=$i?>" 
                                id="seat<?=$i?>" 
                                <?=in_array($i,$taken)?'disabled':''?>
                                required
                            >
                           
                            <label for="seat<?=$i?>">
                                <svg class="seat-icon" viewBox="0 0 16 16" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M3.5 0A2.5 2.5 0 0 0 1 2.5V8h14V2.5A2.5 2.5 0 0 0 12.5 0h-9zM1 9v4.5A2.5 2.5 0 0 0 3.5 16h1a1 1 0 0 0 1-1V9H1zm14 0v5a1 1 0 0 0 1 1h1a2.5 2.5 0 0 0 2.5-2.5V9h-4.5z"/>
                                </svg>
                                <span class="seat-number"><?=$i?></span>
                            </label>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Satın Alma Bölümü -->
            <div class="purchase-section">
                <h3>Ödeme Bilgileri</h3>
                <div class="form-group">
                    <label for="coupon_code">Kupon Kodu (Varsa)</label>
                    <input name="coupon_code" id="coupon_code" placeholder="İndirim Kodu">
                </div>
                <div class="price-info">
                    Toplam Fiyat: <span class="price"><?=number_format($trip['price'],2)?> TL</span>
                </div>
                
                <?php if (!is_logged_in()): ?>
                    <button type"button" class="btn-buy" onclick="window.location='login.php?redirect=trip.php?id=<?=$tripId?>'">Bilet Almak İçin Giriş Yapın</button>
                    <p class="error-message" style="margin-top:15px;">Bilet almak için giriş yapmalısınız.</p>
                <?php elseif (user_role() === 'user'): ?>
                    <button type="submit" class="btn-buy">Bileti Satın Al</button>
                <?php else: ?>
                    <p class="error-message" style="margin-top:15px;">Sadece "Yolcu" hesapları bilet satın alabilir.</p>
                <?php endif; ?>
            </div>

        </form>
    </main>
</div>
</body>
</html>
