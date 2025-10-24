<?php
require_once __DIR__ . '/../vendor/autoload.php';
use App\DB;
session_start();
$pdo = DB::getConnection();

$action = $_GET['action'] ?? '';
if ($action === 'logout') {
    session_destroy();
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $pw = $_POST['password'] ?? '';
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user && password_verify($pw, $user['password'])) {
        unset($user['password']);
        $_SESSION['user'] = $user;
        header('Location: index.php');
        exit;
    } else {
        $error = 'Geçersiz e-posta veya parola.';
    }
}
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap</title>
    <!-- Ana CSS dosyamızı bağlıyoruz -->
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="container">
        
        <header>
            <h1>Giriş Yap</h1>
        </header>

        <!-- Ana menüye dönüş linki -->
        <nav>
            <a href="index.php">Ana Sayfa</a>
        </nav>

        <main>
            <!-- Giriş Formu Alanı -->
            <div class="form-container">
                
                <?php if ($error): ?>
                    <p class="error-message"><?=htmlspecialchars($error)?></p>
                <?php endif; ?>

                <form method="post">
                    <div class="form-group">
                        <label for="email">E-posta Adresi:</label>
                        <input id="email" name="email" type="email" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Parola:</label>
                        <input id="password" name="password" type="password" required>
                    </div>
                    <button type="submit">Giriş Yap</button>
                </form>

                <p class="form-link">
                    Hesabınız yok mu? <a href="register.php">Kayıt Ol</a>
                </p>

            </div> <!-- .form-container sonu -->
        </main>
        
    </div> <!-- .container sonu -->

</body>
</html>
