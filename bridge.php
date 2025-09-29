<?php
/**
 * Bridge PHP untuk Thermal Printer
 * Menerima data dari cloud system dan mencetak ke thermal printer lokal
 */


require_once 'vendor/autoload.php';


use Mike42\Escpos\PrintConnectors\FilePrintConnector;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\PrintConnectors\NetworkPrintConnector;
use Mike42\Escpos\Printer;
use Mike42\Escpos\EscposImage;


class ThermalPrinterBridge {
    private $config;
   
    public function __construct($configFile = 'config.json') {
        $this->loadConfig($configFile);
    }
   
    /**
     * Load konfigurasi dari file JSON
     */
    private function loadConfig($configFile) {
        if (file_exists($configFile)) {
            $this->config = json_decode(file_get_contents($configFile), true);
        } else {
            // Konfigurasi default
            $this->config = [
                'printer_type' => 'file', // file, windows, network
                'printer_path' => '/dev/usb/lp0', // untuk Linux
                'printer_name' => 'ThermalPrinter', // untuk Windows
                'printer_ip' => '192.168.1.100', // untuk network
                'printer_port' => 9100,
                'allowed_origins' => ['*'], // CORS
                'log_enabled' => true
            ];
            $this->saveConfig($configFile);
        }
    }
   
    /**
     * Simpan konfigurasi ke file JSON
     */
    private function saveConfig($configFile) {
        file_put_contents($configFile, json_encode($this->config, JSON_PRETTY_PRINT));
    }
   
    /**
     * Log aktivitas
     */
    private function log($message) {
        if ($this->config['log_enabled']) {
            $timestamp = date('Y-m-d H:i:s');
            $logMessage = "[$timestamp] $message" . PHP_EOL;
            file_put_contents('bridge.log', $logMessage, FILE_APPEND | LOCK_EX);
        }
    }
   
    /**
     * Setup CORS headers
     */
    private function setupCORS() {
        $allowedOrigins = $this->config['allowed_origins'];
       
        if (in_array('*', $allowedOrigins)) {
            header('Access-Control-Allow-Origin: *');
        } else {
            $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
            if (in_array($origin, $allowedOrigins)) {
                header("Access-Control-Allow-Origin: $origin");
            }
        }
       
        header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Access-Control-Max-Age: 86400');
       
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
    }
   
    /**
     * Buat koneksi printer berdasarkan konfigurasi
     */
    private function createPrinterConnection() {
        switch ($this->config['printer_type']) {
            case 'file':
                return new FilePrintConnector($this->config['printer_path']);
               
            case 'windows':
                return new WindowsPrintConnector($this->config['printer_name']);
               
            case 'network':
                return new NetworkPrintConnector(
                    $this->config['printer_ip'],
                    $this->config['printer_port']
                );
               
            default:
                throw new Exception('Tipe printer tidak didukung: ' . $this->config['printer_type']);
        }
    }
   
    /**
     * Proses data cetak dari cloud system
     */
    public function processPrintRequest($data) {
        try {
            $this->log("Menerima request cetak: " . json_encode($data));
           
            // Validasi data
            if (!isset($data['type'])) {
                throw new Exception('Tipe data cetak tidak ditentukan');
            }
           
            // Buat koneksi printer
            $connector = $this->createPrinterConnection();
            $printer = new Printer($connector);
           
            // Proses berdasarkan tipe data
            switch ($data['type']) {
                case 'text':
                    $this->printText($printer, $data);
                    break;
                   
                case 'receipt':
                    $this->printReceipt($printer, $data);
                    break;
                   
                case 'image':
                    $this->printImage($printer, $data);
                    break;
                   
                case 'barcode':
                    $this->printBarcode($printer, $data);
                    break;
                   
                case 'raw':
                    $this->printRaw($printer, $data);
                    break;
                   
                default:
                    throw new Exception('Tipe data tidak didukung: ' . $data['type']);
            }
           
            // Tutup koneksi
            $printer->close();
           
            $this->log("[C]etak berhasil untuk tipe: " . $data['type']);
           
            return [
                'success' => true,
                'message' => 'Data berhasil dicetak',
                'timestamp' => date('Y-m-d H:i:s')
            ];
           
        } catch (Exception $e) {
            $this->log("Error: " . $e->getMessage());
           
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'timestamp' => date('Y-m-d H:i:s')
            ];
        }
    }
   
    /**
     * Cetak teks sederhana
     */
    private function printText($printer, $data) {
        $text = $data['content'] ?? '';
        $alignment = $data['alignment'] ?? 'left';
        $size = $data['size'] ?? 'normal';
       
        // Set alignment
        switch ($alignment) {
            case 'center':
                $printer->setJustification(Printer::JUSTIFY_CENTER);
                break;
            case 'right':
                $printer->setJustification(Printer::JUSTIFY_RIGHT);
                break;
            default:
                $printer->setJustification(Printer::JUSTIFY_LEFT);
        }
       
        // Set ukuran teks
        switch ($size) {
            case 'small':
                $printer->setTextSize(1, 1);
                break;
            case 'large':
                $printer->setTextSize(2, 2);
                break;
            case 'xlarge':
                $printer->setTextSize(3, 3);
                break;
            default:
                $printer->setTextSize(1, 1);
        }
       
        $printer->text($text);
        $printer->feed(2);
        $printer->cut();
    }
   
    /**
     * Cetak receipt/struk
     */
    private function printReceipt($printer, $data) {
        $header = $data['header'] ?? '';
        $subheader = $data['sub_header'] ?? '';  
        $subheader2 = $data['sub_header2'] ?? '';
        $items = $data['items'] ?? [];
        $payment = $data['payment'] ?? '';
        $footer = $data['footer'] ?? '';
        $domains = $data['domains'] ?? '';
        $trxId = $data['trx_id'] ?? 0;
        $lineWidth = $data['line_width'] ?? 35;
        // Header
        if ($header) {
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->setTextSize(2, 2);
            $printer->text($header . "\n");
            $printer->setTextSize(1, 1);
            $printer->text($subheader . "\n\n");
        }
       
        $printer->setJustification(Printer::JUSTIFY_LEFT);
        // Cashier
        $printer->text($subheader2);
        // Items
        // fetch from api
        // https://tokoyoel.online/api/item-by-trx/{id}


        $resp = $this->apiRequest(
            "$domains/api/item-by-trx/$trxId"
        );
        $items = $resp['data'];


        $brg = count($items);
        $jumlah = 0;
        $grandTotal = 0;
        $no = 0;


        foreach ($items as $item) {
            $name = $item['name'] ?? '';
            $qty = $item['qty'] ?? 1;
            $jumlah += $qty;
            $price = $item['price'] ?? 0;
            $discount = $item['discount'] ?? 0;
            $subtotal = $qty * $price;
            $grandTotal += $subtotal;

            $each = number_format($price, 0, ',', '.') . " x " . $qty;
            if ($discount > 0) {
                $each = number_format(($price + $discount), 0, ',', '.') . " x " . $qty;
            }
           
            // $sisa = $lineWidth - strlen($each) - 1;
            // $sisa = max(0, $sisa);


            $printer->text(sprintf("%-20s\n", ++$no.'. '.$name));
            $printer->setJustification(Printer::JUSTIFY_LEFT);
            $printer->text(sprintf("  %-22s %22s\n", $each, number_format($subtotal, 0, ',', '.')));
            if ($discount > 0) {
                $itemDiscountPrice = $discount * $qty;
                $printer->text(sprintf("  Diskon: %s * %s = %s\n", number_format($discount, 0, ',', '.'), $qty, number_format($itemDiscountPrice, 0, ',', '.')));
            }
            $printer->setJustification(Printer::JUSTIFY_LEFT);
        }


        $printer->setJustification(Printer::JUSTIFY_LEFT);
        $printer->text("BRG= $brg; QTY= $jumlah\n");
       
        // Total
        if ($grandTotal > 0) {
            // $printer->text(str_repeat("-", 32) . "\n");
            $printer->setJustification(Printer::JUSTIFY_RIGHT);
            $printer->setTextSize(2, 1);
            $printer->text("TOTAL: " . number_format($grandTotal, 0, ',', '.') . "\n");
            $printer->setTextSize(1, 1);
        }


        // Payment
        if ($payment) {
            $paymentMethod = $payment['method'] ?? 'Cash';
            $amount = $payment['amount'] ?? $grandTotal;
            $changes = $amount - $grandTotal;
            $printer->setJustification(Printer::JUSTIFY_LEFT);
            $printer->text(sprintf("%-20s %27s\n", $paymentMethod, number_format($amount, 0, ',', '.')));
            $printer->text(sprintf("%-20s %27s\n", "Kembalian", number_format($changes, 0, ',', '.')));
        }
       
        // Footer
        if ($footer) {
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->text("\n" . $footer . "\n");
        }
       
        $printer->feed(3);
        $printer->cut();
    }
   
    /**
     * Cetak gambar
     */
    private function printImage($printer, $data) {
        $imagePath = $data['path'] ?? '';
        $imageData = $data['data'] ?? ''; // base64
       
        if ($imageData) {
            // Decode base64 dan simpan sementara
            $imageContent = base64_decode($imageData);
            $tempFile = tempnam(sys_get_temp_dir(), 'thermal_img_');
            file_put_contents($tempFile, $imageContent);
            $imagePath = $tempFile;
        }
       
        if ($imagePath && file_exists($imagePath)) {
            $img = EscposImage::load($imagePath);
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->graphics($img);
            $printer->feed(2);
            $printer->cut();
           
            // Hapus file sementara
            if (isset($tempFile)) {
                unlink($tempFile);
            }
        } else {
            throw new Exception('File gambar tidak ditemukan');
        }
    }
   
    /**
     * Cetak barcode
     */
    private function printBarcode($printer, $data) {
        $code = $data['code'] ?? '';
        $type = $data['barcode_type'] ?? 'CODE128';
       
        if ($code) {
            $printer->setJustification(Printer::JUSTIFY_CENTER);
           
            // Cetak barcode berdasarkan tipe
            switch ($type) {
                case 'CODE128':
                    $printer->barcode($code, Printer::BARCODE_CODE128);
                    break;
                case 'CODE39':
                    $printer->barcode($code, Printer::BARCODE_CODE39);
                    break;
                case 'EAN13':
                    $printer->barcode($code, Printer::BARCODE_JAN13);
                    break;
                default:
                    $printer->barcode($code, Printer::BARCODE_CODE128);
            }
           
            $printer->feed(2);
            $printer->cut();
        } else {
            throw new Exception('Kode barcode tidak boleh kosong');
        }
    }
   
    /**
     * Cetak data mentah ESC/POS
     */
    private function printRaw($printer, $data) {
        $rawData = $data['raw_data'] ?? '';
       
        if ($rawData) {
            // Jika data dalam format base64, decode dulu
            if ($data['encoding'] === 'base64') {
                $rawData = base64_decode($rawData);
            }
           
            $printer->getPrintConnector()->write($rawData);
        } else {
            throw new Exception('Data mentah tidak boleh kosong');
        }
    }
   
    /**
     * Handle HTTP request
     */
    public function handleRequest() {
        $this->setupCORS();
       
        header('Content-Type: application/json');
       
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Hanya method POST yang didukung');
            }
           
            $input = file_get_contents('php://input');
            $data = json_decode($input, true);
           
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Format JSON tidak valid');
            }
           
            $result = $this->processPrintRequest($data);
            echo json_encode($result);
           
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage(),
                'timestamp' => date('Y-m-d H:i:s')
            ]);
        }
    }
   
    /**
     * Test koneksi printer
     */
    public function testConnection() {
        try {
            $connector = $this->createPrinterConnection();
            $printer = new Printer($connector);
           
            $printer->text("Test koneksi berhasil!\n");
            $printer->text("Timestamp: " . date('Y-m-d H:i:s') . "\n");
            $printer->feed(2);
            $printer->cut();
            $printer->close();
           
            return [
                'success' => true,
                'message' => 'Koneksi printer berhasil'
            ];
           
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Koneksi gagal: ' . $e->getMessage()
            ];
        }
    }


    public function apiRequest($url, $method = 'GET', $data = null, $headers = []) {
        $ch = curl_init($url);


        $defaultHeaders = [
            'Content-Type: application/json',
            'Accept: application/json'
        ];
        $headers = array_merge($defaultHeaders, $headers);


        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);


        if ($method == 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        } elseif ($method == 'PUT') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }


        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);


        curl_close($ch);


        if ($error) {
            return ['error' => $error];
        }


        return [
            'code' => $httpCode,
            'body' => $response,
            'data' => json_decode($response, true)
        ];
    }
}


// Jika file ini diakses langsung via HTTP
if (php_sapi_name() !== 'cli') {
    $bridge = new ThermalPrinterBridge();
   
    // Handle request berdasarkan endpoint
    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
   
    if (strpos($requestUri, '/test') !== false) {
        header('Content-Type: application/json');
        echo json_encode($bridge->testConnection());
    } else {
        $bridge->handleRequest();
    }
}





