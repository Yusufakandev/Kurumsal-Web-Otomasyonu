<?php
include('db/config.php'); // Veritabanı bağlantısı

// Bugünün tarihini al
$today = date('Y-m-d');

// Tarih aralığını al (Varsayılan olarak bugünün tarihi)
$startDate = isset($_POST['start_date']) ? $_POST['start_date'] : $today;
$endDate = isset($_POST['end_date']) ? $_POST['end_date'] : $today;

// Müşteri ekstresi sorgusunu başlat
$extracQuery = "";
$musteriAdi = "";
if (isset($_POST['musteri_id']) && !empty($_POST['musteri_id'])) {
    $musteriId = mysqli_real_escape_string($conn, $_POST['musteri_id']); // SQL Injection önlemi

    // Seçilen müşteri adını almak için
    $musteriQuery = "SELECT musteri_adi FROM musteriler WHERE musteri_id = '$musteriId'";
    $musteriResult = mysqli_query($conn, $musteriQuery);
    if ($musteriResult && mysqli_num_rows($musteriResult) > 0) {
        $musteriData = mysqli_fetch_assoc($musteriResult);
        $musteriAdi = $musteriData['musteri_adi'];
    } else {
        $musteriAdi = "Müşteri bulunamadı";
    }

    // Tarih formatını TIMESTAMP ile uyumlu hale getirme (saat ekleyerek)
    $startDateTime = "$startDate 00:00:00";
    $endDateTime = "$endDate 23:59:59";

    // Hem cari_hesaplar hem de cari_hareketler tablosundaki işlemleri getir
    $extracQuery = "
        (SELECT ch.cari_id AS id, ch.islem_tarihi AS tarih, m.musteri_adi, ch.aciklama, ch.tip AS islem_tipi, ch.tutar
         FROM cari_hesaplar ch
         JOIN musteriler m ON ch.musteri_id = m.musteri_id
         WHERE ch.musteri_id = '$musteriId'
         AND ch.islem_tarihi BETWEEN '$startDateTime' AND '$endDateTime')
         
        UNION ALL
        
        (SELECT chh.id, chh.tarih, m.musteri_adi, chh.aciklama, chh.islem_tipi, chh.tutar
         FROM cari_hareketler chh
         JOIN musteriler m ON chh.musteri_id = m.musteri_id
         WHERE chh.musteri_id = '$musteriId'
         AND chh.tarih BETWEEN '$startDateTime' AND '$endDateTime')
         
        ORDER BY tarih DESC";
}



// Genel sorgu (tarih aralığına göre)
$query = "SELECT ch.cari_id, ch.islem_tarihi, m.musteri_adi, ch.aciklama, ch.tip, ch.tutar
          FROM cari_hesaplar ch
          JOIN musteriler m ON ch.musteri_id = m.musteri_id";

// Tarih aralığı varsa, sorguya ekle
if ($startDate && $endDate) {
    $query .= " WHERE ch.islem_tarihi BETWEEN '$startDate' AND '$endDate' ";
}

$query .= " ORDER BY ch.islem_tarihi DESC";

$result = mysqli_query($conn, $query);

// Hata kontrolü
if (!$result) {
    die("Sorgu hatası: " . mysqli_error($conn));
}
// Toplam giriş ve çıkış hesapla
$girisQuery = "SELECT SUM(tutar) AS toplam_giris FROM cari_hesaplar WHERE tip = 'GİRİŞ (+)' AND islem_tarihi BETWEEN '$startDate' AND '$endDate'";
$cikisQuery = "SELECT SUM(tutar) AS toplam_cikis FROM cari_hesaplar WHERE tip = 'ÇIKIŞ (-)' AND islem_tarihi BETWEEN '$startDate' AND '$endDate'";

$girisResult = mysqli_query($conn, $girisQuery);
$cikisResult = mysqli_query($conn, $cikisQuery);

$toplamGiris = 0;
$toplamCikis = 0;

if ($girisResult) {
    $girisRow = mysqli_fetch_assoc($girisResult);
    $toplamGiris = $girisRow['toplam_giris'] ?? 0;
}

if ($cikisResult) {
    $cikisRow = mysqli_fetch_assoc($cikisResult);
    $toplamCikis = $cikisRow['toplam_cikis'] ?? 0;
}

// Toplam Bakiye Hesaplama
$bakiyeQuery = "SELECT SUM(CASE 
                            WHEN tip = 'GİRİŞ (+)' THEN tutar 
                            WHEN tip = 'ÇIKIŞ (-)' THEN -tutar 
                            ELSE 0 
                        END) AS toplam_bakiye 
                FROM cari_hesaplar 
                WHERE islem_tarihi BETWEEN '$startDate' AND '$endDate'";

$bakiyeResult = mysqli_query($conn, $bakiyeQuery);
$toplamBakiye = 0;

if ($bakiyeResult) { 
    $bakiyeRow = mysqli_fetch_assoc($bakiyeResult);
    $toplamBakiye = $bakiyeRow['toplam_bakiye'] ?? 0;
}

// İşlem: Silme
if (isset($_POST['sil'])) {
    $cari_id = $_POST['cari_id'];

    // Silmeden önce müşteri bilgilerini al
    $cariQuery = "SELECT * FROM cari_hesaplar WHERE cari_id = $cari_id";
    $cariResult = mysqli_query($conn, $cariQuery);
    $cariData = mysqli_fetch_assoc($cariResult);

    $musteri_id = $cariData['musteri_id'];
    $tutar = $cariData['tutar'];
    $tip = $cariData['tip']; // Giriş veya çıkış tipine göre işlem yapılabilir

    // Silme işleminden önce mevcut bakiyeyi al
    $musteriCariQuery = "SELECT musteri_cari FROM musteriler WHERE musteri_id = $musteri_id";
    $musteriCariResult = mysqli_query($conn, $musteriCariQuery);
    $musteriCariRow = mysqli_fetch_assoc($musteriCariResult);
    $mevcutBakiye = $musteriCariRow['musteri_cari'];

    // Cari bakiyesini eski haline döndürme işlemi
    if ($tip == 'GİRİŞ (+)') {
        // Giriş yapıldıysa, bakiyeden tutarı çıkarıyoruz (tersine çeviriyoruz)
        $updateCariQuery = "UPDATE musteriler SET musteri_cari = $mevcutBakiye + $tutar WHERE musteri_id = $musteri_id";
    } else if ($tip == 'ÇIKIŞ (-)') {
        // Çıkış yapıldıysa, bakiyeye tutarı ekliyoruz (tersine çeviriyoruz)
        $updateCariQuery = "UPDATE musteriler SET musteri_cari = $mevcutBakiye - $tutar WHERE musteri_id = $musteri_id";
    }

  if (mysqli_query($conn, $updateCariQuery)) {
    // Silme işlemi başarılıysa, cari_hesaplar tablosundan kaydı sil
    $deleteQuery = "DELETE FROM cari_hesaplar WHERE cari_id = $cari_id";
    if (mysqli_query($conn, $deleteQuery)) {
        echo "<script>window.location.href = 'kasa.php';</script>";
        exit;
    } else {
        echo "Silme işlemi sırasında hata oluştu!";
    }
} else {
    echo "Cari bakiyesi güncellenemedi!";
}
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasa İşlemleri</title>
    <link rel="stylesheet" href="css/stil_kasa.css"> <!-- CSS Bağlantısı -->
    <script src="js/kasa.js"></script> <!-- JavaScript dosyasını buradan dahil ettik -->


</head>
<body>
<a href="ana_sayfa.php" class="header-button">Ana Sayfa</a>
    <div class="container">
        <h2>Kasa İşlemleri</h2>
        <h3>Toplam Bakiye: <span class="<?php echo ($toplamBakiye < 0) ? 'negative' : 'positive'; ?>">
            <?php echo number_format($toplamBakiye, 2, ',', '.'); ?> TL</span>
        </h3>
        <div class="bakiye-container">
            <div class="bakiye-box giris">
                <h4>GİRİŞ (+)</h4>
                <p><?php echo number_format($toplamGiris, 2, ',', '.'); ?> TL</p>
            </div>

            <div class="bakiye-box toplam">
                <h3>Toplam Bakiye</h3>
                <p class="<?php echo ($toplamBakiye < 0) ? 'negative' : 'positive'; ?>">
                    <?php echo number_format($toplamBakiye, 2, ',', '.'); ?> TL
                </p>
            </div>

            <div class="bakiye-box cikis">
                <h4>ÇIKIŞ (-)</h4>
                <p><?php echo number_format($toplamCikis, 2, ',', '.'); ?> TL</p>
            </div>
        </div>
        <!-- Tarih Aralığı Filtreleme -->
        <div class="form-section">
            <h4>Tarih Aralığı</h4>
            <form method="POST" action="">
                <label for="start_date">Başlangıç Tarihi:</label>
                <input type="date" name="start_date" id="start_date" value="<?php echo $startDate; ?>">
                
                <label for="end_date">Bitiş Tarihi:</label>
                <input type="date" name="end_date" id="end_date" value="<?php echo $endDate; ?>">
                
                <button type="submit">Filtrele</button>
            </form>
        </div>

        <!-- Müşteri Seçimi -->
        <div class="form-section">
            <h4>Müşteri Seçimi</h4>
            <form method="POST" action="">
                <label for="musteri_id">Müşteri Seç:</label>
                <select name="musteri_id" id="musteri_id">
                    <option value="">Seçiniz</option>
                    <?php
                    $musteriResult = mysqli_query($conn, "SELECT musteri_id, musteri_adi FROM musteriler");
                    while ($musteri = mysqli_fetch_assoc($musteriResult)) {
                        echo "<option value='{$musteri['musteri_id']}'>{$musteri['musteri_adi']}</option>";
                    }
                    ?>
                </select>
                <button type="submit">Müşteri Ekstresi Görüntüle</button>
            </form>
        </div>

        <!-- Ekstre Tablosu Konteynırı -->
        <div id="extracContent" class="extrac-container">
    <?php if (!empty($extracQuery)): ?>
        <h3><?php echo $musteriAdi; ?> Ekstresi</h3>
        <table>
            <tr>
                <th>Tarih</th>
                <th>Açıklama</th>
                <th>İşlem Tipi</th>
                <th>Tutar</th>
            </tr>
            <?php 
            $extracResult = mysqli_query($conn, $extracQuery);
            if ($extracResult) {
                if (mysqli_num_rows($extracResult) > 0) {
                    while ($row = mysqli_fetch_assoc($extracResult)) {
                        ?>
                        <tr>
                            <td><?php echo date('d.m.Y', strtotime($row['tarih'])); ?></td>
                            <td><?php echo $row['aciklama'] ?: '-'; ?></td>
                            <td class="<?php echo ($row['islem_tipi'] == 'GİRİŞ (+)') ? 'positive' : 'negative'; ?>">
                                <?php echo $row['islem_tipi']; ?>
                            </td>
                            <td class="<?php echo ($row['islem_tipi'] == 'GİRİŞ (+)') ? 'positive' : 'negative'; ?>">
                                <?php echo number_format($row['tutar'], 2, ',', '.'); ?> TL
                            </td>
                        </tr>
                        <?php 
                    }
                } else {
                    echo "<tr><td colspan='4'>Seçilen müşteri ve tarih aralığında kayıt bulunamadı.</td></tr>";
                }
            } else {
                echo "<tr><td colspan='4'>Ekstre yüklenirken hata oluştu: " . mysqli_error($conn) . "</td></tr>";
            }
            ?>
        </table>
    <?php endif; ?>
</div>

        <!-- Ekstreyi Yazdırma Butonu -->
        <button onclick="printInvoice()">Ekstreyi Yazdır</button>

        <!-- Genel Tablo -->
        <table>
            <tr>
                <th>Tarih</th>
                <th>Müşteri Adı</th>
                <th>Açıklama</th>
                <th>İşlem Tipi</th>
                <th>Tutar</th>
                <th>İşlemler</th>
            </tr>
            <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                <tr>
                    <td><?php echo date('d.m.Y', strtotime($row['islem_tarihi'])); ?></td>
                    <td><?php echo $row['musteri_adi']; ?></td>
                    <td><?php echo $row['aciklama']; ?></td>
                    <td class="<?php echo ($row['tip'] == 'GİRİŞ (+)') ? 'positive' : 'negative'; ?>">
                        <?php echo $row['tip']; ?>
                    </td>
                    <td class="<?php echo ($row['tip'] == 'GİRİŞ (+)') ? 'positive' : 'negative'; ?>">
                        <?php echo number_format($row['tutar'], 2, ',', '.'); ?> TL
                    </td>
                    <td>
                        <!-- Silme Formu -->
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="cari_id" value="<?php echo $row['cari_id']; ?>">
                            <button type="submit" name="sil" class="delete-btn">Sil</button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
        </table>
    </div>
</body>
</html>
