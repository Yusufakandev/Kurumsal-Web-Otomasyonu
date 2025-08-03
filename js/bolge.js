function printSelectedRegions() {
    let selectedRegions = document.querySelectorAll('input[name="bolge_sec"]:checked');
    if (selectedRegions.length === 0) {
        alert("Lütfen en az bir bölge seçin!");
        return;
    }

    let printContent = "";
    selectedRegions.forEach(region => {
        let regionId = region.value;
        let regionName = region.dataset.name;
        let regionElement = document.getElementById(regionId);

        if (regionElement) {
            printContent += "<h3>" + regionName + " Bölgesi</h3>";
            printContent += regionElement.innerHTML;
        }
    });

    let printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html>
        <head>
            <title>Yazdır</title>
            <style>
                body { font-family: Arial, sans-serif; font-size: 10px; }
                h3 { margin-bottom: 3px; }
                table { width: 100%; border-collapse: collapse; }
                th, td { border: 1px solid #000; padding: 2px; text-align: left; }
                th { background-color: #ddd; }
            </style>
        </head>
        <body>
            ${printContent}
        </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.print();
}

function goToHomepage() {
    window.location.href = "ana_sayfa.php"; // Anasayfanın dosya adını buraya yaz
}
