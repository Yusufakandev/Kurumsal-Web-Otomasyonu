function printInvoice() {
        var content = document.getElementById('extracContent').innerHTML;
        content = content.replace('<h3>Seçilen Müşterinin Ekstresi:</h3>', '');
        var printWindow = window.open('', '', 'height=800,width=1200');
        printWindow.document.write('<html><head><title>Ekstre Yazdır</title>');
        printWindow.document.write('<style> table {width: 100%; border-collapse: collapse;} th, td {padding: 8px; text-align: center; border: 1px solid #ddd;} </style>');
        printWindow.document.write('</head><body>');
        printWindow.document.write(content);
        printWindow.document.write('</body></html>'); // Eksik kapanış parantezi ve etiketleri ekledim
        printWindow.document.close(); // Yazma işlemi tamamlandıktan sonra dokümanı kapat
        printWindow.print(); // Yazdırma işlemini başlat
    }