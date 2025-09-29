<?php
/**
 * Contoh Client untuk Testing Bridge Thermal Printer
 * Simulasi cloud system yang mengirim data ke bridge
 */

class ThermalPrinterClient {
    private $bridgeUrl;
    
    public function __construct($bridgeUrl = 'http://localhost:8080') {
        $this->bridgeUrl = rtrim($bridgeUrl, '/');
    }
    
    /**
     * Kirim request ke bridge
     */
    private function sendRequest($endpoint, $data = null) {
        $url = $this->bridgeUrl . $endpoint;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'User-Agent: ThermalPrinterClient/1.0'
        ]);
        
        if ($data !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("cURL Error: $error");
        }
        
        $result = json_decode($response, true);
        
        return [
            'http_code' => $httpCode,
            'data' => $result,
            'raw_response' => $response
        ];
    }
    
    /**
     * Test koneksi ke bridge
     */
    public function testConnection() {
        echo "Testing connection to bridge...\n";
        
        try {
            $response = $this->sendRequest('/test');
            
            echo "HTTP Code: " . $response['http_code'] . "\n";
            echo "Response: " . json_encode($response['data'], JSON_PRETTY_PRINT) . "\n\n";
            
            return $response['data']['success'] ?? false;
            
        } catch (Exception $e) {
            echo "Error: " . $e->getMessage() . "\n\n";
            return false;
        }
    }
    
    /**
     * Test cetak teks sederhana
     */
    public function testPrintText() {
        echo "Testing text printing...\n";
        
        $data = [
            'type' => 'text',
            'content' => "Test cetak teks\nDari cloud system\nTimestamp: " . date('Y-m-d H:i:s'),
            'alignment' => 'center',
            'size' => 'normal'
        ];
        
        try {
            $response = $this->sendRequest('/', $data);
            
            echo "HTTP Code: " . $response['http_code'] . "\n";
            echo "Response: " . json_encode($response['data'], JSON_PRETTY_PRINT) . "\n\n";
            
            return $response['data']['success'] ?? false;
            
        } catch (Exception $e) {
            echo "Error: " . $e->getMessage() . "\n\n";
            return false;
        }
    }
    
    /**
     * Test cetak receipt/struk
     */
    public function testPrintReceipt() {
        echo "Testing receipt printing...\n";
        
        $data = [
            'type' => 'receipt',
            'header' => 'TOKO MAJU JAYA',
            'items' => [
                [
                    'name' => 'Nasi Goreng',
                    'qty' => 2,
                    'price' => 15000
                ],
                [
                    'name' => 'Es Teh Manis',
                    'qty' => 2,
                    'price' => 5000
                ],
                [
                    'name' => 'Kerupuk',
                    'qty' => 1,
                    'price' => 2000
                ]
            ],
            'total' => 42000,
            'footer' => "Terima kasih atas kunjungan Anda!\nSampai jumpa lagi"
        ];
        
        try {
            $response = $this->sendRequest('/', $data);
            
            echo "HTTP Code: " . $response['http_code'] . "\n";
            echo "Response: " . json_encode($response['data'], JSON_PRETTY_PRINT) . "\n\n";
            
            return $response['data']['success'] ?? false;
            
        } catch (Exception $e) {
            echo "Error: " . $e->getMessage() . "\n\n";
            return false;
        }
    }
    
    /**
     * Test cetak barcode
     */
    public function testPrintBarcode() {
        echo "Testing barcode printing...\n";
        
        $data = [
            'type' => 'barcode',
            'code' => '1234567890123',
            'barcode_type' => 'CODE128'
        ];
        
        try {
            $response = $this->sendRequest('/', $data);
            
            echo "HTTP Code: " . $response['http_code'] . "\n";
            echo "Response: " . json_encode($response['data'], JSON_PRETTY_PRINT) . "\n\n";
            
            return $response['data']['success'] ?? false;
            
        } catch (Exception $e) {
            echo "Error: " . $e->getMessage() . "\n\n";
            return false;
        }
    }
    
    /**
     * Test cetak gambar (contoh dengan gambar dummy)
     */
    public function testPrintImage() {
        echo "Testing image printing...\n";
        
        // Buat gambar dummy 1x1 pixel PNG dalam base64
        $dummyImageBase64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChAGA60e6kgAAAABJRU5ErkJggg==';
        
        $data = [
            'type' => 'image',
            'data' => $dummyImageBase64
        ];
        
        try {
            $response = $this->sendRequest('/', $data);
            
            echo "HTTP Code: " . $response['http_code'] . "\n";
            echo "Response: " . json_encode($response['data'], JSON_PRETTY_PRINT) . "\n\n";
            
            return $response['data']['success'] ?? false;
            
        } catch (Exception $e) {
            echo "Error: " . $e->getMessage() . "\n\n";
            return false;
        }
    }
    
    /**
     * Jalankan semua test
     */
    public function runAllTests() {
        echo "=== THERMAL PRINTER BRIDGE CLIENT TEST ===\n\n";
        
        $tests = [
            'Connection Test' => [$this, 'testConnection'],
            'Text Printing' => [$this, 'testPrintText'],
            'Receipt Printing' => [$this, 'testPrintReceipt'],
            'Barcode Printing' => [$this, 'testPrintBarcode'],
            'Image Printing' => [$this, 'testPrintImage']
        ];
        
        $results = [];
        
        foreach ($tests as $testName => $testMethod) {
            echo "--- $testName ---\n";
            $results[$testName] = call_user_func($testMethod);
            echo str_repeat('-', 50) . "\n\n";
        }
        
        // Summary
        echo "=== TEST SUMMARY ===\n";
        foreach ($results as $testName => $result) {
            $status = $result ? 'PASS' : 'FAIL';
            echo "$testName: $status\n";
        }
        
        $passCount = array_sum($results);
        $totalCount = count($results);
        echo "\nTotal: $passCount/$totalCount tests passed\n";
    }
}

// Jalankan test jika file ini dieksekusi langsung
if (php_sapi_name() === 'cli') {
    $bridgeUrl = $argv[1] ?? 'http://localhost:8080';
    
    echo "Bridge URL: $bridgeUrl\n\n";
    
    $client = new ThermalPrinterClient($bridgeUrl);
    $client->runAllTests();
} else {
    echo "This script should be run from command line.\n";
    echo "Usage: php example_client.php [bridge_url]\n";
    echo "Example: php example_client.php http://localhost:8080\n";
}

