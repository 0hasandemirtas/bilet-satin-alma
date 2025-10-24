<?php
require_once __DIR__ . '/../vendor/autoload.php';
use App\DB;
session_start();
$pdo = DB::getConnection();

// Kullanıcı girişi ve rol kontrolü
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'user') {
    header('Location: login.php'); exit;
}
$user = $_SESSION['user'];

// Kullanıcının biletlerini çek
$stmt = $pdo->prepare(
    'SELECT t.*, tr.from_city, tr.to_city, tr.date, tr.time, tr.firm_id, f.name as firm_name 
     FROM tickets t 
     JOIN trips tr ON t.trip_id=tr.id 
     LEFT JOIN firms f ON tr.firm_id=f.id 
     WHERE t.user_id = ? 
     ORDER BY t.purchased_at DESC'
);
$stmt->execute([$user['id']]);
$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

// İptal edilebilir mi kontrolü (1 saat kuralı)
function can_cancel($ticket) {
    if ($ticket['canceled_at']) return false;
    $tripTime = strtotime($ticket['date'].' '.$ticket['time']);
    return ($tripTime - time()) > 3600; // 3600 saniye = 1 saat
}
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Biletlerim</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="container">
        
        <header>
            <h1>Biletlerim</h1>
        </header>

        <!-- Navigasyon (index.php'den kopyalandı) -->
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
            
            <div class="credit-info">
                Krediniz: <strong><?=number_format($user['credit'],2)?> TL</strong>
            </div>

            <!-- Bilet Tablosu -->
            <div class="table-responsive">
                <table class="ticket-table">
                    <thead>
                        <tr>
                            <th>Firma</th>
                            <th>Sefer</th>
                            <th>Tarih</th>
                            <th>Koltuk</th>
                            <th>Fiyat</th>
                            <th>Durum</th>
                            <th>İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tickets as $t): ?>
                        <tr>
                            <td data-label="Firma"><?=htmlspecialchars($t['firm_name'])?></td>
                            <td data-label="Sefer"><?=htmlspecialchars($t['from_city'])?> &rarr; <?=htmlspecialchars($t['to_city'])?></td>
                            <td data-label="Tarih"><?=htmlspecialchars($t['date'])?> <?=htmlspecialchars($t['time'])?></td>
                            <td data-label="Koltuk"><?=htmlspecialchars($t['seat_no'])?></td>
                            <td data-label="Fiyat"><?=number_format($t['price'],2)?> TL</td>
                            <td data-label="Durum">
                                <?php if ($t['canceled_at']): ?>
                                    <span class="status-canceled">İptal Edildi</span>
                                <?php else: ?>
                                    <span class="status-active">Aktif</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="İşlem" class="actions">
                                <?php if (!$t['canceled_at'] && can_cancel($t)): ?>
                                    <form method="post" action="ticket_cancel.php" style="display:inline" onsubmit="return confirm('Bu bileti iptal etmek istediğinizden emin misiniz?');">
                                        <input type="hidden" name="ticket_id" value="<?=$t['id']?>">
                                        <button type"submit" class="btn-cancel">İptal Et</button>
                                    </form>
                                <?php endif; ?>
                                <?php if (!$t['canceled_at']): ?>
                                    <a href="ticket_pdf.php?id=<?=$t['id']?>" target="_blank" class="btn-pdf">PDF</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>

                        <?php if (empty($tickets)): ?>
                            <tr>
                                <td colspan="7" style="text-align:center;">Hiç biletiniz bulunmuyor.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <p style="text-align: center; margin-top: 20px;">
                <a href="index.php">Ana Sayfaya Dön</a>
            </p>

        </main>
        
    </div> <!-- .container sonu -->

</body>
</html>
