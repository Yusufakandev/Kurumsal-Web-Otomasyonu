<?php
session_start();

// Oturum başlatılmış ve kullanıcı girişi yapılmışsa devam et
if (isset($_SESSION['kullanici_adi'])) {
    // Oturum süresi kontrolü için zaman aşımı süresi (1 saat = 3600 saniye)
    $timeout_duration = 3600; // 1 saat

    // Oturumun süresi dolduysa veya oturumun sonlandırıldıysa
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout_duration) {
        session_unset();     // Oturum değişkenlerini temizle
        session_destroy();   // Oturumu sonlandır
        header('Location: index.php'); // Giriş sayfasına yönlendir
        exit;
    }

    // Oturum süresini güncelle
    $_SESSION['last_activity'] = time();
} else {
    // Oturum başlatılmamışsa veya kullanıcı girişi yapılmamışsa giriş sayfasına yönlendir
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ana Sayfa</title>
    <link rel="stylesheet" href="css/stil.css">
    <script src="js/script.js" defer></script>
</head>
<body style="background-image: url('images/a.arkaplan.jpg'); background-size: cover; background-position: center; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0;">
    <div class="ana-sayfa-container">
        <h2>Hoş geldiniz, <?php echo $_SESSION['kullanici_adi']; ?></h2>
        <div class="kart-container">
            <a href="urun_ekle.php" class="kart urun-ekle">
                
            </a>
            <a href="musteri_ekle.php" class="kart musteri-ekle">
                
            </a>
            <a href="siparis.php" class="kart siparis">
                
            </a>
            <a href="cari.php" class="kart cari-hesap">
               
            </a>
            <a href="kasa.php" class="kart kasa">
                
            </a>
        </div>
        <!-- Bölge Butonu -->
        <a href="bolge.php" class="bolge-kart">
            
        </a>
        <!-- Çıkış yap butonu -->
        <div class="cikis-buton" onclick="cikisYap()">
            Çıkış Yap
        </div>
    </div>

    <script>
        // Sağ tıklama olayını dinlemeyip, varsayılan sağ tıklama menüsünü engellemiyoruz.
        // Böylece, "Bağlantıyı Yeni Sekmede Aç" seçeneği görünür.
        
        // Sağ tıklama işlemi ile bağlantıyı yeni sekmede açma işlevi yapılmaz
        // sağ tıklama menüsünü etkisiz hale getirmiyoruz. 
        const links = document.querySelectorAll('.kart, .bolge-kart');

        // Sağ tıklama menüsünü engellemedik
        // Kullanıcı sağ tıklayıp "Bağlantıyı Yeni Sekmede Aç" seçeneğini seçebilir.

        function cikisYap() {
            if (confirm('Oturumu sonlandırmak istediğinizden emin misiniz?')) {
                window.location.href = 'index.php?action=cikis'; // Çıkış işlemi için yönlendirme
            }
        }
    </script>
</body>
</html>
