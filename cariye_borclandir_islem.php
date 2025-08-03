<?php
include('db/config.php'); // Veritabanı bağlantısı

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $musteri_id = intval($_POST['musteri_id']);
    $borc_tutar = floatval($_POST['borc_tutar']);
    $borc_aciklama = $_POST['borc_aciklama'];
    $borc_tarih = date("Y-m-d H:i:s"); // Geçerli tarih ve saat

    
    // Borçlandırma işlemi (musteri_cari'yi arttırma)
    $query = "UPDATE musteriler SET musteri_cari = musteri_cari + ? WHERE musteri_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "di", $borc_tutar, $musteri_id);

    if (mysqli_stmt_execute($stmt)) {
        // İşlemi cari_hareketler tablosuna ekleyelim
        $insert_query = "INSERT INTO cari_hareketler (musteri_id, tutar, islem_tipi, aciklama, tarih) VALUES (?, ?, 'borc', ?, ?)";
        $stmt2 = mysqli_prepare($conn, $insert_query);
        mysqli_stmt_bind_param($stmt2, "idss", $musteri_id, $borc_tutar, $borc_aciklama, $borc_tarih);

        if (mysqli_stmt_execute($stmt2)) {
            echo json_encode(["status" => "success", "message" => "Cari borçlandırma işlemi başarıyla gerçekleşti."]);
        } else {
            echo json_encode(["status" => "error", "message" => "Cari hareket ekleme hatası: " . mysqli_error($conn)]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Cari güncelleme hatası: " . mysqli_error($conn)]);
    }

    mysqli_stmt_close($stmt);
    mysqli_stmt_close($stmt2);
}
?>
