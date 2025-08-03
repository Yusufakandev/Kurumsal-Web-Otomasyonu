<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ürün Ekle</title>
    <link rel="stylesheet" href="css/stil_urunekle.css"> <!-- Stil dosyanızın yolu -->
</head>
<body>
    <div class="ana-sayfa-container"> <!-- Ana sayfa konteynerı -->
        <h2>Ürün Ekle</h2>

        <!-- Ürün ekleme formu -->
        <div class="urun-ekle-container">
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

            // POST verilerini al ve ürün ekle
            if ($_SERVER['REQUEST_METHOD'] == 'POST') {
                // Verileri güvenli hale getir
                $urun_adi = mysqli_real_escape_string($conn, $_POST['urun_adi']);
                $urun_fiyat = floatval($_POST['urun_fiyat']);
                $urun_stok = intval($_POST['urun_stok']); // Güncelleme: urun_miktar -> urun_stok

                if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
                    // Ürünü güncelleme işlemi
                    $id = $_GET['id'];
                    $updateSql = "UPDATE urunler SET urun_adi='$urun_adi', urun_fiyat=$urun_fiyat, urun_stok=$urun_stok WHERE id=$id";

                    if (mysqli_query($conn, $updateSql)) {
                        $_SESSION['message'] = 'update_success'; // Başarılı güncelleme durumu
                    } else {
                        $_SESSION['message'] = 'update_error'; // Hata durumu
                    }

                    header('Location: urun_ekle.php'); // Sayfayı yenile ve mesajı göster
                    exit();
                } else {
                    // Yeni ürün ekleme işlemi
                    $sql = "INSERT INTO urunler (urun_adi, urun_fiyat, urun_stok) 
                            VALUES ('$urun_adi', $urun_fiyat, $urun_stok)";

                    if (mysqli_query($conn, $sql)) {
                        $_SESSION['message'] = 'success'; // Başarılı ekleme durumu
                    } else {
                        $_SESSION['message'] = 'error'; // Hata durumu
                    }

                    header('Location: urun_ekle.php'); // Sayfayı yenile ve mesajı göster
                    exit();
                }
            }

            // Ürünleri veritabanından al
            if (isset($_GET['search'])) {
                $search = mysqli_real_escape_string($conn, $_GET['search']);
                $sql = "SELECT * FROM urunler WHERE urun_adi LIKE '%$search%'";
            } else {
                $sql = "SELECT * FROM urunler";
            }

            $result = mysqli_query($conn, $sql);
            $urunler = mysqli_fetch_all($result, MYSQLI_ASSOC);

            // Veritabanından gelen ürünlerin silme işlemi
            if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
                $id = $_GET['id'];

                // Ürünü silme işlemi
                $deleteSql = "DELETE FROM urunler WHERE id = $id";
                if (mysqli_query($conn, $deleteSql)) {
                    $_SESSION['message'] = 'delete_success'; // Başarılı silme durumu
                    header('Location: urun_ekle.php'); // Sayfayı yenile ve mesajı göster
                    exit();
                } else {
                    $_SESSION['message'] = 'delete_error'; // Hata durumu
                    header('Location: urun_ekle.php'); // Sayfayı yenile ve mesajı göster
                    exit();
                }
            }

            // Ürünü düzenleme işlemi
            if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
                $id = $_GET['id'];

                // Seçilen ürünü getir
                $getUrunSql = "SELECT * FROM urunler WHERE id = $id";
                $result = mysqli_query($conn, $getUrunSql);
                $urun = mysqli_fetch_assoc($result);
            }
            ?>
            <form id="urun-ekle-form" method="POST" action="<?php echo isset($urun) ? 'urun_ekle.php?action=edit&id='.$urun['id'] : 'urun_ekle.php'; ?>">
                <label for="urun_adi">Ürün Adı:</label>
                <input type="text" id="urun_adi" name="urun_adi" value="<?php echo isset($urun) ? htmlspecialchars($urun['urun_adi']) : ''; ?>" required>

                <label for="urun_fiyat">Ürün Fiyatı (₺):</label>
                <input type="number" id="urun_fiyat" name="urun_fiyat" step="0.01" value="<?php echo isset($urun) ? $urun['urun_fiyat'] : ''; ?>" required>

                <label for="urun_stok">Ürün Stok:</label> <!-- Güncelleme: urun_miktar -> urun_stok -->
                <input type="number" id="urun_stok" name="urun_stok" value="<?php echo isset($urun) ? $urun['urun_stok'] : ''; ?>" required>

                <button type="submit"><?php echo isset($urun) ? 'Ürünü Güncelle' : 'Ürün Ekle'; ?></button>
            </form>
        </div>

        <!-- Ürün Arama Kutusu -->
        <div class="search-container">
            <label for="search">Ürün Ara:</label>
            <input type="text" id="search" onkeyup="searchTable()" placeholder="Ürün adını girin...">
        </div>
        <script>
            // Tablo içinde arama yapma fonksiyonu
            function searchTable() {
                var input, filter, table, tr, td, i, txtValue;
                input = document.getElementById("search");
                filter = input.value.toUpperCase();
                table = document.getElementsByTagName("table")[0];
                tr = table.getElementsByTagName("tr");

                // Tablodaki her satırı dön
                for (i = 0; i < tr.length; i++) {
                    td = tr[i].getElementsByTagName("td")[0]; // Ürün adı sütunu için filtreleme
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

        <!-- Ürünlerin listelendiği tablo -->
        <div class="table-container">
            <h2>Ürünler</h2>
            <table>
                <thead>
                    <tr>
                        <th>Ürün Adı</th>
                        <th>Fiyat (₺)</th>
                        <th>Stok</th> <!-- Güncelleme: Miktar -> Stok -->
                        <th>İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($urunler as $urun): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($urun['urun_adi']); ?></td>
                            <td><?php echo number_format($urun['urun_fiyat'], 2); ?></td>
                            <td><?php echo $urun['urun_stok']; ?></td> <!-- Güncelleme: urun_miktar -> urun_stok -->
                            <td>
                                <a href="?action=delete&id=<?php echo $urun['id']; ?>" class="delete-link">Sil</a>
                                <a href="?action=edit&id=<?php echo $urun['id']; ?>" class="edit-link">Düzenle</a>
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
</body>
</html>
