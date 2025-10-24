<?php
require_once __DIR__ . '/../../vendor/autoload.php';
use App\DB;
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'firm_admin') {
    header('Location: ../login.php'); exit;
}
$pdo = DB::getConnection();
$user = $_SESSION['user'];

// --- MANTIK DÜZELTMESİ (ORİJİNALE DÖNÜŞ) ---
// Varsayım: firma admininin firması id=1 (gelişmiş sistemde kullanıcıya firma atanır)
$firm_id = 1;
$error = '';
$message = '';


// Add/Edit/Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['add']) && $_POST['from_city'] && $_POST['to_city'] && $_POST['date'] && $_POST['time'] && $_POST['price'] && $_POST['seats']) {
            $pdo->prepare('INSERT INTO trips (firm_id,from_city,to_city,date,time,price,seats) VALUES (?,?,?,?,?,?,?)')
                ->execute([$firm_id, $_POST['from_city'], $_POST['to_city'], $_POST['date'], $_POST['time'], $_POST['price'], $_POST['seats']]);
            // $message = 'Yeni sefer başarıyla eklendi.'; // Yönlendirme nedeniyle bu görünmez
        }
        if (isset($_POST['edit']) && $_POST['id']) {
            $pdo->prepare('UPDATE trips SET from_city=?,to_city=?,date=?,time=?,price=?,seats=? WHERE id=? AND firm_id=?')
                ->execute([$_POST['from_city'], $_POST['to_city'], $_POST['date'], $_POST['time'], $_POST['price'], $_POST['seats'], $_POST['id'], $firm_id]);
            // $message = 'Sefer başarıyla güncellendi.'; // Yönlendirme nedeniyle bu görünmez
        }
        if (isset($_POST['delete']) && $_POST['id']) {
            $pdo->prepare('DELETE FROM trips WHERE id=? AND firm_id=?')->execute([$_POST['id'], $firm_id]);
            // $message = 'Sefer başarıyla silindi.'; // Yönlendirme nedeniyle bu görünmez
        }
    } catch (Exception $e) {
        // Hata olursa (örn: SQL hatası) yönlendirme yapma, hatayı göster
        $error = 'İşlem hatası: ' . $e->getMessage();
    }
    
    // Eğer bir hata oluşmadıysa, sayfayı yenile (POST verisini temizle)
    if (!$error) {
        header('Location: trips.php'); 
        exit;
    }
}

// Orijinal sorgunuz (sadece sıralama eklendi)
$stmt = $pdo->prepare('SELECT * FROM trips WHERE firm_id=? ORDER BY date DESC, time DESC');
$stmt->execute([$firm_id]);
$trips = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sefer Yönetimi</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<div class="container">
    <header><h1>Sefer Yönetimi</h1></header>
    
    <nav>
        <span>Hoşgeldiniz, <?=htmlspecialchars($user['name'])?></span> |
        <a href="index.php">Firma Paneli</a> |
        <a href="../login.php?action=logout">Çıkış</a>
    </nav>

    <main>
        
        <!-- Yeni Sefer Ekleme Formu -->
        <div class="form-container" style="max-width: none;">
            <h3>Yeni Sefer Ekle</h3>
            
            <!-- Hata/Başarı mesajları (eğer yönlendirme olmazsa diye) -->
            <?php if ($message): ?><p class="success-message"><?=htmlspecialchars($message)?></p><?php endif; ?>
            <?php if ($error): ?><p class="error-message"><?=htmlspecialchars($error)?></p><?php endif; ?>

            <form method="post" class="form-grid">
                <div class="form-group">
                    <label for="from_city">Kalkış Yeri</label>
                    <input id="from_city" name="from_city" placeholder="Kalkış" required>
                </div>
                <div class="form-group">
                    <label for="to_city">Varış Yeri</label>
                    <input id="to_city" name="to_city" placeholder="Varış" required>
                </div>
                <div class="form-group">
                    <label for="date">Tarih</label>
                    <input id="date" name="date" type="date" required>
                </div>
                <div class="form-group">
                    <label for="time">Saat</label>
                    <input id="time" name="time" type="time" required>
                </div>
                <div class="form-group">
                    <label for="price">Fiyat (TL)</label>
                    <input id="price" name="price" type="number" min="1" step="0.01" placeholder="Fiyat" required>
                </div>
                <div class="form-group">
                    <label for="seats">Koltuk Sayısı</label>
                    <input id="seats" name="seats" type="number" min="1" max="60" placeholder="Koltuk" required>
                </div>
                <button name="add" type="submit" class="grid-full-width">Ekle</button>
            </form>
        </div>

        <!-- Mevcut Seferler Listesi -->
        <div class="table-responsive" style="margin-top: 30px;">
            <h3>Mevcut Seferler</h3>
            <table class="ticket-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Kalkış</th>
                        <th>Varış</th>
                        <th>Tarih</th>
                        <th>Saat</th>
                        <th>Fiyat</th>
                        <th>Koltuk</th>
                        <th style="width: 160px;">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($trips as $t): ?>
                    <tr>
                        <!-- Hatalı HTML'i (form in tr) düzeltmek için bu CSS hilesini kullanıyoruz -->
                        <form method="post" class="form-inline-crud">
                            <td data-label="ID"><?=$t['id']?></td>
                            <td data-label="Kalkış">
                                <input name="from_city" value="<?=htmlspecialchars($t['from_city'])?>" class="form-control-table">
                            </td>
                            <td data-label="Varış">
                                <input name="to_city" value="<?=htmlspecialchars($t['to_city'])?>" class="form-control-table">
                            </td>
                            <td data-label="Tarih">
                                <input name="date" type="date" value="<?=htmlspecialchars($t['date'])?>" class="form-control-table">
                            </td>
                            <td data-label="Saat">
                                <input name="time" type="time" value="<?=htmlspecialchars($t['time'])?>" class="form-control-table">
                            </td>
                            <td data-label="Fiyat">
                                <input name="price" type="number" min="1" step="0.01" value="<?=$t['price']?>" class="form-control-table">
                            </td>
                            <td data-label="Koltuk">
                                <input name="seats" type="number" min="1" max="60" value="<?=$t['seats']?>" class="form-control-table">
                            </td>
                            <td data-label="İşlem" class="form-td-container">
                                <input type="hidden" name="id" value="<?=$t['id']?>">
                                <button name="edit" class="btn-edit" type="submit">Güncelle</button>
                                <button name="delete" class="btn-danger" type="submit">Sil</button>
                            </td>
                        </form>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($trips)): ?>
                    <tr>
                        <td colspan="8" style="text-align:center;">Henüz sefer eklenmemiş.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <p style="margin-top: 20px;"><a href="index.php">&larr; Firma Paneline Dön</a></p>
    </main>
</div>
</body>
</html>

