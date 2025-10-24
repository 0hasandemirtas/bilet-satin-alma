<?php
require_once __DIR__ . '/../../vendor/autoload.php';
use App\DB;
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../login.php'); exit;
}
$pdo = DB::getConnection();
$user = $_SESSION['user']; // Navigasyon bar için
$error = '';
$message = '';

// Add new firm admin
if (isset($_POST['add']) && !empty($_POST['name']) && !empty($_POST['email']) && !empty($_POST['firm_id'])) {
    $pw = password_hash('firmadmin', PASSWORD_DEFAULT); // Varsayılan şifre
    try {
        // Orijinal kodunuza geri dönüldü (users tablosuna firm_id eklenmiyor)
        $pdo->prepare('INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)')
            ->execute([$_POST['name'], $_POST['email'], $pw, 'firm_admin']);
        
        // Not: firm_id'yi users tablosuna eklemek yerine, 
        // idealde "user_firm_mapping" gibi ayrı bir tabloya eklemeniz gerekir.
        // Şimdilik sadece admini oluşturuyoruz.
        
        $message = 'Firma admini başarıyla eklendi. Varsayılan şifre: firmadmin';
    } catch (Exception $e) {
        if (str_contains($e->getMessage(), 'UNIQUE constraint')) {
            $error = 'Hata: Bu e-posta adresi zaten kayıtlı.';
        } else {
            $error = 'Veritabanı hatası: ' . $e->getMessage();
        }
    }
}

// Orijinal kodunuza geri dönüldü (firm_name JOIN'u kaldırıldı)
$admins = $pdo->query("SELECT * FROM users WHERE role='firm_admin'")->fetchAll(PDO::FETCH_ASSOC);

// Formdaki <select> için firmaları çek
$firms = $pdo->query('SELECT * FROM firms')->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Firma Adminleri</title>
    <!-- CSS dosyasını bir üst dizinden çağır -->
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<div class="container">
    <header><h1>Firma Adminleri Yönetimi</h1></header>
    
    <nav>
        <span>Hoşgeldiniz, <?=htmlspecialchars($user['name'])?></span> |
        <a href="index.php">Admin Paneli</a> |
        <a href="../login.php?action=logout">Çıkış</a>
    </nav>

    <main>
        <!-- Yeni Admin Ekleme Formu -->
        <div class="form-container">
            <h3>Yeni Firma Admini Ekle</h3>
            
            <?php if ($message): ?><p class="success-message"><?=htmlspecialchars($message)?></p><?php endif; ?>
            <?php if ($error): ?><p class="error-message"><?=htmlspecialchars($error)?></p><?php endif; ?>

            <!-- HTML formu stil sınıflarını kullanıyor -->
            <form method="post">
                <div class="form-group">
                    <label for="name">Ad Soyad</label>
                    <input id="name" name="name" placeholder="Ad Soyad" required>
                </div>
                <div class="form-group">
                    <label for="email">E-posta</label>
                    <input id="email" name="email" type="email" placeholder="Email" required>
                </div>
                <div class="form-group">
                    <label for="firm_id">Atanacak Firma (Referans)</label>
                    <select id="firm_id" name="firm_id" required>
                        <option value="">Firma Seç</option>
                        <?php foreach ($firms as $f): ?>
                            <option value="<?=$f['id']?>"><?=htmlspecialchars($f['name'])?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button name="add" type="submit">Ekle</button>
                <p class="form-note">Varsayılan şifre: <strong>firmadmin</strong></p>
            </form>
        </div>

        <!-- Mevcut Adminler Listesi -->
        <div class="table-responsive" style="margin-top: 30px;">
            <h3>Mevcut Firma Adminleri</h3>
            <!-- CSS sınıfı eklenmiş tablo -->
            <table class="ticket-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Ad Soyad</th>
                        <th>Email</th>
                        <!-- Atandığı Firma sütunu kaldırıldı (veritabanı uyumluluğu için) -->
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($admins as $a): ?>
                    <tr>
                        <!-- Mobil uyumluluk için data-label eklendi -->
                        <td data-label="ID"><?=$a['id']?></td>
                        <td data-label="Ad Soyad"><?=htmlspecialchars($a['name'])?></td>
                        <td data-label="Email"><?=htmlspecialchars($a['email'])?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($admins)): ?>
                    <tr>
                        <td colspan="3" style="text-align:center;">Henüz firma admini eklenmemiş.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <p style="margin-top: 20px;"><a href="index.php">&larr; Admin Paneline Dön</a></p>
    </main>
</div>
</body>
</html>

