# API Documentation - Bridge PHP Thermal Printer

Dokumentasi lengkap API untuk bridge PHP thermal printer yang memungkinkan cloud system mencetak ke thermal printer lokal.

## Base Information

- **Base URL**: `http://localhost:8080`
- **Protocol**: HTTP/HTTPS
- **Content-Type**: `application/json`
- **Method**: POST (untuk print), GET (untuk test)
- **CORS**: Configurable via config.json

## Authentication

Saat ini bridge tidak menggunakan authentication. Untuk production, disarankan untuk:
- Menggunakan network internal
- Konfigurasi CORS yang ketat
- Implementasi API key (custom development)

## Endpoints

### 1. Health Check / Test Connection

Test koneksi ke printer dan status bridge.

```
GET /test
```

#### Response

**Success (200)**:
```json
{
    "success": true,
    "message": "Koneksi printer berhasil"
}
```

**Error (500)**:
```json
{
    "success": false,
    "message": "Koneksi gagal: [error_message]"
}
```

#### Example

```bash
curl -X GET http://localhost:8080/test
```

### 2. Print Data

Endpoint utama untuk mengirim data cetak ke thermal printer.

```
POST /
Content-Type: application/json
```

#### Request Body

Request body berupa JSON dengan struktur yang berbeda tergantung tipe data yang akan dicetak.

## Data Types

### 1. Text Printing

Mencetak teks sederhana dengan formatting dasar.

#### Request Format

```json
{
    "type": "text",
    "content": "string",
    "alignment": "left|center|right",
    "size": "small|normal|large|xlarge"
}
```

#### Parameters

| Parameter | Type | Required | Default | Description |
|-----------|------|----------|---------|-------------|
| type | string | Yes | - | Harus "text" |
| content | string | Yes | - | Teks yang akan dicetak |
| alignment | string | No | "left" | Perataan teks |
| size | string | No | "normal" | Ukuran teks |

#### Example

```json
{
    "type": "text",
    "content": "Selamat datang di toko kami!\nTerima kasih atas kunjungan Anda.",
    "alignment": "center",
    "size": "large"
}
```

```bash
curl -X POST http://localhost:8080/ \
  -H "Content-Type: application/json" \
  -d '{
    "type": "text",
    "content": "Hello World!",
    "alignment": "center",
    "size": "large"
  }'
```

### 2. Receipt Printing

Mencetak struk/receipt dengan format yang terstruktur.

#### Request Format

```json
{
    "type": "receipt",
    "header": "string",
    "items": [
        {
            "name": "string",
            "qty": number,
            "price": number
        }
    ],
    "total": number,
    "footer": "string"
}
```

#### Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| type | string | Yes | Harus "receipt" |
| header | string | No | Header struk (nama toko, alamat, dll) |
| items | array | No | Array item yang dibeli |
| items[].name | string | Yes | Nama item |
| items[].qty | number | Yes | Jumlah item |
| items[].price | number | Yes | Harga per item |
| total | number | No | Total harga |
| footer | string | No | Footer struk (ucapan terima kasih, dll) |

#### Example

```json
{
    "type": "receipt",
    "header": "TOKO MAJU JAYA\nJl. Sudirman No. 123\nTelp: 021-1234567",
    "items": [
        {
            "name": "Nasi Goreng",
            "qty": 2,
            "price": 15000
        },
        {
            "name": "Es Teh Manis",
            "qty": 2,
            "price": 5000
        },
        {
            "name": "Kerupuk",
            "qty": 1,
            "price": 2000
        }
    ],
    "total": 42000,
    "footer": "Terima kasih atas kunjungan Anda!\nSampai jumpa lagi"
}
```

```bash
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

### 3. Barcode Printing

Mencetak barcode dengan berbagai format.

#### Request Format

```json
{
    "type": "barcode",
    "code": "string",
    "barcode_type": "CODE128|CODE39|EAN13"
}
```

#### Parameters

| Parameter | Type | Required | Default | Description |
|-----------|------|----------|---------|-------------|
| type | string | Yes | - | Harus "barcode" |
| code | string | Yes | - | Kode yang akan dijadikan barcode |
| barcode_type | string | No | "CODE128" | Tipe barcode |

#### Supported Barcode Types

- **CODE128**: Alphanumeric, high density
- **CODE39**: Alphanumeric, widely supported
- **EAN13**: 13-digit numeric (for retail products)

#### Example

```json
{
    "type": "barcode",
    "code": "1234567890",
    "barcode_type": "CODE128"
}
```

```bash
curl -X POST http://localhost:8080/ \
  -H "Content-Type: application/json" \
  -d '{
    "type": "barcode",
    "code": "1234567890123",
    "barcode_type": "CODE128"
  }'
```

### 4. Image Printing

Mencetak gambar dari file lokal atau data base64.

#### Request Format (Base64)

```json
{
    "type": "image",
    "data": "base64_encoded_image_data"
}
```

#### Request Format (File Path)

```json
{
    "type": "image",
    "path": "/path/to/image.png"
}
```

#### Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| type | string | Yes | Harus "image" |
| data | string | No* | Data gambar dalam format base64 |
| path | string | No* | Path ke file gambar lokal |

*Salah satu dari `data` atau `path` harus ada.

#### Supported Image Formats

- PNG
- JPEG/JPG
- GIF
- BMP

#### Image Requirements

- Maximum width: 384 pixels (thermal printer limitation)
- Recommended: Black and white or grayscale images
- File size: < 1MB for better performance

#### Example (Base64)

```json
{
    "type": "image",
    "data": "iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChAGA60e6kgAAAABJRU5ErkJggg=="
}
```

#### Example (File Path)

```json
{
    "type": "image",
    "path": "/var/www/images/logo.png"
}
```

```bash
# Convert image to base64
base64 -w 0 image.png > image_base64.txt

curl -X POST http://localhost:8080/ \
  -H "Content-Type: application/json" \
  -d '{
    "type": "image",
    "data": "'$(cat image_base64.txt)'"
  }'
```

### 5. Raw ESC/POS Printing

Mengirim perintah ESC/POS mentah ke printer.

#### Request Format

```json
{
    "type": "raw",
    "raw_data": "string",
    "encoding": "base64|plain"
}
```

#### Parameters

| Parameter | Type | Required | Default | Description |
|-----------|------|----------|---------|-------------|
| type | string | Yes | - | Harus "raw" |
| raw_data | string | Yes | - | Data mentah ESC/POS |
| encoding | string | No | "plain" | Encoding data (base64 atau plain) |

#### Example (Plain Text)

```json
{
    "type": "raw",
    "raw_data": "\x1B\x40\x1B\x61\x01Hello World\x0A\x0A\x1D\x56\x00",
    "encoding": "plain"
}
```

#### Example (Base64)

```json
{
    "type": "raw",
    "raw_data": "G0AHQG0AYQFIZWxsbyBXb3JsZAoKHVYA",
    "encoding": "base64"
}
```

#### Common ESC/POS Commands

| Command | Hex | Description |
|---------|-----|-------------|
| Initialize | 1B 40 | Reset printer |
| Center align | 1B 61 01 | Center text alignment |
| Left align | 1B 61 00 | Left text alignment |
| Right align | 1B 61 02 | Right text alignment |
| Bold on | 1B 45 01 | Enable bold text |
| Bold off | 1B 45 00 | Disable bold text |
| Line feed | 0A | New line |
| Cut paper | 1D 56 00 | Cut paper |

## Response Format

Semua endpoint mengembalikan response dalam format JSON yang konsisten.

### Success Response

```json
{
    "success": true,
    "message": "Data berhasil dicetak",
    "timestamp": "2025-09-06 12:00:00"
}
```

### Error Response

```json
{
    "success": false,
    "message": "Error description",
    "timestamp": "2025-09-06 12:00:00"
}
```

## HTTP Status Codes

| Code | Description |
|------|-------------|
| 200 | Success |
| 400 | Bad Request (invalid JSON, missing parameters) |
| 404 | Endpoint not found |
| 500 | Internal Server Error (printer connection failed) |

## Error Messages

### Common Errors

| Error Message | Cause | Solution |
|---------------|-------|----------|
| "Tipe data cetak tidak ditentukan" | Missing `type` parameter | Add `type` field to request |
| "Tipe data tidak didukung" | Invalid `type` value | Use valid type: text, receipt, barcode, image, raw |
| "Cannot initialise FilePrintConnector" | Printer connection failed | Check printer path/connection |
| "Format JSON tidak valid" | Invalid JSON syntax | Validate JSON format |
| "Hanya method POST yang didukung" | Wrong HTTP method | Use POST method |

### Barcode Specific Errors

| Error Message | Cause | Solution |
|---------------|-------|----------|
| "Kode barcode tidak boleh kosong" | Empty barcode code | Provide valid barcode code |
| "barcode content given to barcode is invalid" | Invalid barcode format | Check barcode format for selected type |

### Image Specific Errors

| Error Message | Cause | Solution |
|---------------|-------|----------|
| "File gambar tidak ditemukan" | Image file not found | Check file path |
| "No suitable EscposImage implementation found" | Unsupported image format | Use PNG, JPG, GIF, or BMP |

## Rate Limiting

Saat ini tidak ada rate limiting yang diimplementasikan. Untuk production, disarankan untuk:
- Implementasi rate limiting di reverse proxy (Nginx/Apache)
- Monitoring penggunaan API
- Queue system untuk request yang banyak

## CORS Configuration

CORS dikonfigurasi melalui file `config.json`:

```json
{
    "allowed_origins": ["*"]
}
```

Untuk production, gunakan domain spesifik:

```json
{
    "allowed_origins": [
        "https://your-cloud-system.com",
        "https://app.yourdomain.com"
    ]
}
```

## SDK dan Libraries

### JavaScript/Node.js

```javascript
class ThermalPrinterAPI {
    constructor(baseUrl) {
        this.baseUrl = baseUrl;
    }
    
    async print(data) {
        const response = await fetch(`${this.baseUrl}/`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        });
        
        return await response.json();
    }
    
    async test() {
        const response = await fetch(`${this.baseUrl}/test`);
        return await response.json();
    }
}

// Usage
const printer = new ThermalPrinterAPI('http://localhost:8080');
const result = await printer.print({
    type: 'text',
    content: 'Hello World!',
    alignment: 'center'
});
```

### PHP

```php
class ThermalPrinterAPI {
    private $baseUrl;
    
    public function __construct($baseUrl) {
        $this->baseUrl = rtrim($baseUrl, '/');
    }
    
    public function print($data) {
        return $this->request('/', 'POST', $data);
    }
    
    public function test() {
        return $this->request('/test', 'GET');
    }
    
    private function request($endpoint, $method, $data = null) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->baseUrl . $endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        
        if ($method === 'POST' && $data) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return [
            'http_code' => $httpCode,
            'data' => json_decode($response, true)
        ];
    }
}

// Usage
$printer = new ThermalPrinterAPI('http://localhost:8080');
$result = $printer->print([
    'type' => 'text',
    'content' => 'Hello World!',
    'alignment' => 'center'
]);
```

### Python

```python
import requests
import json

class ThermalPrinterAPI:
    def __init__(self, base_url):
        self.base_url = base_url.rstrip('/')
    
    def print(self, data):
        response = requests.post(
            f"{self.base_url}/",
            headers={'Content-Type': 'application/json'},
            json=data
        )
        return response.json()
    
    def test(self):
        response = requests.get(f"{self.base_url}/test")
        return response.json()

# Usage
printer = ThermalPrinterAPI('http://localhost:8080')
result = printer.print({
    'type': 'text',
    'content': 'Hello World!',
    'alignment': 'center'
})
```

## Testing

### Unit Testing

Gunakan script `example_client.php` untuk testing:

```bash
php example_client.php http://localhost:8080
```

### Load Testing

Untuk testing performa, gunakan tools seperti Apache Bench:

```bash
# Test 100 requests dengan 10 concurrent connections
ab -n 100 -c 10 -p test_data.json -T application/json http://localhost:8080/
```

### Integration Testing

Test integrasi dengan cloud system:

```bash
# Test dari cloud system
curl -X POST http://[BRIDGE_IP]:8080/ \
  -H "Content-Type: application/json" \
  -H "Origin: https://your-cloud-system.com" \
  -d '{"type": "text", "content": "Test from cloud"}'
```

## Monitoring

### Health Check Endpoint

Gunakan endpoint `/test` untuk monitoring:

```bash
#!/bin/bash
# health_check.sh
response=$(curl -s -o /dev/null -w "%{http_code}" http://localhost:8080/test)
if [ $response -eq 200 ]; then
    echo "Bridge is healthy"
    exit 0
else
    echo "Bridge is down"
    exit 1
fi
```

### Logging

Bridge mencatat semua aktivitas di file `bridge.log`:

```
[2025-09-06 12:00:00] Menerima request cetak: {"type":"text","content":"Hello"}
[2025-09-06 12:00:01] Cetak berhasil untuk tipe: text
[2025-09-06 12:00:02] Error: Cannot initialise FilePrintConnector.
```

## Best Practices

### 1. Error Handling

Selalu handle error response dari API:

```javascript
try {
    const result = await printer.print(data);
    if (result.success) {
        console.log('Print successful');
    } else {
        console.error('Print failed:', result.message);
    }
} catch (error) {
    console.error('Network error:', error);
}
```

### 2. Retry Logic

Implementasi retry untuk request yang gagal:

```javascript
async function printWithRetry(data, maxRetries = 3) {
    for (let i = 0; i < maxRetries; i++) {
        try {
            const result = await printer.print(data);
            if (result.success) return result;
        } catch (error) {
            if (i === maxRetries - 1) throw error;
            await new Promise(resolve => setTimeout(resolve, 1000 * (i + 1)));
        }
    }
}
```

### 3. Data Validation

Validasi data sebelum mengirim ke API:

```javascript
function validatePrintData(data) {
    if (!data.type) {
        throw new Error('Type is required');
    }
    
    const validTypes = ['text', 'receipt', 'barcode', 'image', 'raw'];
    if (!validTypes.includes(data.type)) {
        throw new Error('Invalid type');
    }
    
    // Type-specific validation
    switch (data.type) {
        case 'text':
            if (!data.content) throw new Error('Content is required for text type');
            break;
        case 'barcode':
            if (!data.code) throw new Error('Code is required for barcode type');
            break;
        // ... other validations
    }
}
```

### 4. Queue System

Untuk volume tinggi, implementasi queue system:

```javascript
class PrintQueue {
    constructor(printer, concurrency = 1) {
        this.printer = printer;
        this.queue = [];
        this.running = 0;
        this.concurrency = concurrency;
    }
    
    async add(data) {
        return new Promise((resolve, reject) => {
            this.queue.push({ data, resolve, reject });
            this.process();
        });
    }
    
    async process() {
        if (this.running >= this.concurrency || this.queue.length === 0) {
            return;
        }
        
        this.running++;
        const { data, resolve, reject } = this.queue.shift();
        
        try {
            const result = await this.printer.print(data);
            resolve(result);
        } catch (error) {
            reject(error);
        } finally {
            this.running--;
            this.process();
        }
    }
}
```

## Changelog

### v1.0.0
- Initial API release
- Support untuk text, receipt, barcode, image, dan raw printing
- CORS support
- Error handling dan logging
- Health check endpoint

## Support

Untuk pertanyaan API dan integrasi:
- Dokumentasi: README.md
- Issues: GitHub repository
- Email: support@example.com

