# Panduan Instalasi Bridge PHP Thermal Printer

Panduan ini akan membantu Anda menginstal dan mengkonfigurasi bridge PHP untuk thermal printer dari awal hingga siap digunakan.

## Langkah 1: Persiapan Sistem

### 1.1 Persyaratan Minimum

- **Operating System**: Linux (Ubuntu/Debian/CentOS), Windows, atau macOS
- **PHP**: Versi 7.4 atau lebih baru
- **Memory**: Minimal 512MB RAM
- **Storage**: Minimal 100MB ruang kosong
- **Network**: Koneksi internet untuk download dependencies

### 1.2 Install PHP dan Dependencies

#### Ubuntu/Debian:
```bash
sudo apt update
sudo apt install -y php php-cli php-curl php-json php-mbstring php-gd composer
```

#### CentOS/RHEL:
```bash
sudo yum install -y php php-cli php-curl php-json php-mbstring php-gd composer
```

#### Windows:
1. Download PHP dari https://windows.php.net/download/
2. Extract ke folder (misal: C:\php)
3. Tambahkan C:\php ke PATH environment variable
4. Download Composer dari https://getcomposer.org/download/

#### macOS:
```bash
brew install php composer
```

### 1.3 Verifikasi Instalasi

```bash
php --version
composer --version
```

## Langkah 2: Download dan Setup Project

### 2.1 Download Project

```bash
# Buat direktori project
mkdir thermal-printer-bridge
cd thermal-printer-bridge

# Download atau clone project files
# (Salin semua file project ke direktori ini)
```

### 2.2 Install Dependencies

```bash
# Install dependencies dengan Composer
composer install
```

Output yang diharapkan:
```
Loading composer repositories with package information
Installing dependencies from lock file
Package operations: 2 installs, 0 updates, 0 removals
  - Installing mike42/gfx-php (v0.6)
  - Installing mike42/escpos-php (v3.0)
Generating autoload files
```

## Langkah 3: Konfigurasi Printer

### 3.1 Identifikasi Tipe Printer

#### Untuk USB Thermal Printer (Linux):

```bash
# Cek device printer yang tersedia
ls -la /dev/usb/lp*
ls -la /dev/ttyUSB*

# Atau gunakan dmesg untuk melihat device yang baru terhubung
dmesg | grep -i usb
```

#### Untuk Network Printer:

```bash
# Test koneksi ke printer network
telnet [IP_PRINTER] 9100

# Contoh:
telnet 192.168.1.100 9100
```

#### Untuk Windows Shared Printer:

1. Buka Control Panel > Devices and Printers
2. Catat nama printer yang akan digunakan
3. Pastikan printer di-share dan dapat diakses

### 3.2 Edit Konfigurasi

Edit file `config.json`:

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

#### Konfigurasi untuk USB Printer (Linux):
```json
{
    "printer_type": "file",
    "printer_path": "/dev/usb/lp0",
    "allowed_origins": ["*"],
    "log_enabled": true
}
```

#### Konfigurasi untuk Network Printer:
```json
{
    "printer_type": "network",
    "printer_ip": "192.168.1.100",
    "printer_port": 9100,
    "allowed_origins": ["*"],
    "log_enabled": true
}
```

#### Konfigurasi untuk Windows Printer:
```json
{
    "printer_type": "windows",
    "printer_name": "ThermalPrinter",
    "allowed_origins": ["*"],
    "log_enabled": true
}
```

## Langkah 4: Setup Permissions (Linux)

### 4.1 Permission untuk USB Printer

```bash
# Berikan permission ke device printer
sudo chmod 666 /dev/usb/lp0

# Atau tambahkan user ke group lp
sudo usermod -a -G lp $USER

# Logout dan login kembali untuk apply group changes
```

### 4.2 Permission untuk File dan Directory

```bash
# Berikan permission untuk directory project
sudo chown -R $USER:$USER /path/to/thermal-printer-bridge
chmod 755 /path/to/thermal-printer-bridge
chmod 644 /path/to/thermal-printer-bridge/*
chmod 755 /path/to/thermal-printer-bridge/*.php
```

## Langkah 5: Testing Instalasi

### 5.1 Test Koneksi Printer

```bash
# Test sederhana
php test_simple.php
```

Output yang diharapkan:
```
Testing FilePrintConnector...
FilePrintConnector created successfully
Printer object created successfully
Print command sent successfully
Output file content length: 25 bytes
```

### 5.2 Start Bridge Server

```bash
# Jalankan server bridge
php server.php 0.0.0.0 8080
```

Output yang diharapkan:
```
Starting Thermal Printer Bridge Server...
Host: 0.0.0.0
Port: 8080
Access URL: http://0.0.0.0:8080
Test URL: http://0.0.0.0:8080/test
Press Ctrl+C to stop

Server started successfully!
```

### 5.3 Test Bridge API

Buka terminal baru dan jalankan:

```bash
# Test connection
curl -X GET http://localhost:8080/test

# Test print text
curl -X POST http://localhost:8080/ \
  -H "Content-Type: application/json" \
  -d '{
    "type": "text",
    "content": "Test print dari instalasi",
    "alignment": "center",
    "size": "large"
  }'
```

### 5.4 Test Lengkap

```bash
# Jalankan test client
php example_client.php http://localhost:8080
```

## Langkah 6: Troubleshooting Instalasi

### 6.1 Error: "Cannot initialise FilePrintConnector"

**Penyebab**: Permission atau path printer salah

**Solusi**:
```bash
# Cek apakah device printer ada
ls -la /dev/usb/lp0

# Jika tidak ada, coba cari device lain
ls -la /dev/usb/lp*
ls -la /dev/ttyUSB*

# Update config.json dengan path yang benar
# Atau untuk testing, gunakan file dummy:
mkdir -p /tmp/printer
touch /tmp/printer/output.txt
chmod 666 /tmp/printer/output.txt

# Update config.json:
# "printer_path": "/tmp/printer/output.txt"
```

### 6.2 Error: "Permission denied"

**Solusi**:
```bash
# Berikan permission
sudo chmod 666 /dev/usb/lp0

# Atau jalankan dengan sudo (tidak disarankan untuk production)
sudo php server.php 0.0.0.0 8080
```

### 6.3 Error: "Address already in use"

**Solusi**:
```bash
# Cek process yang menggunakan port 8080
sudo netstat -tlnp | grep 8080

# Kill process jika ada
sudo kill -9 [PID]

# Atau gunakan port lain
php server.php 0.0.0.0 8081
```

### 6.4 Error: "Class 'Mike42\Escpos\Printer' not found"

**Solusi**:
```bash
# Install ulang dependencies
rm -rf vendor/
composer install
```

### 6.5 Error: Network Printer Connection Failed

**Solusi**:
```bash
# Test koneksi manual
telnet [IP_PRINTER] 9100

# Jika gagal, cek:
# 1. IP printer benar
# 2. Printer dalam jaringan yang sama
# 3. Port 9100 terbuka
# 4. Firewall tidak memblokir

# Test ping
ping [IP_PRINTER]
```

## Langkah 7: Konfigurasi Production

### 7.1 Setup Systemd Service (Linux)

```bash
# Buat file service
sudo nano /etc/systemd/system/thermal-bridge.service
```

Isi file:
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

Enable service:
```bash
sudo systemctl enable thermal-bridge
sudo systemctl start thermal-bridge
sudo systemctl status thermal-bridge
```

### 7.2 Setup Firewall

```bash
# Ubuntu/Debian
sudo ufw allow 8080

# CentOS/RHEL
sudo firewall-cmd --permanent --add-port=8080/tcp
sudo firewall-cmd --reload
```

### 7.3 Setup Reverse Proxy (Opsional)

#### Nginx:
```nginx
server {
    listen 80;
    server_name thermal-bridge.local;
    
    location / {
        proxy_pass http://localhost:8080;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    }
}
```

#### Apache:
```apache
<VirtualHost *:80>
    ServerName thermal-bridge.local
    ProxyPass / http://localhost:8080/
    ProxyPassReverse / http://localhost:8080/
</VirtualHost>
```

## Langkah 8: Integrasi dengan Cloud System

### 8.1 Update CORS Configuration

Edit `config.json` untuk membatasi akses:

```json
{
    "allowed_origins": [
        "https://your-cloud-system.com",
        "https://app.yourdomain.com"
    ]
}
```

### 8.2 Test dari Cloud System

```javascript
// Test dari browser/cloud system
fetch('http://[BRIDGE_IP]:8080/test')
  .then(response => response.json())
  .then(data => console.log(data));
```

## Langkah 9: Monitoring dan Maintenance

### 9.1 Setup Log Rotation

```bash
# Buat file logrotate
sudo nano /etc/logrotate.d/thermal-bridge
```

Isi file:
```
/path/to/thermal-printer-bridge/bridge.log {
    daily
    rotate 7
    compress
    delaycompress
    missingok
    notifempty
    create 644 www-data www-data
}
```

### 9.2 Monitoring Script

Buat script monitoring:

```bash
#!/bin/bash
# monitor.sh

BRIDGE_URL="http://localhost:8080/test"
LOG_FILE="/var/log/thermal-bridge-monitor.log"

response=$(curl -s -o /dev/null -w "%{http_code}" $BRIDGE_URL)

if [ $response -eq 200 ]; then
    echo "$(date): Bridge OK" >> $LOG_FILE
else
    echo "$(date): Bridge DOWN (HTTP $response)" >> $LOG_FILE
    # Restart service
    sudo systemctl restart thermal-bridge
fi
```

Setup cron job:
```bash
# Edit crontab
crontab -e

# Tambahkan line berikut untuk check setiap 5 menit
*/5 * * * * /path/to/monitor.sh
```

## Langkah 10: Backup dan Recovery

### 10.1 Backup Configuration

```bash
# Backup konfigurasi
cp config.json config.json.backup
cp bridge.log bridge.log.backup

# Atau buat script backup
#!/bin/bash
DATE=$(date +%Y%m%d_%H%M%S)
tar -czf "thermal-bridge-backup-$DATE.tar.gz" config.json bridge.log
```

### 10.2 Recovery

```bash
# Restore dari backup
tar -xzf thermal-bridge-backup-YYYYMMDD_HHMMSS.tar.gz
```

## Kesimpulan

Setelah mengikuti semua langkah di atas, bridge PHP thermal printer Anda seharusnya sudah:

1. ✅ Terinstal dengan benar
2. ✅ Terkonfigurasi sesuai printer
3. ✅ Dapat menerima request dari cloud system
4. ✅ Dapat mencetak ke thermal printer
5. ✅ Berjalan sebagai service (production)
6. ✅ Ter-monitor dan ter-backup

Untuk bantuan lebih lanjut, silakan merujuk ke file README.md atau buat issue di repository project.

## Checklist Instalasi

- [ ] PHP dan Composer terinstal
- [ ] Project files ter-download
- [ ] Dependencies ter-install (composer install)
- [ ] Printer teridentifikasi dan terkonfigurasi
- [ ] config.json ter-update sesuai setup
- [ ] Permissions ter-setup (Linux)
- [ ] Test sederhana berhasil
- [ ] Bridge server dapat berjalan
- [ ] API test berhasil
- [ ] Test client berhasil
- [ ] Service production ter-setup (opsional)
- [ ] Firewall ter-konfigurasi
- [ ] CORS ter-konfigurasi untuk cloud system
- [ ] Monitoring ter-setup (opsional)
- [ ] Backup strategy ter-setup (opsional)

Selamat! Bridge PHP thermal printer Anda siap digunakan.

