<?php
session_start();

// Oturum kontrolü
if (isset($_SESSION['kullanici_adi'])) {
    $timeout_duration = 3600; // 1 saat
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout_duration) {
        session_unset();
        session_destroy();
        header('Location: giris.php');
        exit;
    }
    $_SESSION['last_activity'] = time();
} else {
    header('Location: giris.php');
    exit;
}

// Veritabanı bağlantısı
include('db/config.php');

// Müşterileri çekelim
$musteriler_result = $conn->query("SELECT musteri_id, musteri_adi FROM musteriler");

// Ürünleri çekip seçenekleri bir değişkene atalım
$urunOptions = '';
$urunler_result = $conn->query("SELECT id, urun_adi, urun_fiyat FROM urunler");
while ($urun = $urunler_result->fetch_assoc()) {
    $urunOptions .= "<option value='{$urun['id']}' data-fiyat='{$urun['urun_fiyat']}'>{$urun['urun_adi']}</option>";
}

// Sipariş ekleme işlemi (Cari hesaba yansımadan)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['siparis_ekle'])) {
    $musteri_id = $_POST['musteri_id'];
    $urun_ids = $_POST['urun_id'];
    $miktars = $_POST['miktar'];

    $errors = [];
    foreach ($urun_ids as $index => $urun_id) {
        $miktar = $miktars[$index];

        // Ürün fiyatını çekelim
        $urun_sonuc = $conn->query("SELECT urun_fiyat FROM urunler WHERE id = $urun_id");
        $urun = $urun_sonuc->fetch_assoc();
        $urun_fiyat = $urun['urun_fiyat'];

        // Toplam fiyat hesaplama
        $toplam_fiyat = $urun_fiyat * $miktar;

        // Siparişi veritabanına ekleyelim
        $sql = "INSERT INTO siparisler (musteri_id, urun_id, miktar, toplam_fiyat, urun_fiyat, siparis_tarihi) 
                VALUES ($musteri_id, $urun_id, $miktar, $toplam_fiyat, $urun_fiyat, NOW())";

        if (!$conn->query($sql)) {
            $errors[] = "Hata: " . $sql . "<br>" . $conn->error;
        }
    }

    if (empty($errors)) {
        $_SESSION['mesaj'] = "Sipariş başarıyla eklendi.";
    } else {
        $_SESSION['mesaj'] = implode("<br>", $errors);
    }
    header('Location: siparis.php'); // PRG deseni
    exit;
}

// Fatura Yazdırma işlemi (Cari hesaba işlem yapılacak)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['fatura_yazdir'])) {
    if (!isset($_POST['siparis_id'])) {
        $_SESSION['mesaj'] = "Lütfen fatura yazdırmak için sipariş seçin.";
        header('Location: siparis.php');
        exit;
    }

    $siparis_ids = $_POST['siparis_id'];
    $toplam_tutar = 0;

    foreach ($siparis_ids as $siparis_id) {
        $siparis_sonuc = $conn->query("SELECT s.toplam_fiyat, s.musteri_id FROM siparisler s WHERE s.siparis_id = $siparis_id");
        $siparis = $siparis_sonuc->fetch_assoc();
        $toplam_fiyat = $siparis['toplam_fiyat'];  // Siparişin toplam fiyatını alıyoruz
        $musteri_id = $siparis['musteri_id'];

        // Müşterinin cari hesabına toplam fiyatı ekliyoruz
        $update_query = "UPDATE musteriler SET musteri_cari = musteri_cari + $toplam_fiyat WHERE musteri_id = $musteri_id";
        $conn->query($update_query);  // Cari hesabı güncelliyoruz
    }

    $_SESSION['mesaj'] = "Fatura başarıyla yazdırıldı ve cari hesaba yansıtıldı.";
    header('Location: fatura_yazdir.php');
    exit;
}


// Siparişleri silme işlemi
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['sil'])) {
    if (!isset($_POST['siparis_id'])) {
        $_SESSION['mesaj'] = "Lütfen silmek istediğiniz siparişleri seçin.";
        header('Location: siparis.php');
        exit;
    }
    $silme_hata = false;
    $stmt = $conn->prepare("DELETE FROM siparisler WHERE siparis_id = ?");
    $stmt->bind_param("i", $siparis_id);
    foreach ($_POST['siparis_id'] as $siparis_id) {
        $stmt->execute();
        if ($stmt->affected_rows <= 0) {
            $silme_hata = true;
            break;
        }
    }
    $stmt->close();
    if (!$silme_hata) {
        $_SESSION['mesaj'] = "Seçilen siparişler başarıyla silindi.";
    } else {
        $_SESSION['mesaj'] = "Hata oluştu, seçilen siparişler silinemedi.";
    }
    header('Location: siparis.php');
    exit;
}

// Siparişleri veritabanından çekme
$siparisler_result = $conn->query("SELECT s.siparis_id, m.musteri_adi, u.urun_adi, s.miktar, s.toplam_fiyat 
    FROM siparisler s 
    INNER JOIN musteriler m ON s.musteri_id = m.musteri_id 
    INNER JOIN urunler u ON s.urun_id = u.id");

$conn->close();
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sipariş Ekle</title>
    <link rel="stylesheet" href="css/stil_siparis.css">
    <!-- Select2 CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Select2 JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
</head>
<body>
    <a href="ana_sayfa.php" class="header-button">Ana Sayfa</a>
    <h1>Sipariş Ekle</h1>
    <?php if (isset($_SESSION['mesaj'])) { echo "<p>{$_SESSION['mesaj']}</p>"; unset($_SESSION['mesaj']); } ?>

    <!-- Sipariş Ekleme Formu -->
    <form action="siparis.php" method="POST">
        <table class="musteri-table">
            <tr>
                <td><label for="musteri">Müşteri Seç:</label></td>
                <td>
                    <select name="musteri_id" id="musteri" required>
                        <option value="">Müşteri Seçiniz</option>
                        <?php
                        while ($musteri = $musteriler_result->fetch_assoc()) {
                            echo "<option value='{$musteri['musteri_id']}'>{$musteri['musteri_adi']}</option>";
                        }
                        ?>
                    </select>
                </td>
            </tr>
            <tr>
                <td colspan="2">
                    <table id="urunlerTable" class="urunler-table">
                        <tr>
                            <td><label for="urun">Ürün Seç:</label></td>
                            <td>
                                <!-- İlk satır için ürün seçenekleri -->
                                <select name="urun_id[]" id="urun" required>
                                    <option value="">Ürün Seçiniz</option>
                                    <?php echo $urunOptions; ?>
                                </select>
                            </td>
                            <td><label for="miktar">Miktar:</label></td>
                            <td><input type="number" name="miktar[]" min="1" required></td>
                            <td><button type="button" class="sil" onclick="removeRow(this)">Sil</button></td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr>
                <td colspan="2"><button type="button" class="urun-ekle" onclick="addRow()">Seçenek Ekle</button></td>
            </tr>
            <tr>
                <td colspan="2"><input type="submit" name="siparis_ekle" value="Sipariş Ekle"></td>
            </tr>
        </table>
    </form>

    <!-- Sipariş Tablosu -->
    <form action="siparis.php" method="POST">
        <table id="siparislerTable" class="siparisler-table">
            <tr>
                <th>Müşteri Adı</th>
                <th>Ürün Adı</th>
                <th>Miktar</th>
                <th>Toplam Fiyat</th>
                <th>Seç</th>
            </tr>
            <?php while ($siparis = $siparisler_result->fetch_assoc()) : ?>
            <tr>
                <td><?php echo $siparis['musteri_adi']; ?></td>
                <td><?php echo $siparis['urun_adi']; ?></td>
                <td><?php echo $siparis['miktar']; ?></td>
                <td><?php echo $siparis['toplam_fiyat']; ?></td>
                <td><input type="checkbox" name="siparis_id[]" value="<?php echo $siparis['siparis_id']; ?>"></td>
            </tr>
            <?php endwhile; ?>
            <tr>
                <td colspan="5">
                    <button type="submit" name="sil">Seçilenleri Sil</button>
                    <button type="submit" name="fatura_yazdir">Fatura Yazdır</button>
                </td>
            </tr>
        </table>
    </form>

    <script>
    // Global değişken olarak ürün seçeneklerini tanımlıyoruz
    var urunOptions = '<?php echo addslashes($urunOptions); ?>';

    $(document).ready(function() {
        $('#musteri').select2();
        $('#urun').select2();
    });

    function addRow() {
        var table = document.getElementById("urunlerTable");
        var row = table.insertRow();
        var cell1 = row.insertCell(0);
        var cell2 = row.insertCell(1);
        var cell3 = row.insertCell(2);
        var cell4 = row.insertCell(3);
        var cell5 = row.insertCell(4);

        cell1.innerHTML = '<label for="urun">Ürün Seç:</label>';
        cell2.innerHTML = '<select name="urun_id[]" class="urun-select" required><option value="">Ürün Seçiniz</option>' + urunOptions + '</select>';
        cell3.innerHTML = '<label for="miktar">Miktar:</label>';
        cell4.innerHTML = '<input type="number" name="miktar[]" min="1" required>';
        cell5.innerHTML = '<button type="button" class="sil" onclick="removeRow(this)">Sil</button>';

        // Yeni eklenen satırdaki Select2'yi başlatıyoruz
        $(row).find('select').select2();
    }

    function removeRow(button) {
        var row = button.parentNode.parentNode;
        row.parentNode.removeChild(row);
    }

    // Eğer "Tümünü Seç / Kaldır" gibi bir kontrol varsa (HTML'de görünmüyorsa kaldırabilirsiniz)
    document.getElementById('selectAll') && document.getElementById('selectAll').addEventListener('change', function() {
        var checkboxes = document.getElementsByName('siparis_id[]');
        for (var checkbox of checkboxes) {
            checkbox.checked = this.checked;
        }
    });
    </script>
</body>
</html>
