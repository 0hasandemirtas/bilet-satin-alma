<?php
require_once __DIR__ . '/../vendor/autoload.php';
use App\DB;
session_start();
$pdo = DB::getConnection();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'user') {
    header('Location: login.php'); exit;
}
$user = $_SESSION['user'];
$ticketId = intval($_POST['ticket_id'] ?? 0);
if (!$ticketId) { echo 'Geçersiz istek.'; exit; }

$stmt = $pdo->prepare('SELECT t.*, tr.date, tr.time FROM tickets t JOIN trips tr ON t.trip_id=tr.id WHERE t.id=? AND t.user_id=?');
$stmt->execute([$ticketId, $user['id']]);
$t = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$t) { echo 'Bilet bulunamadı.'; exit; }
if ($t['canceled_at']) { echo 'Bilet zaten iptal.'; exit; }
$tripTime = strtotime($t['date'].' '.$t['time']);
if (($tripTime - time()) <= 3600) { echo 'Kalkışa 1 saatten az kaldı, iptal edilemez.'; exit; }

$pdo->beginTransaction();
try {
    $pdo->prepare('UPDATE tickets SET canceled_at=datetime("now") WHERE id=?')->execute([$ticketId]);
    $pdo->prepare('UPDATE users SET credit=credit+? WHERE id=?')->execute([$t['price'], $user['id']]);
    $pdo->commit();
    $_SESSION['user']['credit'] += $t['price'];
    echo 'Bilet iptal edildi, ücret iade edildi.<br><a href="mytickets.php">Geri</a>';
} catch (Exception $e) {
    $pdo->rollBack();
    echo 'İptal hatası: '.$e->getMessage();
}
