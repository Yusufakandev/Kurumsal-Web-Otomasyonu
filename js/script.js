function navigateTo(page) {
    window.location.href = page;
}
function addRow() {
    var table = document.getElementById("urunlerTable");
    var row = table.insertRow();
    var cell1 = row.insertCell(0);
    var cell2 = row.insertCell(1);
    var cell3 = row.insertCell(2);
    var cell4 = row.insertCell(3);
    var cell5 = row.insertCell(4);

    cell1.innerHTML = '<label for="urun">Ürün Seç:</label>';
    cell2.innerHTML = '<select name="urun_id[]" required><option value="">Ürün Seçiniz</option>' + document.getElementById("urun").innerHTML + '</select>';
    cell3.innerHTML = '<label for="miktar">Miktar:</label>';
    cell4.innerHTML = '<input type="number" name="miktar[]" min="1" required>';
    cell5.innerHTML = '<button type="button" class="sil" onclick="removeRow(this)">Sil</button>';
}

function removeRow(button) {
    var row = button.parentNode.parentNode;
    row.parentNode.removeChild(row);
}

// Tümünü Seç / Kaldır
document.getElementById('selectAll').addEventListener('change', function() {
    var checkboxes = document.getElementsByName('siparis_id[]');
    for (var checkbox of checkboxes) {
        checkbox.checked = this.checked;
    }
});