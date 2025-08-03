<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bölgeye Göre Müşteriler</title>
    <link rel="stylesheet" href="css/stil_bolge.css">

    <style>
        body {
            font-size: 14px;
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            padding: 20px;
        }
        h2 {
            font-size: 18px;
            text-align: center;
            color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            background-color: #fff;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            border-radius: 5px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #3498db;
            color: white;
        }
        .button-container {
            margin: 10px 0;
            text-align: center;
        }
        .button {
            font-size: 14px;
            padding: 8px 12px;
            margin: 5px;
            cursor: pointer;
            border: none;
            border-radius: 5px;
            color: white;
            transition: 0.3s;
        }
        .button:hover {
            opacity: 0.8;
        }
        .print-button {
            background-color: #2ecc71;
        }
        .home-button {
            background-color: #e74c3c;
        }
        .checkbox-container {
            text-align: center;
            margin-bottom: 10px;
        }
        .checkbox-container input {
            margin-right: 5px;
        }
    </style>

</head>
<body>

<h2>Müşteriler - Bölgelere Göre Liste</h2>

<div class="checkbox-container">
    <button class="button print-button" onclick="printSelectedRegions()">Seçili Bölgeleri Yazdır</button>
    <button class="button home-button" onclick="goToHomepage()">Anasayfa</button>
</div>

<?php
include('db/config.php');

$sql = "SELECT DISTINCT musteri_bolge FROM musteriler ORDER BY musteri_bolge";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $bolge = $row["musteri_bolge"];
        $bolgeId = "region-" . htmlspecialchars($bolge);

        echo "<div class='checkbox-container'>";
        echo "<input type='checkbox' name='bolge_sec' value='$bolgeId' data-name='" . htmlspecialchars($bolge) . "'> ";
        echo "<h3>" . htmlspecialchars($bolge) . " Bölgesi</h3>";
        echo "</div>";

        $sql_musteriler = "SELECT musteri_adi, musteri_cari FROM musteriler WHERE musteri_bolge = '$bolge' ORDER BY musteri_adi";
        $musteri_result = $conn->query($sql_musteriler);

        if ($musteri_result->num_rows > 0) {
            echo "<div class='print-area' id='$bolgeId'>
                    <table>
                        <tr>
                            <th>Müşteri Adı</th>
                            <th>Cari</th>
                        </tr>";

            while($musteri = $musteri_result->fetch_assoc()) {
    $cari = (float) $musteri["musteri_cari"]; // Artık doğrudan float olarak alıyoruz

    echo "<tr>
            <td>" . htmlspecialchars($musteri["musteri_adi"]) . "</td>
            <td>" . number_format($cari, 2, ',', '.') . " TL</td>
          </tr>";
}


            
            echo "</table>
                </div>";
        } else {
            echo "<p>Bu bölgede müşteri bulunmamaktadır.</p>";
        }
    }
} else {
    echo "<p>Hiçbir bölge bulunamadı.</p>";
}

$conn->close();
?>

<script src="js/bolge.js"></script> <!-- JavaScript dosyasını buradan dahil ettik -->

</body>
</html>
