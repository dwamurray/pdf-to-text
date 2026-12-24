<?php
header('Content-Type: application/json');

// Basic security and config
$uploadDir = __DIR__ . '/uploads/';
$outputDir = __DIR__ . '/outputs/';
$maxFileSize = 10 * 1024 * 1024; // 10MB

// Ensure directories exist
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
if (!is_dir($outputDir)) mkdir($outputDir, 0755, true);

// Check if file was uploaded
if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'error' => 'No file uploaded or upload error']);
    exit;
}

$file = $_FILES['file'];
$originalName = basename($file['name']);
$fileSize = $file['size'];
$tmpPath = $file['tmp_name'];

// Validate
if ($fileSize > $maxFileSize) {
    echo json_encode(['success' => false, 'error' => 'File too large (max 10MB)']);
    exit;
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $tmpPath);
finfo_close($finfo);

if ($mimeType !== 'application/pdf' && !str_ends_with(strtolower($originalName), '.pdf')) {
    echo json_encode(['success' => false, 'error' => 'Only PDF files are allowed']);
    exit;
}

// Generate unique names
$uniqueId = uniqid('pdf_', true);
$pdfPath = $uploadDir . $uniqueId . '.pdf';
$txtFilename = pathinfo($originalName, PATHINFO_FILENAME) . '_' . substr($uniqueId, -6) . '.txt';
$txtPath = $outputDir . $txtFilename;

// Move uploaded file
if (!move_uploaded_file($tmpPath, $pdfPath)) {
    echo json_encode(['success' => false, 'error' => 'Failed to save uploaded file']);
    exit;
}

// Extract text using smalot/pdfparser
// Make sure you have run: composer require smalot/pdfparser
require_once __DIR__ . '/vendor/autoload.php';

use Smalot\PdfParser\Parser;

try {
    $parser = new Parser();
    $pdf = $parser->parseFile($pdfPath);
    $text = $pdf->getText();

    if (empty(trim($text))) {
        // Clean up and report
        unlink($pdfPath);
        echo json_encode(['success' => false, 'error' => 'No text could be extracted (may be a scanned/image PDF)']);
        exit;
    }

    // Save text file
    file_put_contents($txtPath, $text);

    // Clean up PDF (optional - keep if you want history)
    unlink($pdfPath);

    echo json_encode([
        'success' => true,
        'original_name' => $originalName,
        'download_url' => 'outputs/' . $txtFilename,
        'text_length' => strlen($text)
    ]);

} catch (Exception $e) {
    // Clean up on error
    if (file_exists($pdfPath)) unlink($pdfPath);
    echo json_encode(['success' => false, 'error' => 'Failed to parse PDF: ' . $e->getMessage()]);
}
