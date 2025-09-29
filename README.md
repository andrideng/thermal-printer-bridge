# Bridge PHP untuk Thermal Printer

Bridge PHP ini memungkinkan cloud system untuk mencetak ke thermal printer lokal melalui HTTP API. Bridge ini menggunakan library `mike42/escpos-php` untuk komunikasi dengan thermal printer yang kompatibel dengan protokol ESC/POS.

## Fitur

- **Multi-format printing**: Mendukung cetak teks, receipt/struk, barcode, gambar, dan data mentah ESC/POS
- **Multiple printer connections**: Mendukung koneksi via file, Windows printer, dan network printer
- **CORS support**: Memungkinkan akses dari cloud system dengan konfigurasi CORS
- **Logging**: Mencatat semua aktivitas cetak untuk debugging
- **HTTP API**: Interface REST API yang mudah digunakan
- **Configuration management**: Konfigurasi fleksibel melalui file JSON

## Arsitektur

```
Cloud System  →  HTTP POST  →  Bridge PHP  →  Thermal Printer
     ↓                           ↓                ↓
  JSON Data              ESC/POS Commands    Physical Print
```

## Instalasi

### 1. Persyaratan Sistem

- PHP 7.4 atau lebih baru
- Composer
- Thermal printer yang kompatibel dengan ESC/POS
- Koneksi printer (USB, Network, atau Windows shared printer)

### 2. Instalasi Dependencies

```bash
# Clone atau download project
git clone <repository-url>
cd thermal-printer-bridge

# Install dependencies dengan Composer
composer install
```

### 3. Konfigurasi

Edit file `config.json` sesuai dengan setup printer Anda:

```json
{
    "printer_type": "file",
    "printer_path": "/dev/usb/lp0",
    "printer_name": "ThermalPrinter",
    "printer_ip": "192.168.1.100",
    "printer_port": 9100,
    "allowed_origins": ["*"],
    "log_enabled": true
}
```

#### Opsi Konfigurasi:

- **printer_type**: Tipe koneksi printer
  - `file`: Koneksi langsung ke device file (Linux/Unix)
  - `windows`: Windows shared printer
  - `network`: Network printer via TCP/IP

- **printer_path**: Path ke device file printer (untuk tipe `file`)
- **printer_name**: Nama printer Windows (untuk tipe `windows`)
- **printer_ip**: IP address printer (untuk tipe `network`)
- **printer_port**: Port printer (untuk tipe `network`, default: 9100)
- **allowed_origins**: Array domain yang diizinkan untuk CORS (gunakan `["*"]` untuk semua domain)
- **log_enabled**: Enable/disable logging aktivitas

### 4. Menjalankan Bridge

#### Opsi 1: HTTP Server Built-in

```bash
php server.php [host] [port]

# Contoh:
php server.php 0.0.0.0 8080
```

#### Opsi 2: Web Server (Apache/Nginx)

Deploy file `bridge.php` ke web server dan akses melalui HTTP.

## API Documentation

### Base URL

```
http://localhost:8080
```

### Endpoints

#### 1. Test Connection
```
GET /test
```

Response:
```json
{
    "success": true,
    "message": "Koneksi printer berhasil"
}
```

#### 2. Print Data
```
POST /
Content-Type: application/json
```

### Format Data

#### 1. Print Text

```json
{
    "type": "text",
    "content": "Hello World!",
    "alignment": "center",
    "size": "large"
}
```

**Parameters:**
- `content`: Teks yang akan dicetak
- `alignment`: Perataan teks (`left`, `center`, `right`)
- `size`: Ukuran teks (`small`, `normal`, `large`, `xlarge`)

#### 2. Print Receipt/Struk

```json
{
    "type": "receipt",
    "header": "TOKO ABC",
    "items": [
        {
            "name": "Item 1",
            "qty": 2,
            "price": 10000
        },
        {
            "name": "Item 2",
            "qty": 1,
            "price": 15000
        }
    ],
    "total": 35000,
    "footer": "Terima kasih!"
}
```

**Parameters:**
- `header`: Header struk (nama toko, dll)
- `items`: Array item dengan `name`, `qty`, dan `price`
- `total`: Total harga
- `footer`: Footer struk

#### 3. Print Barcode

```json
{
    "type": "barcode",
    "code": "1234567890",
    "barcode_type": "CODE128"
}
```

**Parameters:**
- `code`: Kode yang akan dijadikan barcode
- `barcode_type`: Tipe barcode (`CODE128`, `CODE39`, `EAN13`)

#### 4. Print Image

```json
{
    "type": "image",
    "data": "base64_encoded_image_data"
}
```

atau

```json
{
    "type": "image",
    "path": "/path/to/image.png"
}
```

**Parameters:**
- `data`: Data gambar dalam format base64
- `path`: Path ke file gambar lokal

#### 5. Print Raw ESC/POS

```json
{
    "type": "raw",
    "raw_data": "ESC/POS commands",
    "encoding": "base64"
}
```

**Parameters:**
- `raw_data`: Data mentah ESC/POS
- `encoding`: Encoding data (`base64` atau kosong untuk plain text)

### Response Format

#### Success Response:
```json
{
    "success": true,
    "message": "Data berhasil dicetak",
    "timestamp": "2025-09-06 12:00:00"
}
```

#### Error Response:
```json
{
    "success": false,
    "message": "Error message",
    "timestamp": "2025-09-06 12:00:00"
}
```

## Contoh Penggunaan

### 1. Menggunakan cURL

```bash
# Test connection
curl -X GET http://localhost:8080/test

# Print text
curl -X POST http://localhost:8080/ \
  -H "Content-Type: application/json" \
  -d '{
    "type": "text",
    "content": "Hello World!",
    "alignment": "center",
    "size": "large"
  }'

# Print receipt
curl -X POST http://localhost:8080/ \
  -H "Content-Type: application/json" \
  -d '{
    "type": "receipt",
    "header": "TOKO ABC",
    "items": [
      {"name": "Item 1", "qty": 2, "price": 10000},
      {"name": "Item 2", "qty": 1, "price": 15000}
    ],
    "total": 35000,
    "footer": "Terima kasih!"
  }'
```

### 2. Menggunakan JavaScript (dari Cloud System)

```javascript
async function printToThermalPrinter(data) {
    try {
        const response = await fetch('http://localhost:8080/', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            console.log('Print berhasil:', result.message);
        } else {
            console.error('Print gagal:', result.message);
        }
        
        return result;
    } catch (error) {
        console.error('Error:', error);
        return { success: false, message: error.message };
    }
}

// Contoh penggunaan
printToThermalPrinter({
    type: 'text',
    content: 'Hello from cloud system!',
    alignment: 'center',
    size: 'large'
});
```

### 3. Menggunakan PHP (dari Cloud System)

```php
function printToThermalPrinter($bridgeUrl, $data) {
    $ch = curl_init();
    
    curl_setopt($ch, CURLOPT_URL, $bridgeUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return [
        'http_code' => $httpCode,
        'response' => json_decode($response, true)
    ];
}

// Contoh penggunaan
$result = printToThermalPrinter('http://localhost:8080/', [
    'type' => 'receipt',
    'header' => 'TOKO ABC',
    'items' => [
        ['name' => 'Item 1', 'qty' => 2, 'price' => 10000],
        ['name' => 'Item 2', 'qty' => 1, 'price' => 15000]
    ],
    'total' => 35000,
    'footer' => 'Terima kasih!'
]);

if ($result['response']['success']) {
    echo "Print berhasil!";
} else {
    echo "Print gagal: " . $result['response']['message'];
}
```

## Testing

Gunakan script `example_client.php` untuk testing:

```bash
php example_client.php http://localhost:8080
```

Script ini akan menjalankan berbagai test case untuk memastikan bridge berfungsi dengan baik.

## Troubleshooting

### 1. Koneksi Printer Gagal

**Error**: `Cannot initialise FilePrintConnector`

**Solusi**:
- Pastikan path printer di `config.json` benar
- Pastikan user memiliki permission untuk akses device printer
- Untuk Linux: `sudo chmod 666 /dev/usb/lp0`
- Untuk testing, gunakan file dummy: `/tmp/printer_output.txt`

### 2. Permission Denied

**Error**: `Permission denied`

**Solusi**:
- Jalankan dengan sudo jika diperlukan
- Ubah ownership file: `sudo chown www-data:www-data /path/to/printer`
- Tambahkan user ke group printer: `sudo usermod -a -G lp username`

### 3. Network Printer Tidak Terhubung

**Error**: `Connection refused`

**Solusi**:
- Pastikan IP dan port printer benar
- Test koneksi: `telnet printer_ip 9100`
- Pastikan printer dalam jaringan yang sama
- Periksa firewall settings

### 4. Barcode Error

**Error**: `barcode content given to barcode is invalid`

**Solusi**:
- Pastikan format kode sesuai dengan tipe barcode
- Untuk CODE128, gunakan format yang valid
- Coba gunakan tipe barcode lain (CODE39, EAN13)

### 5. Image Printing Error

**Error**: `No suitable EscposImage implementation found`

**Solusi**:
- Install ekstensi PHP GD: `sudo apt install php-gd`
- Pastikan format gambar didukung (PNG, JPG, GIF)
- Periksa ukuran gambar (maksimal lebar 384px untuk thermal printer)

## Logging

Bridge akan mencatat semua aktivitas di file `bridge.log`. Format log:

```
[2025-09-06 12:00:00] Menerima request cetak: {"type":"text","content":"Hello"}
[2025-09-06 12:00:01] Cetak berhasil untuk tipe: text
```

Untuk disable logging, set `log_enabled: false` di `config.json`.

## Security Considerations

1. **CORS Configuration**: Batasi `allowed_origins` hanya untuk domain yang dipercaya
2. **Network Access**: Jalankan bridge di network internal, jangan expose ke internet
3. **Authentication**: Tambahkan authentication jika diperlukan
4. **Input Validation**: Bridge sudah melakukan validasi dasar, tapi tambahkan validasi di cloud system
5. **File Permissions**: Pastikan file konfigurasi dan log tidak dapat diakses publik

## Deployment Production

### 1. Menggunakan Systemd (Linux)

Buat file service `/etc/systemd/system/thermal-bridge.service`:

```ini
[Unit]
Description=Thermal Printer Bridge
After=network.target

[Service]
Type=simple
User=www-data
WorkingDirectory=/path/to/thermal-printer-bridge
ExecStart=/usr/bin/php server.php 0.0.0.0 8080
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

Enable dan start service:

```bash
sudo systemctl enable thermal-bridge
sudo systemctl start thermal-bridge
```

### 2. Menggunakan Apache/Nginx

Deploy `bridge.php` ke web server dan konfigurasi virtual host.

### 3. Menggunakan Docker

Buat `Dockerfile`:

```dockerfile
FROM php:8.1-cli

RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install gd

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . .
RUN composer install --no-dev --optimize-autoloader

EXPOSE 8080
CMD ["php", "server.php", "0.0.0.0", "8080"]
```

## Kontribusi

1. Fork repository
2. Buat feature branch
3. Commit changes
4. Push ke branch
5. Buat Pull Request

## Lisensi

MIT License - lihat file LICENSE untuk detail.

## Support

Untuk pertanyaan dan dukungan:
- Buat issue di repository
- Email: support@example.com
- Dokumentasi: https://github.com/example/thermal-printer-bridge

## Changelog

### v1.0.0
- Initial release
- Support untuk text, receipt, barcode, image, dan raw printing
- HTTP server built-in
- CORS support
- Logging system
- Multiple printer connection types

