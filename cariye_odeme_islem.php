<?php
// Veritabanı bağlantısı
include('db/config.php'); 

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $musteri_id = $_POST['musteri_id'];
    $tutar = $_POST['tutar'];
    $aciklama = $_POST['aciklama'];
    $islem_tarihi = $_POST['islem_tarihi'];

    // Müşterinin mevcut cari borcunu al
    $query = "SELECT musteri_cari FROM musteriler WHERE musteri_id = '$musteri_id'";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    $mevcut_cari = $row['musteri_cari'];

    // Ödeme olduğu için cari hesap borcu artar
    $yeni_cari = $mevcut_cari + $tutar;

    // Cari hesap güncelleme
    $update_query = "UPDATE musteriler SET musteri_cari = '$yeni_cari' WHERE musteri_id = '$musteri_id'";

    if (mysqli_query($conn, $update_query)) {
        // Cari hesap hareketini ekle
        $insert_query = "INSERT INTO cari_hesaplar (musteri_id, tutar, tip, aciklama, islem_tarihi) 
                         VALUES ('$musteri_id', '$tutar', 'ÇIKIŞ (-)', '$aciklama', '$islem_tarihi')";

        if (mysqli_query($conn, $insert_query)) {
            echo 'Ödeme başarıyla kaydedildi.';
        } else {
            echo 'Hata: ' . mysqli_error($conn);
        }
    } else {
        echo 'Hata: ' . mysqli_error($conn);
    }
}

mysqli_close($conn);

?>
