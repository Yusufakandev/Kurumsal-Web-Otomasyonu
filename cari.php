

<?php
include('db/config.php'); // Veritabanı bağlantısı

// Müşterileri sorgulama
$query = "SELECT * FROM musteriler";
$result = mysqli_query($conn, $query);


?>


<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cari İşlemleri</title>
  <link rel="stylesheet" href="css/stil_cari.css">
</head>
<body>
  <!-- Kasa Butonu -->
  <button id="anasayfa-button" onclick="window.location.href='ana_sayfa.php';">Anasayfa</button>

  <h1>Cari İşlemleri</h1>
  
  <!-- Cari Alacaklandırma Formu -->
  <div id="cari-alacaklandir" style="display: none;">
    <h2>Alacaklandır</h2>
    <form id="alacaklandir-form">
      <label for="alacak-tutar">Alacak Tutarı:</label>
      <input type="text" id="alacak-tutar" name="alacak_tutar" pattern="^\d+(,\d{1,2})?$" title="Örneğin: 450,50" required>

      <label for="alacak-tarih">Tarih:</label>
      <input type="date" id="alacak-tarih" name="alacak_tarih" value="<?php echo date('Y-m-d'); ?>">

      <label for="alacak-aciklama">Açıklama:</label>
      <input type="text" id="alacak-aciklama" name="alacak_aciklama">

      <button type="submit">Onayla</button>
      <button type="button" onclick="closeAlacaklandirForm()">Kapat</button>
    </form>
  </div>

  <div id="cari-borclandir" style="display: none;">
    <h2>Borçlandır</h2>
    <form id="borclandir-form">
        <label for="borc-tutar">Borç Tutarı:</label>
        <input type="text" id="borc-tutar" name="borc_tutar" pattern="^\d+(,\d{1,2})?$" title="Örneğin: 450,50" required>

        <label for="borc-tarih">Tarih:</label>
        <input type="date" id="borc-tarih" name="borc_tarih" value="<?php echo date('Y-m-d'); ?>">

        <label for="borc-aciklama">Açıklama:</label>
        <input type="text" id="borc-aciklama" name="borc_aciklama">

        <button type="submit">Onayla</button>
        <button type="button" onclick="closeBorclandirForm()">Kapat</button>
    </form>
</div>

  <!-- Cariden Tahsilat Yap Formu -->
  <div id="cariden-tahsilat" style="display: none;">
    <h2>Tahsilat Yap</h2>
    <form id="tahsilat-form">
      <label for="tahsilat-tutar">Tutar:</label>
      <input type="text" id="tahsilat-tutar" name="tutar" pattern="^\d+(,\d{1,2})?$" title="Örneğin: 450,50" required>

      <label for="islem_tipi">İşlem Şekli:</label>
      <select id="islem_tipi" name="islem_tipi" required>
        <option value="nakit" selected>Nakit</option>
        <option value="pos">Pos</option>
        <option value="acik_hesap">Açık Hesap</option>
      </select>

      <label for="tahsilat-aciklama">Açıklama:</label>
      <input type="text" id="tahsilat-aciklama" name="aciklama">

      <label for="tahsilat-tarih">Tarih:</label>
      <input type="date" id="tahsilat-tarih" name="islem_tarihi" value="<?php echo date('Y-m-d'); ?>">

      <button type="submit">Onayla</button>
      <button type="button" onclick="closeTahsilatForm()">Kapat</button>
    </form>
  </div>

  <!-- Cariye Ödeme Yap Formu -->
  <div id="cariye-odeme" style="display: none;">
    <h2>Ödeme Yap</h2>
    <form id="odeme-form">
      <label for="odeme-tutar">Tutar:</label>
      <input type="text" id="odeme-tutar" name="tutar" pattern="^\d+(,\d{1,2})?$" title="Örneğin: 450,50" required>

      <label for="islem_tipi">İşlem Şekli:</label>
      <select id="islem_tipi" name="islem_tipi" required>
        <option value="nakit" selected>Nakit</option>
        <option value="pos">Pos</option>
        <option value="acik_hesap">Açık Hesap</option>
      </select>
      <label for="odeme-aciklama">Açıklama:</label>
      <input type="text" id="odeme-aciklama" name="aciklama">

      <label for="odeme-tarih">Tarih:</label>
      <input type="date" id="odeme-tarih" name="islem_tarihi" value="<?php echo date('Y-m-d'); ?>">

      <button type="submit">Onayla</button>
      <button type="button" onclick="closeOdemeForm()">Kapat</button>
    </form>
  </div>

  <!-- Arama Kutusu -->
  <input type="text" id="search" placeholder="Müşteri Ara..." onkeyup="searchCustomer()">

  <!-- Müşteri Listesi Tablosu -->
  <table id="customers">
    <thead>
      <tr>
        <th>Müşteri Adı</th>
        <th>Müşteri Cari</th>
        <th>İşlemler</th>
      </tr>
    </thead>
    <tbody id="customer-list">
      <?php while($row = mysqli_fetch_assoc($result)): ?>
        <?php
          $cari = $row['musteri_cari'];
          $cari_class = ($cari < 0) ? "cari-negatif" : (($cari > 0) ? "cari-pozitif" : "cari-nötr");
        ?>
        <tr id="musteri-<?php echo $row['musteri_id']; ?>">
          <td><?php echo $row['musteri_adi']; ?></td>
          <td class="<?php echo $cari_class; ?>"><?php echo $row['musteri_cari']; ?>₺</td>
          <td>
            <button onclick="caridenTahsilatYap(<?php echo $row['musteri_id']; ?>)">Tahsilat Yap</button>
            <button onclick="cariyeOdemeYap(<?php echo $row['musteri_id']; ?>)">Ödeme Yap</button>
            <button onclick="cariyiAlacaklandir(<?php echo $row['musteri_id']; ?>)">Alacaklandır(-)</button>
            <button onclick="cariyiBorclandir(<?php echo $row['musteri_id']; ?>)">Borçlandır(+)</button>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>

  <!-- Başarı veya Hata Mesajı Alanı -->
  <div id="responseMessage"></div>

  <script>
    // Tüm formları kapatan fonksiyon
    function hideAllForms() {
      document.getElementById('cariden-tahsilat').style.display = 'none';
      document.getElementById('cariye-odeme').style.display = 'none';
      document.getElementById('cari-alacaklandir').style.display = 'none';
      document.getElementById('cari-borclandir').style.display = 'none';
    }

    // Form kapatma fonksiyonları
    function closeTahsilatForm() {
      document.getElementById('cariden-tahsilat').style.display = 'none';
    }
    function closeOdemeForm() {
      document.getElementById('cariye-odeme').style.display = 'none';
    }
    function closeAlacaklandirForm() {
      document.getElementById('cari-alacaklandir').style.display = 'none';
    }
    function closeBorclandirForm() {
      document.getElementById('cari-borclandir').style.display = 'none';
    }

    // Müşteri Arama İşlevi
    function searchCustomer() {
      var input, filter, table, tr, td, i, txtValue;
      input = document.getElementById("search");
      filter = input.value.toUpperCase();
      table = document.getElementById("customers");
      tr = table.getElementsByTagName("tr");
      for (i = 0; i < tr.length; i++) {
        td = tr[i].getElementsByTagName("td")[0];
        if (td) {
          txtValue = td.textContent || td.innerText;
          tr[i].style.display = txtValue.toUpperCase().indexOf(filter) > -1 ? "" : "none";
        }
      }
    }

    // Müşteri Seçimi (satır vurgulama)
    function selectCustomer(musteri_id) {
      var rows = document.querySelectorAll("#customers tbody tr");
      rows.forEach(function(row) {
        row.classList.remove("selected");
      });
      var selectedRow = document.getElementById("musteri-" + musteri_id);
      selectedRow.classList.add("selected");
    }

    // Cariden Tahsilat Yap
    function caridenTahsilatYap(musteri_id) {
      hideAllForms();
      document.getElementById('cariden-tahsilat').style.display = 'block';
      document.getElementById('tahsilat-form').onsubmit = function(e) {
        e.preventDefault();
        var tutarInput = document.getElementById('tahsilat-tutar').value;
        var tutar = tutarInput.replace(',', '.'); // Virgülü noktaya çeviriyoruz
        var islem_tipi = "cariden_tahsilat";
        var aciklama = document.getElementById('tahsilat-aciklama').value;
        var islem_tarihi = document.getElementById('tahsilat-tarih').value;
        if (tutar) {
          var xhr = new XMLHttpRequest();
          xhr.open('POST', 'cariden_tahsilat_islem.php', true);
          xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
          xhr.onload = function() {
            if (xhr.status === 200) {
              document.getElementById('responseMessage').innerHTML = "Tahsilat başarıyla yapıldı!";
              document.getElementById('responseMessage').style.color = 'green';
              setTimeout(function() {
                document.getElementById('responseMessage').innerHTML = '';
              }, 3000);
              location.reload();
            }
          };
          xhr.send('musteri_id=' + musteri_id + '&tutar=' + tutar + '&islem_tipi=' + islem_tipi + '&aciklama=' + aciklama + '&islem_tarihi=' + islem_tarihi);
        } else {
          alert('Lütfen bir tutar girin.');
        }
      };
    }

    // Cariye Ödeme Yap
    function cariyeOdemeYap(musteri_id) {
      hideAllForms();
      document.getElementById('cariye-odeme').style.display = 'block';
      document.getElementById('odeme-form').onsubmit = function(e) {
        e.preventDefault();
        var tutarInput = document.getElementById('odeme-tutar').value;
        var tutar = tutarInput.replace(',', '.');
        var islem_tipi = "cariye_odeme";
        var aciklama = document.getElementById('odeme-aciklama').value;
        var islem_tarihi = document.getElementById('odeme-tarih').value;
        if (tutar) {
          var xhr = new XMLHttpRequest();
          xhr.open('POST', 'cariye_odeme_islem.php', true);
          xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
          xhr.onload = function() {
            if (xhr.status === 200) {
              document.getElementById('responseMessage').innerHTML = "Ödeme başarıyla yapıldı!";
              document.getElementById('responseMessage').style.color = 'green';
              setTimeout(function() {
                document.getElementById('responseMessage').innerHTML = '';
              }, 3000);
              location.reload();
            }
          };
          xhr.send('musteri_id=' + musteri_id + '&tutar=' + tutar + '&islem_tipi=' + islem_tipi + '&aciklama=' + aciklama + '&islem_tarihi=' + islem_tarihi);
        } else {
          alert('Lütfen bir tutar girin.');
        }
      };
    }

function updateCustomerBalance(musteri_id, tutar) {
    var customerRow = document.getElementById('musteri-' + musteri_id);
    var balanceCell = customerRow.querySelector('td:nth-child(2)'); // İkinci sütun
    var currentBalance = parseFloat(balanceCell.innerText.replace('₺', '').trim());

    // Tutarı ekle veya çıkar
    var updatedBalance = currentBalance - parseFloat(tutar); // Bakiyeyi azalt

    // Yeni bakiyeyi hücrede güncelle
    balanceCell.innerText = '₺ ' + updatedBalance.toFixed(2); // Yeni bakiyeyi formatla
}

function cariyiAlacaklandir(musteri_id) {
    hideAllForms();
    document.getElementById('cari-alacaklandir').style.display = 'block';
    document.getElementById('alacaklandir-form').onsubmit = function(e) {
        e.preventDefault();
        var tutarInput = document.getElementById('alacak-tutar').value;
        var alacak_tutar = tutarInput.replace(',', '.');
        var alacak_tarih = document.getElementById('alacak-tarih').value;
        var alacak_aciklama = document.getElementById('alacak-aciklama').value;

        if (alacak_tutar) {
            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'cariye_alacaklandir_islem.php', true); 
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onload = function() {
                if (xhr.status === 200) {
                    try {
                        var response = JSON.parse(xhr.responseText);
                        if (response.status === "success") {
                            alert('İşlem başarılı');
                            updateCustomerBalance(musteri_id, alacak_tutar); // Bakiyeyi düşür
                        } else {
                            alert(response.message);
                        }
                    } catch (error) {
                        console.error('JSON parse hatası:', error);
                        alert('Beklenmeyen bir hata oluştu. Yanıt formatı hatalı.');
                    }
                } else {
                    alert('İşlem başarısız');
                }
            };
            xhr.send('musteri_id=' + musteri_id + '&alacak_tutar=' + alacak_tutar + '&alacak_tarih=' + alacak_tarih + '&alacak_aciklama=' + alacak_aciklama);
        } else {
            alert('Lütfen bir tutar girin.');
        }
    };
}

function cariyiBorclandir(musteri_id) {
    hideAllForms();
    document.getElementById('cari-borclandir').style.display = 'block';
    document.getElementById('borclandir-form').onsubmit = function(e) {
        e.preventDefault();
        var tutarInput = document.getElementById('borc-tutar').value;
        var borc_tutar = tutarInput.replace(',', '.');

        if (borc_tutar) {
            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'cariye_borclandir_islem.php', true); 
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onload = function() {
                if (xhr.status === 200) {
                    var response = JSON.parse(xhr.responseText);
                    if (response.status === "success") {
                        alert(response.message);
                        updateCustomerBalance(musteri_id, -borc_tutar); // Borçlandırıldığında bakiyeyi arttır
                    } else {
                        alert(response.message);
                    }
                }
            };
            xhr.send('musteri_id=' + musteri_id + '&borc_tutar=' + borc_tutar);
        } else {
            alert('Lütfen bir tutar girin.');
        }
    };
}


  </script>
</body>
</html>
