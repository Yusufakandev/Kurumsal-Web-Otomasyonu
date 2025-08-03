<?php
// Veritabanı bağlantısı
include('db/config.php'); 

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Form verilerini al
    $musteri_id = mysqli_real_escape_string($conn, $_POST['musteri_id']);
    $tutar = mysqli_real_escape_string($conn, $_POST['tutar']);
    $aciklama = mysqli_real_escape_string($conn, $_POST['aciklama']);
    $islem_tarihi = mysqli_real_escape_string($conn, $_POST['islem_tarihi']);

    // Müşterinin mevcut cari borcunu al
    $query = "SELECT musteri_cari FROM musteriler WHERE musteri_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'i', $musteri_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $mevcut_cari);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

    // Tahsilat olduğu için cariye ekleme yapılır (borç azalır)
    $yeni_cari = $mevcut_cari - $tutar;

    // Cari hesap güncelleme
    $update_query = "UPDATE musteriler SET musteri_cari = ? WHERE musteri_id = ?";
    $stmt = mysqli_prepare($conn, $update_query);
    mysqli_stmt_bind_param($stmt, 'di', $yeni_cari, $musteri_id);
    
    if (mysqli_stmt_execute($stmt)) {
        // Cari hesap hareketini ekle
        $insert_query = "INSERT INTO cari_hesaplar (musteri_id, tutar, tip, aciklama, islem_tarihi) 
                         VALUES (?, ?, 'GİRİŞ (+)', ?, ?)";
        $stmt = mysqli_prepare($conn, $insert_query);
        mysqli_stmt_bind_param($stmt, 'idss', $musteri_id, $tutar, $aciklama, $islem_tarihi);
        
        if (mysqli_stmt_execute($stmt)) {
            echo 'Tahsilat başarıyla kaydedildi.';
        } else {
            echo 'Hata: ' . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    } else {
        echo 'Hata: ' . mysqli_error($conn);
    }
}

mysqli_close($conn);
?>
