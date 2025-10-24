<?php
require_once __DIR__ . '/../../vendor/autoload.php';
use App\DB;
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'firm_admin') {
    header('Location: ../login.php'); exit;
}
$pdo = DB::getConnection();
$user = $_SESSION['user'];

// --- MANTIK (Kullanıcının orijinal koduna sadık kalarak) ---
// Varsayım: firma admininin firması id=1 (gelişmiş sistemde kullanıcıya firma atanır)
$firm_id = 1; 
// $firm_id = $user['firm_id'] ?? null; // (users tablosu güncellendiğinde bu satır kullanılmalı)
$error = '';
$message = '';

// Add/Edit/Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $firm_id) {
    try {
        if (isset($_POST['add']) && !empty($_POST['code']) && !empty($_POST['discount_percent']) && !empty($_POST['usage_limit']) && !empty($_POST['expires_at'])) {
            $pdo->prepare('INSERT INTO coupons (code,firm_id,discount_percent,usage_limit,expires_at) VALUES (?,?,?,?,?)')
                ->execute([$_POST['code'], $firm_id, $_POST['discount_percent'], $_POST['usage_limit'], $_POST['expires_at']]);
        }
        if (isset($_POST['edit']) && !empty($_POST['id'])) {
            $pdo->prepare('UPDATE coupons SET code=?,discount_percent=?,usage_limit=?,expires_at=? WHERE id=? AND firm_id=?')
                ->execute([$_POST['code'], $_POST['discount_percent'], $_POST['usage_limit'], $_POST['expires_at'], $_POST['id'], $firm_id]);
        }
        if (isset($_POST['delete']) && !empty($_POST['id'])) {
            $pdo->prepare('DELETE FROM coupons WHERE id=? AND firm_id=?')->execute([$_POST['id'], $firm_id]);
        }
    } catch (Exception $e) {
        $error = 'İşlem hatası: ' . $e->getMessage();
    }
    
    // Hata yoksa yönlendir
    if (!$error) {
        header('Location: coupons.php'); 
        exit;
    }
}

// Kuponları çek
$coupons = [];
if ($firm_id) {
    $stmt = $pdo->prepare('SELECT * FROM coupons WHERE firm_id=? ORDER BY expires_at DESC');
    $stmt->execute([$firm_id]);
    $coupons = $stmt->fetchAll(PDO::FETCH_ASSOC);
} elseif (!$error) {
    $error = 'Hesabınız bir firmaya atanmamış.';
}
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kupon Yönetimi (Firma)</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<div class="container">
    <header><h1>Kupon Yönetimi (Firmanız)</h1></header>
    
    <nav>
        <span>Hoşgeldiniz, <?=htmlspecialchars($user['name'])?></span> |
        <a href="index.php">Firma Paneli</a> |
        <a href="../login.php?action=logout">Çıkış</a>
    </nav>

    <main>
        
        <?php if ($error): ?><p class="error-message"><?=htmlspecialchars($error)?></p><?php endif; ?>

        <?php if ($firm_id): // Sadece firması varsa formu ve tabloyu göster ?>
        <!-- Yeni Kupon Ekleme Formu -->
        <div class="form-container" style="max-width: none;">
            <h3>Yeni Firma Kuponu Ekle</h3>
            
            <form method="post" class="form-grid">
                <div class="form-group">
                    <label for="code">Kupon Kodu</label>
                    <input id="code" name="code" placeholder="ÖR: FIRMA25" required>
                </div>
                <div class="form-group">
                    <label for="discount_percent">İndirim (%)</label>
                    <input id="discount_percent" name="discount_percent" type="number" min="1" max="100" placeholder="Ör: 10" required>
                </div>
                <div class="form-group">
                    <label for="usage_limit">Kullanım Limiti</label>
                    <input id="usage_limit" name="usage_limit" type="number" min="1" placeholder="Ör: 100" required>
                </div>
                <div class="form-group">
                    <label for="expires_at">Son Kullanma Tarihi</label>
                    <input id="expires_at" name="expires_at" type="date" required>
                </div>
                <button name="add" type="submit" class="grid-full-width">Ekle</button>
            </form>
        </div>

        <!-- Mevcut Kuponlar Listesi -->
        <div class="table-responsive" style="margin-top: 30px;">
            <h3>Firmanızın Kuponları</h3>
            <table class="ticket-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Kod</th>
                        <th>İndirim</th>
                        <th>Limit</th>
                        <th>Bitiş Tarihi</th>
                        <th>İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($coupons as $c): ?>
                    <tr>
                        <!-- Hatalı HTML'i (form in tr) düzeltmek için bu CSS hilesini kullanıyoruz -->
                        <form method="post" class="form-inline-crud">
                            <td data-label="ID"><?=$c['id']?></td>
                            <td data-label="Kod">
                                <input name="code" value="<?=htmlspecialchars($c['code'])?>" class="form-control-table">
                            </td>
                            <td data-label="İndirim (%)">
                                <input name="discount_percent" type="number" min="1" max="100" value="<?=$c['discount_percent']?>" class="form-control-table">
                            </td>
                            <td data-label="Limit">
                                <input name="usage_limit" type="number" min="1" value="<?=$c['usage_limit']?>" class="form-control-table">
                            </td>
                            <td data-label="Bitiş Tarihi">
                                <input name="expires_at" type="date" value="<?=htmlspecialchars($c['expires_at'])?>" class="form-control-table">
                            </td>
                            <td data-label="İşlem" class="form-td-container">
                                <input type="hidden" name="id" value="<?=$c['id']?>">
                                <button name="edit" class="btn-edit" type="submit">Güncelle</button>
                                <!-- onclick="confirm()" kaldırıldı -->
                                <button name="delete" class="btn-danger" type="submit">Sil</button> 
                            </td>
                        </form>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($coupons)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;">Henüz firmanıza ait kupon eklenmemiş.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php endif; // $firm_id kontrolü sonu ?>

        <p style="margin-top: 20px;"><a href="index.php">&larr; Firma Paneline Dön</a></p>
    </main>
</div>
</body>
</html>
