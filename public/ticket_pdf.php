<?php
require_once __DIR__ . '/../vendor/autoload.php';
use App\DB;
use Dompdf\Dompdf;
session_start();
$pdo = DB::getConnection();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'user') {
    die('Yetkisiz erişim');
}
$user = $_SESSION['user'];
$ticketId = intval($_GET['id'] ?? 0);
if (!$ticketId) die('Geçersiz istek');

$stmt = $pdo->prepare('SELECT t.*, tr.from_city, tr.to_city, tr.date, tr.time, tr.firm_id, f.name as firm_name FROM tickets t JOIN trips tr ON t.trip_id=tr.id LEFT JOIN firms f ON tr.firm_id=f.id WHERE t.id=? AND t.user_id=?');
$stmt->execute([$ticketId, $user['id']]);
$t = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$t || $t['canceled_at']) die('Bilet bulunamadı veya iptal edilmiş.');

$html = "<h2>Bilet</h2>
<table border='1' cellpadding='5'>
<tr><td>Ad Soyad</td><td>".htmlspecialchars($user['name'])."</td></tr>
<tr><td>Firma</td><td>".htmlspecialchars($t['firm_name'])."</td></tr>
<tr><td>Sefer</td><td>".htmlspecialchars($t['from_city'])." → ".htmlspecialchars($t['to_city'])."</td></tr>
<tr><td>Tarih</td><td>".htmlspecialchars($t['date'])." ".htmlspecialchars($t['time'])."</td></tr>
<tr><td>Koltuk</td><td>".htmlspecialchars($t['seat_no'])."</td></tr>
<tr><td>Fiyat</td><td>".number_format($t['price'],2)." TL</td></tr>
</table>
<p>Bilet No: ".$t['id']."</p>";

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A5', 'landscape');
$dompdf->render();
$dompdf->stream('bilet_'.$t['id'].'.pdf', ['Attachment'=>true]);
exit;