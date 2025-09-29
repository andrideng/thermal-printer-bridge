<?php
require_once 'vendor/autoload.php';

use Mike42\Escpos\PrintConnectors\FilePrintConnector;
use Mike42\Escpos\Printer;

echo "Testing FilePrintConnector...\n";

try {
    $connector = new FilePrintConnector("/tmp/printer/output.txt");
    echo "FilePrintConnector created successfully\n";
    
    $printer = new Printer($connector);
    echo "Printer object created successfully\n";
    
    $printer->text("Test print from PHP\n");
    $printer->feed(2);
    $printer->close();
    
    echo "Print command sent successfully\n";
    
    // Check output file
    if (file_exists("/tmp/printer/output.txt")) {
        $content = file_get_contents("/tmp/printer/output.txt");
        echo "Output file content length: " . strlen($content) . " bytes\n";
        if (strlen($content) > 0) {
            echo "First 100 chars: " . substr($content, 0, 100) . "\n";
        }
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "File exists: " . (file_exists("/tmp/printer/output.txt") ? "YES" : "NO") . "\n";
    echo "File writable: " . (is_writable("/tmp/printer/output.txt") ? "YES" : "NO") . "\n";
    echo "Directory writable: " . (is_writable("/tmp/printer") ? "YES" : "NO") . "\n";
}

