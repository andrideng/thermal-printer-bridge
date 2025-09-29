# Web Test Interface - Thermal Printer Bridge

Halaman web ini menyediakan interface yang user-friendly untuk menguji bridge PHP thermal printer. Interface ini memungkinkan testing semua fitur bridge tanpa perlu menulis kode atau menggunakan command line.

## Fitur Interface

### 1. **Konfigurasi Bridge**
- **Bridge URL**: Konfigurasi URL bridge (default: http://localhost:8080)
- **Timeout**: Pengaturan timeout request dalam milliseconds
- **Test Koneksi**: Tombol untuk menguji koneksi ke bridge

### 2. **Panel Testing dengan Tab**

#### Tab Text
- **Konten Text**: Input area untuk teks yang akan dicetak
- **Alignment**: Pilihan perataan (Left, Center, Right)
- **Ukuran**: Pilihan ukuran teks (Small, Normal, Large, X-Large)

#### Tab Receipt
- **Header**: Input untuk header struk (nama toko, alamat, dll)
- **Items**: Dynamic form untuk menambah/menghapus item
  - Nama item
  - Quantity
  - Harga per item
- **Total**: Input total harga
- **Footer**: Input footer struk (ucapan terima kasih, dll)

#### Tab Barcode
- **Kode Barcode**: Input kode yang akan dijadikan barcode
- **Tipe Barcode**: Pilihan tipe (CODE128, CODE39, EAN13)

#### Tab Image
- **File Upload**: Upload gambar untuk dicetak
- **Preview**: Preview gambar yang akan dicetak

#### Tab Raw
- **Raw ESC/POS Data**: Input perintah ESC/POS mentah
- **Encoding**: Pilihan encoding (Plain Text, Base64)

### 3. **Status & Monitoring**
- **Connection Status**: Indikator status koneksi dengan bridge
- **Bridge Info**: Informasi detail tentang bridge
- **Last Response**: Response terakhir dari bridge
- **Statistics**: Statistik request (Total, Success, Failed, Success Rate)

### 4. **Activity Log**
- **Real-time Logging**: Log semua aktivitas dan request
- **Timestamp**: Setiap log entry memiliki timestamp
- **Color Coding**: 
  - ✅ Success (hijau)
  - ❌ Error (merah)
  - ℹ️ Info (biru)

### 5. **Quick Actions**
- **Run All Tests**: Menjalankan semua test secara otomatis
- **Clear Log**: Membersihkan activity log
- **Export Log**: Download log sebagai file text

## Cara Penggunaan

### 1. **Setup Awal**
1. Pastikan bridge PHP sudah berjalan di `http://localhost:8080`
2. Buka halaman web test di browser
3. Klik "Test Koneksi" untuk memastikan bridge dapat diakses

### 2. **Testing Text Printing**
1. Pilih tab "Text"
2. Masukkan teks yang ingin dicetak
3. Pilih alignment dan ukuran
4. Klik "Print Text"
5. Lihat response di panel Status & Monitoring

### 3. **Testing Receipt Printing**
1. Pilih tab "Receipt"
2. Isi header struk (nama toko, alamat)
3. Tambah item dengan tombol "+ Tambah Item"
4. Isi nama, quantity, dan harga untuk setiap item
5. Masukkan total harga
6. Isi footer struk
7. Klik "Print Receipt"

### 4. **Testing Barcode Printing**
1. Pilih tab "Barcode"
2. Masukkan kode barcode
3. Pilih tipe barcode
4. Klik "Print Barcode"

### 5. **Testing Image Printing**
1. Pilih tab "Image"
2. Upload file gambar (PNG, JPG, GIF, BMP)
3. Lihat preview gambar
4. Klik "Print Image"

### 6. **Testing Raw ESC/POS**
1. Pilih tab "Raw"
2. Masukkan perintah ESC/POS mentah
3. Pilih encoding (Plain Text atau Base64)
4. Klik "Print Raw"

### 7. **Monitoring dan Debugging**
- Pantau status koneksi di panel Status & Monitoring
- Lihat response terakhir untuk debugging
- Monitor statistik success rate
- Gunakan activity log untuk tracking semua aktivitas

## Fitur Responsif

Interface ini responsive dan dapat digunakan di:
- **Desktop**: Layout 2 kolom dengan semua fitur
- **Tablet**: Layout adaptif dengan grid yang menyesuaikan
- **Mobile**: Layout 1 kolom dengan semua fitur tetap accessible

## Troubleshooting

### 1. **Connection Failed**
- Pastikan bridge PHP berjalan di port 8080
- Cek URL bridge di konfigurasi
- Pastikan tidak ada firewall yang memblokir

### 2. **Request Timeout**
- Increase timeout value di konfigurasi
- Cek performa bridge server
- Pastikan printer tidak hang

### 3. **Print Failed**
- Cek log activity untuk detail error
- Pastikan format data sesuai dengan API
- Cek konfigurasi printer di bridge

### 4. **Interface Not Loading**
- Pastikan web server berjalan di port 8081
- Cek browser console untuk JavaScript errors
- Pastikan file HTML tidak corrupt

## Teknologi yang Digunakan

- **HTML5**: Struktur halaman
- **CSS3**: Styling dengan gradient dan animasi
- **JavaScript (Vanilla)**: Logika aplikasi dan AJAX calls
- **Fetch API**: HTTP requests ke bridge
- **CSS Grid & Flexbox**: Layout responsive
- **File API**: Upload dan preview gambar

## Keamanan

- **CORS**: Interface mengirim request dengan proper CORS headers
- **Input Validation**: Basic validation di client-side
- **Error Handling**: Comprehensive error handling untuk semua scenarios
- **Timeout Protection**: Request timeout untuk mencegah hanging

## Customization

### 1. **Styling**
Edit CSS variables di bagian `:root` untuk mengubah color scheme:

```css
:root {
    --primary-color: #3498db;
    --success-color: #27ae60;
    --warning-color: #f39c12;
    --danger-color: #e74c3c;
}
```

### 2. **Default Values**
Edit JavaScript untuk mengubah default values:

```javascript
// Default bridge URL
document.getElementById('bridgeUrl').value = 'http://your-bridge-url:8080';

// Default timeout
document.getElementById('timeout').value = '10000';
```

### 3. **Additional Features**
Tambah fitur baru dengan:
1. Menambah tab baru di HTML
2. Implementasi JavaScript function
3. Update CSS untuk styling

## Performance

- **Lightweight**: Total size < 100KB
- **Fast Loading**: Inline CSS dan JavaScript
- **Efficient**: Minimal DOM manipulation
- **Responsive**: Smooth animations dan transitions

## Browser Compatibility

- **Chrome**: 60+
- **Firefox**: 55+
- **Safari**: 12+
- **Edge**: 79+
- **Mobile Browsers**: iOS Safari 12+, Chrome Mobile 60+

## Deployment

### 1. **Static Hosting**
```bash
# Serve dengan Python
python3 -m http.server 8081

# Atau dengan Node.js
npx http-server -p 8081
```

### 2. **Web Server**
Deploy ke Apache/Nginx sebagai static files.

### 3. **Docker**
```dockerfile
FROM nginx:alpine
COPY . /usr/share/nginx/html
EXPOSE 80
```

## Changelog

### v1.0.0
- Initial release
- Support untuk semua tipe printing
- Real-time monitoring dan logging
- Responsive design
- Export/import functionality

## Support

Untuk pertanyaan dan dukungan:
- Lihat activity log untuk debugging
- Cek browser console untuk JavaScript errors
- Pastikan bridge PHP berjalan dengan benar
- Test koneksi secara manual dengan curl

## License

MIT License - sama dengan bridge PHP thermal printer.

