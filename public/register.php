<?php
require_once __DIR__ . '/../vendor/autoload.php';
use App\DB;
session_start();
$pdo = DB::getConnection();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pw = $_POST['password'] ?? '';
    if (!$name || !$email || !$pw) { 
        $error = 'Tüm alanları doldurmanız gerekmektedir.'; 
    }
    else {
        // Görev dökümanına göre (B. User - Yolcu) yeni kullanıcıya sanal kredi ekleniyor (ör: 100)
        $initial_credit = 100.0;
        $hash = password_hash($pw, PASSWORD_DEFAULT);
        
        try {
            // E-postanın zaten var olup olmadığını kontrol et
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'Bu e-posta adresi zaten kayıtlı.';
            } else {
                // Yeni kullanıcıyı ekle
                $pdo->prepare('INSERT INTO users (name,email,password,role,credit) VALUES (?,?,?,?,?)')
                    ->execute([$name, $email, $hash, 'user', $initial_credit]);
                
                // Kayıttan sonra doğrudan giriş sayfasına yönlendir
                header('Location: login.php?status=registered'); 
                exit;
            }
        } catch (Exception $e) {
            // Genel veritabanı hatası
            $error = 'Kayıt sırasında bir hata oluştu. Lütfen tekrar deneyin.';
            // $error = 'Kayıt hatası: ' . $e->getMessage(); // Debug için
        }
    }
}
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kayıt Ol</title>
    <!-- Ana CSS dosyamızı bağlıyoruz -->
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="container">
        
        <header>
            <h1>Kayıt Ol</h1>
        </header>

        <!-- Ana menüye dönüş linki -->
        <nav>
            <a href="index.php">Ana Sayfa</a> | <a href="login.php">Giriş Yap</a>
        </nav>

        <main>
            <!-- Kayıt Formu Alanı -->
            <div class="form-container">
                
                <?php if ($error): ?>
                    <p class="error-message"><?=htmlspecialchars($error)?></p>
                <?php endif; ?>

                <form method="post">
                    <div class="form-group">
                        <label for="name">Ad Soyad:</label>
                        <input id="name" name="name" type="text" required>
                    </div>
                    <div class="form-group">
                        <label for="email">E-posta Adresi:</label>
                        <input id="email" name="email" type="email" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Parola:</label>
                        <input id="password" name="password" type="password" required>
                    </div>
                    <button type="submit">Kayıt Ol</button>
                </form>

                <p class="form-link">
                    Zaten bir hesabınız var mı? <a href="login.php">Giriş Yap</a>
                </p>

            </div> <!-- .form-container sonu -->
        </main>
        
    </div> <!-- .container sonu -->

</body>
</html>
