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
        header('Location: giris.php'); // Giriş sayfasına yönlendir
        exit;
    }

    // Oturum süresini güncelle
    $_SESSION['last_activity'] = time();
} else {
    // Oturum başlatılmamışsa veya kullanıcı girişi yapılmamışsa giriş sayfasına yönlendir
    header('Location: giris.php');
    exit;
}

// Veritabanı bağlantısı
include('db/config.php');

// Siparişleri çek
$siparisler_sonuc = $conn->query("SELECT s.siparis_id, s.miktar, s.toplam_fiyat, s.siparis_tarihi, s.urun_fiyat, m.musteri_adi, m.musteri_cari, u.urun_adi FROM siparisler s JOIN musteriler m ON s.musteri_id = m.musteri_id JOIN urunler u ON s.urun_id = u.id");

$siparisler = [];
while ($siparis = $siparisler_sonuc->fetch_assoc()) {
    $siparisler[] = $siparis;
}

// İlk siparişin müşteri bilgilerini al
$musteri_adi = $siparisler[0]['musteri_adi'];

// Toplam fiyatı hesapla
$toplam_fiyat = 0;
foreach ($siparisler as $siparis) {
    $toplam_fiyat += $siparis['miktar'] * $siparis['urun_fiyat'];
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fatura Yazdır</title>
    <style>
    body {
        font-family: Arial, sans-serif;
        margin: 20px;
        max-width: 600px; /* Yarım sayfa boyutu */
        padding: 10px;
    }

    .header {
        position: absolute;
        top: 10px;
        right: 20px;
        font-size: 20px;
        color: gray;
        font-weight: bold;
    }

    .order-details {
        margin-bottom: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .order-details .musteri-adi {
        font-size: 20px;
        font-weight: bold;
        text-align: left;
        margin-bottom: 20px;
        border-bottom: 2px solid black;
        padding-bottom: 10px;
    }

    .order-details .siparis-tarih {
        font-weight: bold;
        font-size: 16px;
        text-align: right;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
        border: 2px solid black;
    }

    th, td {
        border: 1px solid black;
        padding: 4px; /* padding değerini küçültüyoruz */
        font-weight: bold;
        text-align: center;
    }

    th {
        border-bottom: 2px solid black;
        padding: 6px; /* başlıklar için daha büyük padding */
    }

    .urun-adi {
        text-align: left;
        padding-left: 5px; /* sol boşluğu daraltıyoruz */
    }

    .toplam-fiyat {
        border-top: 2px solid black;
        font-size: 16px;
        font-weight: bold;
        padding-top: 8px;
        text-align: center;
    }

    .spacer-row {
        height: 10px;
    }

    /* Yazdırma için stil */
    @media print {
        body {
            max-width: 100%;
            padding: 0;
        }

        .header {
            font-size: 18px;
        }

        .musteri-adi {
            font-size: 22px;
        }

        table th, table td {
            padding: 3px; /* yazdırmada daha küçük padding */
            font-size: 14px;
        }

        .toplam-fiyat {
            font-size: 14px;
        }

        /* Yazdırma sırasında butonun görünmemesi */
        .print-btn {
            display: none;
        }
    }
    </style>
</head>
<body>
    <div class="header">SENX</div>
    
    <div class="order-details">
        <div class="musteri-adi"><?php echo $musteri_adi; ?></div>
        <div class="siparis-tarih">Sipariş Tarihi: <?php echo date('d.m.Y'); ?><br>Sipariş Saati: <?php echo date('H:i'); ?></div>
    </div>
    
    <table>
        <tr>
            <th style="width: 10%;">Miktar (Kg)</th>
            <th class="urun-adi" style="width: 40%;">Ürün</th>
            <th style="width: 10%;">Ürün Fiyatı (TL)</th>
            <th style="width: 15%;">Çarpılmış Fiyat (TL)</th>
        </tr>
        <?php 
        // Ürünleri 15 satıra sığdırmak için 15'li gruplar halinde listele
        $counter = 0;
        foreach ($siparisler as $siparis): 
            $counter++;
            if ($counter > 15) break; // 15 üründen sonrasını göstermemek için
        ?>
        <tr>
            <td><?php echo $siparis['miktar']; ?></td>
            <td class="urun-adi"><?php echo $siparis['urun_adi']; ?></td>
            <td><?php echo number_format($siparis['urun_fiyat'], 2); ?></td>
            <td><?php echo number_format($siparis['miktar'] * $siparis['urun_fiyat'], 2); ?></td>
        </tr>
        <?php endforeach; ?>
        <tr class="spacer-row">
            <td colspan="4"></td>
        </tr>
        <tr>
            <td colspan="3" class="toplam-fiyat">Toplam Fiyat</td>
            <td class="toplam-fiyat"><?php echo number_format($toplam_fiyat, 2); ?> TL</td>
        </tr>
    </table>

    <!-- Yazdırma butonu -->
    <button class="print-btn" onclick="window.print()">Yazdır</button>

</body>
</html>
