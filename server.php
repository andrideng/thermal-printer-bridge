<?php
/**
 * HTTP Server untuk Bridge Thermal Printer
 * Menjalankan server HTTP sederhana untuk meninierima request dari cloud system
 */

// ini_set('memory_limit', '512M');
// ini_set('max_execution_time', 300);
// set_time_limit(300);

require_once 'bridge.php';

class ThermalPrinterServer {
    private $host;
    private $port;
    private $bridge;
    
    public function __construct($host = '0.0.0.0', $port = 8080) {
        $this->host = $host;
        $this->port = $port;
        $this->bridge = new ThermalPrinterBridge();
    }
    
    /**
     * Jalankan server HTTP
     */
    public function start() {
        echo "Starting Thermal Printer Bridge Server...\n";
        echo "Host: {$this->host}\n";
        echo "Port: {$this->port}\n";
        echo "Access URL: http://{$this->host}:{$this->port}\n";
        echo "Test URL: http://{$this->host}:{$this->port}/test\n";
        echo "Press Ctrl+C to stop\n\n";
        
        // Buat socket server
        $socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
        
        if (!$socket) {
            die("Could not create socket: " . socket_strerror(socket_last_error()) . "\n");
        }
        
        // Set socket options
        socket_set_option($socket, SOL_SOCKET, SO_REUSEADDR, 1);
        
        // Bind socket
        if (!socket_bind($socket, $this->host, $this->port)) {
            die("Could not bind socket: " . socket_strerror(socket_last_error()) . "\n");
        }
        
        // Listen for connections
        if (!socket_listen($socket, 5)) {
            die("Could not listen on socket: " . socket_strerror(socket_last_error()) . "\n");
        }
        
        echo "Server started successfully!\n\n";
        
        // Main server loop
        while (true) {
            $client = socket_accept($socket);
            
            if ($client === false) {
                continue;
            }
            
            $this->handleClient($client);
            socket_close($client);
        }
        
        socket_close($socket);
    }

    private function log($message) {
        if (true) {
            $timestamp = date('Y-m-d H:i:s');
            $logMessage = "[$timestamp] $message" . PHP_EOL;
            file_put_contents('bridge.log', $logMessage, FILE_APPEND | LOCK_EX);
        }
    }
    
    /**
     * Handle client request
     */
    private function handleClient($client) {
        $request = socket_read($client, 8192);
        
        if (!$request) {
            return;
        }
        
        // Parse HTTP request
        $lines = explode("\r\n", $request);
        $requestLine = $lines[0];
        $parts = explode(' ', $requestLine);
        
        $method = $parts[0] ?? '';
        $uri = $parts[1] ?? '';
        $protocol = $parts[2] ?? '';
        
        // Parse headers
        $headers = [];
        $bodyStart = false;
        $body = '';
        
        for ($i = 1; $i < count($lines); $i++) {
            $line = $lines[$i];
            
            if ($line === '') {
                $bodyStart = true;
                continue;
            }
            
            if ($bodyStart) {
                $body .= $line . "\r\n";
            } else {
                $colonPos = strpos($line, ':');
                if ($colonPos !== false) {
                    $headerName = trim(substr($line, 0, $colonPos));
                    $headerValue = trim(substr($line, $colonPos + 1));
                    $headers[strtolower($headerName)] = $headerValue;
                }
            }
        }
        
        $body = trim($body);
        
        echo "[" . date('Y-m-d H:i:s') . "] $method $uri\n";
        
        // Set up environment variables for bridge
        $_SERVER['REQUEST_METHOD'] = $method;
        $_SERVER['REQUEST_URI'] = $uri;
        $_SERVER['HTTP_ORIGIN'] = $headers['origin'] ?? '';
        
        // Handle CORS preflight
        if ($method === 'OPTIONS') {
            $response = $this->buildResponse(200, [
                'Access-Control-Allow-Origin' => '*',
                'Access-Control-Allow-Methods' => 'POST, GET, OPTIONS',
                'Access-Control-Allow-Headers' => 'Content-Type, Authorization',
                'Access-Control-Max-Age' => '86400'
            ], '');
            
            socket_write($client, $response);
            return;
        }
        
        // Route requests
        if ($uri === '/test' || strpos($uri, '/test') === 0) {
            $result = $this->bridge->testConnection();
            $responseBody = json_encode($result);
            $statusCode = $result['success'] ? 200 : 500;
            
        } elseif ($method === 'POST') {
            // Simulate POST data
            if ($body) {
                $data = json_decode($body, true);
                if ($data) {
                    $result = $this->bridge->processPrintRequest($data) ;
                    $this->log($result['success']);
                    $responseBody = json_encode([
                        'success' => true,
                        'message' => 'success print!'
                    ]);
                    $statusCode = $result['success'] ? 200 : 400;
                } else {
                    $responseBody = json_encode([
                        'success' => false,
                        'message' => 'Invalid JSON data'
                    ]);
                    $statusCode = 400;
                }
            } else {
                $responseBody = json_encode([
                    'success' => false,
                    'message' => 'No data received'
                ]);
                $statusCode = 400;
            }
            
        } elseif ($method === 'GET' && $uri === '/') {
            // Serve simple status page
            $responseBody = $this->getStatusPage();
            $statusCode = 200;
            $headers = ['Content-Type' => 'text/html'];
            
        } else {
            $responseBody = json_encode([
                'success' => false,
                'message' => 'Endpoint not found'
            ]);
            $statusCode = 404;
        }
        
        // Build and send response
        $responseHeaders = [
            'Content-Type' => 'application/json',
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'POST, GET, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type, Authorization'
        ];
        
        // if (isset($headers)) {
        //     $this->log($responseHeaders['Content-Length']);
        //     $this->log($headers['Content-Length']);
        //     unset($headers['Content-Length']);
        //     unset($responseHeaders['Content-Length']);
        //     $responseHeaders = array_merge($responseHeaders, $headers);
        // }
        // $this->log($headers);
        $response = $this->buildResponse($statusCode, $responseHeaders, $responseBody);
        socket_write($client, $response);
    }
    
    /**
     * Build HTTP response
     */
    private function buildResponse($statusCode, $headers, $body) {
        $statusText = $this->getStatusText($statusCode);
        
        $response = "HTTP/1.1 $statusCode $statusText\r\n";
        
        foreach ($headers as $name => $value) {
            $response .= "$name: $value\r\n";
        }
        
        $response .= "Content-Length: " . strlen($body) . "\r\n";
        $response .= "Connection: close\r\n";
        $response .= "\r\n";
        $response .= $body;
        
        return $response;
    }
    
    /**
     * Get HTTP status text
     */
    private function getStatusText($code) {
        $statusTexts = [
            200 => 'OK',
            400 => 'Bad Request',
            404 => 'Not Found',
            500 => 'Internal Server Error'
        ];
        
        return $statusTexts[$code] ?? 'Unknown';
    }
    
    /**
     * Get status page HTML
     */
    private function getStatusPage() {
        return '<!DOCTYPE html>
<html>
<head>
    <title>Thermal Printer Bridge</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; }
        .container { max-width: 800px; margin: 0 auto; }
        .status { padding: 20px; background: #f0f0f0; border-radius: 5px; }
        .endpoint { margin: 10px 0; padding: 10px; background: #e8f4f8; border-radius: 3px; }
        code { background: #f5f5f5; padding: 2px 5px; border-radius: 3px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Thermal Printer Bridge Server</h1>
        <div class="status">
            <h2>Status: Running</h2>
            <p>Server is running and ready to receive print requests.</p>
            <p>Time: ' . date('Y-m-d H:i:s') . '</p>
        </div>
        
        <h2>Available Endpoints</h2>
        <div class="endpoint">
            <strong>POST /</strong><br>
            Send print data to thermal printer<br>
            Content-Type: application/json
        </div>
        <div class="endpoint">
            <strong>GET /test</strong><br>
            Test printer connection
        </div>
        
        <h2>Example Usage</h2>
        <h3>Print Text</h3>
        <pre><code>curl -X POST http://localhost:8080/ \\
  -H "Content-Type: application/json" \\
  -d \'{
    "type": "text",
    "content": "Hello World!",
    "alignment": "center",
    "size": "large"
  }\'</code></pre>
        
        <h3>Print Receipt</h3>
        <pre><code>curl -X POST http://localhost:8080/ \\
  -H "Content-Type: application/json" \\
  -d \'{
    "type": "receipt",
    "header": "TOKO ABC",
    "items": [
      {"name": "Item 1", "qty": 2, "price": 10000},
      {"name": "Item 2", "qty": 1, "price": 15000}
    ],
    "total": 35000,
    "footer": "Terima kasih!"
  }\'</code></pre>
    </div>
</body>
</html>';
    }
}

// Jalankan server jika file ini dieksekusi langsung
if (php_sapi_name() === 'cli') {
    $host = $argv[1] ?? '0.0.0.0';
    $port = intval($argv[2] ?? 8080);
    
    $server = new ThermalPrinterServer($host, $port);
    $server->start();
} else {
    echo "This script should be run from command line.\n";
    echo "Usage: php server.php [host] [port]\n";
    echo "Example: php server.php 0.0.0.0 8080\n";
}

