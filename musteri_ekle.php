<?php
session_start();

// Veritabanı bağlantısı
include('db/config.php');

// Müşteri silme işlemi
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $musteri_id = mysqli_real_escape_string($conn, $_GET['id']);
    $sql = "DELETE FROM musteriler WHERE musteri_id = '$musteri_id'";
    if (mysqli_query($conn, $sql)) {
        $_SESSION['message'] = 'success'; // Başarılı silme durumu
    } else {
        $_SESSION['message'] = 'error'; // Hata durumu
    }
    header('Location: musteri_ekle.php'); // Sayfayı yenile ve mesajı göster
    exit();
}

// Müşteri düzenleme işlemi
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // Seçilen müşteriyi getir
    $getMusteriSql = "SELECT * FROM musteriler WHERE musteri_id = $id";
    $result = mysqli_query($conn, $getMusteriSql);
    $musteri = mysqli_fetch_assoc($result);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verileri güvenli hale getir
    $musteri_id = mysqli_real_escape_string($conn, $_POST['musteri_id']);
    $musteri_adi = mysqli_real_escape_string($conn, $_POST['musteri_adi']);
    $musteri_cari = mysqli_real_escape_string($conn, $_POST['musteri_cari']);
    $musteri_bolge = mysqli_real_escape_string($conn, $_POST['musteri_bolge']);

    // Ondalık ayracı virgülden noktaya çevir (örneğin, "450,50" => "450.50")
    $musteri_cari = str_replace(',', '.', $musteri_cari);

    // Yeni müşteri ekleme veya mevcut müşteriyi güncelleme
    if (empty($musteri_id)) {
        // Yeni müşteri ekleme işlemi
        $sql = "INSERT INTO musteriler (musteri_adi, musteri_cari, musteri_bolge) VALUES ('$musteri_adi', '$musteri_cari', '$musteri_bolge')";
    } else {
        // Müşteri güncelleme işlemi
        $sql = "UPDATE musteriler SET musteri_adi='$musteri_adi', musteri_cari='$musteri_cari', musteri_bolge='$musteri_bolge' WHERE musteri_id='$musteri_id'";
    }

    if (mysqli_query($conn, $sql)) {
        $_SESSION['message'] = 'success';
    } else {
        $_SESSION['message'] = 'error';
    }
    
    header('Location: musteri_ekle.php');
    exit();
}


// Müşterileri veritabanından al
$sql = "SELECT * FROM musteriler";
$result = mysqli_query($conn, $sql);
$musteriler = mysqli_fetch_all($result, MYSQLI_ASSOC);

?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Müşteri Ekle</title>
    <link rel="stylesheet" href="css/stil_musteriekle.css"> <!-- Stil dosyanızın yolu -->
</head>
<body>
    <div class="ana-sayfa-container"> <!-- Ana sayfa konteynerı -->
        <h2>Müşteri Ekle veya Düzenle</h2>
        <div class="musteri-ekle-container"> <!-- Müşteri ekleme konteynerı -->
            <?php
            // Session mesajını kontrol et ve göster
            if (isset($_SESSION['message'])) {
                if ($_SESSION['message'] == 'success') {
                    echo '<div class="success-message">İşlem başarıyla gerçekleştirildi!</div>';
                } elseif ($_SESSION['message'] == 'error') {
                    echo '<div class="error-message">İşlem sırasında bir hata oluştu. Lütfen tekrar deneyin.</div>';
                }
                unset($_SESSION['message']); // Mesajı temizle
            }
            ?>
            <form id="musteri-ekle-form" method="POST" action="musteri_ekle.php">
                <input type="hidden" name="musteri_id" value="<?php echo isset($musteri['musteri_id']) ? $musteri['musteri_id'] : ''; ?>">

                <label for="musteri_adi">Müşteri Adı:</label>
                <input type="text" id="musteri_adi" name="musteri_adi" value="<?php echo isset($musteri['musteri_adi']) ? $musteri['musteri_adi'] : ''; ?>" required>

                <label for="musteri_cari">Müşteri Cari:</label>
                <input type="text" id="musteri_cari" name="musteri_cari" value="<?php echo isset($musteri['musteri_cari']) ? $musteri['musteri_cari'] : ''; ?>">

                <label for="musteri_bolge">Müşteri Bölge:</label>
                <input type="text" id="musteri_bolge" name="musteri_bolge" value="<?php echo isset($musteri['musteri_bolge']) ? $musteri['musteri_bolge'] : ''; ?>">

                <button type="submit"><?php echo isset($musteri['musteri_id']) ? 'Müşteri Güncelle' : 'Müşteri Ekle'; ?></button>
            </form>
        </div>

        <!-- Müşteri Arama -->
        <div class="search-container">
            <label for="search">Müşteri Ara:</label>
            <input type="text" id="search" onkeyup="searchTable()" placeholder="Müşteri adını girin...">
        </div>

        <!-- Müşterilerin listelendiği tablo -->
        <div class="table-container">
            <h2>Müşteriler</h2>
            <table id="musteri-table">
                <thead>
                    <tr>
                        <th>Müşteri Adı</th>
                        <th>Müşteri Cari</th>
                        <th>Müşteri Bölge</th>
                        <th>İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($musteriler as $musteri): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($musteri['musteri_adi']); ?></td>
                            <td><?php echo htmlspecialchars($musteri['musteri_cari']); ?></td>
                            <td><?php echo htmlspecialchars($musteri['musteri_bolge']); ?></td>
                            <td>
                                <a href="?action=delete&id=<?php echo $musteri['musteri_id']; ?>" class="delete-link" onclick="return confirm('Bu müşteriyi silmek istediğinizden emin misiniz?')">Sil</a>
                                <a href="?action=edit&id=<?php echo $musteri['musteri_id']; ?>" class="edit-link">Düzenle</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Ana Sayfa Butonu -->
    <div class="anasayfa-buton">
        <a href="ana_sayfa.php">Ana Sayfa</a>
    </div>

    <script>
        // Tablo içinde arama yapma fonksiyonu
        function searchTable() {
            var input, filter, table, tr, td, i, txtValue;
            input = document.getElementById("search");
            filter = input.value.toUpperCase();
            table = document.getElementById("musteri-table");
            tr = table.getElementsByTagName("tr");

            for (i = 0; i < tr.length; i++) {
                td = tr[i].getElementsByTagName("td")[0]; // Müşteri adı sütunu için filtreleme
                if (td) {
                    txtValue = td.textContent || td.innerText;
                    if (txtValue.toUpperCase().indexOf(filter) > -1) {
                        tr[i].style.display = "";
                    } else {
                        tr[i].style.display = "none";
                    }
                }
            }
        }
    </script>
</body>
</html>
