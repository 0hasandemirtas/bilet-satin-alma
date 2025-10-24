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

// Add/Edit/Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['add']) && !empty($_POST['name'])) {
            $pdo->prepare('INSERT INTO firms (name) VALUES (?)')->execute([$_POST['name']]);
            $message = 'Firma başarıyla eklendi.';
        }
        if (isset($_POST['edit']) && !empty($_POST['id']) && !empty($_POST['name'])) {
            $pdo->prepare('UPDATE firms SET name=? WHERE id=?')->execute([$_POST['name'], $_POST['id']]);
            $message = 'Firma başarıyla güncellendi.';
        }
        if (isset($_POST['delete']) && !empty($_POST['id'])) {
            $pdo->prepare('DELETE FROM firms WHERE id=?')->execute([$_POST['id']]);
            $message = 'Firma başarıyla silindi.';
        }
    } catch (Exception $e) {
        // Hata mesajını, özellikle "UNIQUE constraint failed" (aynı isimde firma) için göster
        if (str_contains($e->getMessage(), 'UNIQUE constraint')) {
            $error = 'Hata: Bu isimde bir firma zaten mevcut.';
        } else {
            $error = 'İşlem hatası: ' . $e->getMessage();
        }
    }
}

$firms = $pdo->query('SELECT * FROM firms ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Firma Yönetimi</title>
    <!-- CSS Yolu Düzeltildi: ../style.css -->
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<div class="container">
    <header><h1>Firma Yönetimi</h1></header>
    
    <nav>
        <span>Hoşgeldiniz, <?=htmlspecialchars($user['name'])?></span> |
        <a href="index.php">Admin Paneli</a> |
        <a href="../login.php?action=logout">Çıkış</a>
    </nav>

    <main>
        <!-- Yeni Firma Ekleme Formu -->
        <div class="form-container" style="max-width: none;">
            <h3>Yeni Firma Ekle</h3>
            
            <!-- Başarı veya Hata Mesajları -->
            <?php if ($message): ?><p class="success-message"><?=htmlspecialchars($message)?></p><?php endif; ?>
            <?php if ($error): ?><p class="error-message"><?=htmlspecialchars($error)?></p><?php endif; ?>

            <form method="post">
                <div class="form-group">
                    <label for="name">Firma Adı</label>
                    <input id="name" name="name" placeholder="Yeni firma adı" required>
                </div>
                <button name="add" type="submit">Ekle</button>
            </form>
        </div>

        <!-- Mevcut Firmalar Listesi -->
        <div class="table-responsive" style="margin-top: 30px;">
            <h3>Mevcut Firmalar</h3>
            <table class="ticket-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <!-- Sütunları birleştirdik -->
                        <th>Firma Adı (Güncelle) / İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($firms as $f): ?>
                    <tr>
                        <!-- Mobil uyumluluk için data-label eklendi -->
                        <td data-label="ID"><?=$f['id']?></td>
                        <!-- Geçerli HTML için formun tek bir <td> içinde olması gerekir -->
                        <td data-label="Firma Adı / İşlem" class="form-td-container">
                            <form method="post" class="form-inline-crud">
                                <input name="name" value="<?=htmlspecialchars($f['name'])?>" class="form-control-table" required>
                                <input type="hidden" name="id" value="<?=$f['id']?>">
                                <button name="edit" class="btn-edit" type="submit">Güncelle</button>
                                <!-- confirm() kaldırıldı, btn-danger sınıfı eklendi -->
                                <button name="delete" class="btn-danger" type="submit">Sil</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($firms)): ?>
                    <tr>
                        <td colspan="2" style="text-align:center;">Henüz firma eklenmemiş.</td>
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

