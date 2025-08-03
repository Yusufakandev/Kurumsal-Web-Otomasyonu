<?php
session_start();
include('db/config.php');

// Eğer çıkış işlemi istenmişse
if (isset($_GET['action']) && $_GET['action'] == 'cikis') {
    session_unset();     // Oturum değişkenlerini temizle
    session_destroy();   // Oturumu sonlandır
    header('Location: index.php'); // Giriş sayfasına yönlendir
    exit;
}

// Eğer oturum başlatılmışsa ve kullanıcı girişi yapılmışsa ana sayfaya yönlendir
if (isset($_SESSION['kullanici_adi'])) {
    header('Location: ana_sayfa.php');
    exit;
}

// Eğer POST metodu ile giriş formu gönderilmişse
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $kullanici_adi = $_POST['kullanici_adi'];
    $sifre = $_POST['sifre'];

    $sql = "SELECT * FROM kullanicilar WHERE kullanici_adi = '$kullanici_adi' AND sifre = '$sifre'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $_SESSION['kullanici_adi'] = $kullanici_adi;
        $_SESSION['last_activity'] = time(); // Oturum süresi için zamanı kaydet
        header('Location: ana_sayfa.php'); // Ana sayfaya yönlendir
        exit;
    } else {
        echo "Geçersiz kullanıcı adı veya şifre";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş</title>
    <link rel="stylesheet" href="css/stil.css">
</head>
<body style="background-image: url('images/arkaplan.jpg'); background-size: cover; background-position: center; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0;">
    <div class="giris-container">
        <h2>Senx Giriş</h2>
        <form action="index.php" method="post">
            <label for="kullanici_adi">Kullanıcı Adı</label>
            <input type="text" id="kullanici_adi" name="kullanici_adi" required>
            <label for="sifre">Şifre:</label>
            <input type="password" id="sifre" name="sifre" required>
            <button type="submit">Giriş Yap</button>
        </form>
    </div>
</body>
</html>
