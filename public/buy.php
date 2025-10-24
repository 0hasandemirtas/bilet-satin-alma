<?php
require_once __DIR__ . '/../vendor/autoload.php';
use App\DB;
session_start();
$pdo = DB::getConnection();

function fail($msg) { echo '<p style="color:red">'.$msg.'</p><p><a href="index.php">Ana sayfa</a></p>'; exit; }
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'user') fail('Sadece yolcu hesabı ile bilet alınabilir.');


$user = $_SESSION['user'];
$tripId = intval($_POST['trip_id'] ?? 0);
$seatNo = intval($_POST['seat_no'] ?? 0);
$couponCode = trim($_POST['coupon_code'] ?? '');
if (!$tripId || !$seatNo) fail('Sefer veya koltuk seçilmedi.');

$trip = $pdo->query('SELECT * FROM trips WHERE id = '.intval($tripId))->fetch(PDO::FETCH_ASSOC);
if (!$trip) fail('Sefer bulunamadı.');

// Koltuk dolu mu?
$stmt = $pdo->prepare('SELECT COUNT(*) FROM tickets WHERE trip_id = ? AND seat_no = ? AND canceled_at IS NULL');
$stmt->execute([$tripId, $seatNo]);
if ($stmt->fetchColumn() > 0) fail('Bu koltuk dolu.');

$price = $trip['price'];
$coupon = null;
if ($couponCode !== '') {
    // Kuponu bul, global veya firmaya özel
    $stmt = $pdo->prepare('SELECT * FROM coupons WHERE code=? AND (firm_id IS NULL OR firm_id=?)');
    $stmt->execute([$couponCode, $trip['firm_id']]);
    $coupon = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$coupon) fail('Kupon bulunamadı.');
    if ($coupon['expires_at'] < date('Y-m-d')) fail('Kupon süresi dolmuş.');
    if ($coupon['usage_limit'] <= $coupon['used_count']) fail('Kupon kullanım limiti dolmuş.');
    $price = round($price * (1 - $coupon['discount_percent']/100), 2);
    if ($price < 0) $price = 0;
}

// Yeterli kredi?
if ($user['credit'] < $price) fail('Yetersiz kredi.');

// Satın al
$pdo->beginTransaction();
try {
    // Bilet oluştur
    $pdo->prepare('INSERT INTO tickets (user_id, trip_id, seat_no, price, purchased_at) VALUES (?,?,?,?,datetime("now"))')
        ->execute([$user['id'], $tripId, $seatNo, $price]);
    // Kredi düş
    $pdo->prepare('UPDATE users SET credit = credit - ? WHERE id = ?')
        ->execute([$price, $user['id']]);
    // Kupon kullanımı artır
    if ($coupon) {
        $pdo->prepare('UPDATE coupons SET used_count = used_count + 1 WHERE id = ?')->execute([$coupon['id']]);
    }
    $pdo->commit();
    // Session güncelle
    $_SESSION['user']['credit'] -= $price;
    echo '<p style="color:green">Bilet başarıyla alındı!'.($coupon?' (İndirim uygulandı)':'').'</p><p><a href="index.php">Ana sayfa</a></p>';
} catch (Exception $e) {
    $pdo->rollBack();
    fail('Satın alma hatası: '.$e->getMessage());
}
