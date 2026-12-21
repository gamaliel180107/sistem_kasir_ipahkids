# Change Log

## QRIS Simulasi untuk demo

- Dalam mode demo, QRIS mengarahkan kamera HP ke halaman konfirmasi simulasi. Tunai dan Transfer Bank tetap tersedia.
- QR menampilkan nominal pesanan. Stok baru berkurang ketika konfirmasi berhasil, dan layar kasir langsung membuka struk.
- Nomor struk berawalan DEMO berfungsi sebagai nomor referensi simulasi dan dapat dilihat di laporan. Tidak ada pembayaran bank.
- Jalankan Start-QRIS-Demo.ps1 dari folder proyek. Laptop dan HP perlu berada di jaringan yang sama. Gunakan -Address untuk memilih IP laptop atau -Port untuk mengganti port.
- Mode demo memakai storage/qris-demo.sqlite. Saat pertama dijalankan, database lokal disalin jika tersedia.