<?php
// Always return JSON, even on fatal errors
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't leak errors as HTML

function jsonError($message) {
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

// Basic security and config
$uploadDir = __DIR__ . '/uploads/';
$outputDir = __DIR__ . '/outputs/';
$maxFileSize = 10 * 1024 * 1024; // 10MB

// Ensure directories exist and are writable
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
    jsonError('Could not create uploads directory');
}
if (!is_dir($outputDir) && !mkdir($outputDir, 0755, true)) {
    jsonError('Could not create outputs directory');
}
if (!is_writable($uploadDir)) {
    jsonError('Uploads directory is not writable');
}
if (!is_writable($outputDir)) {
    jsonError('Outputs directory is not writable');
}

// Check if file was uploaded
if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    $err = isset($_FILES['file']['error']) ? $_FILES['file']['error'] : 'no file';
    jsonError('No file uploaded or upload error (code: ' . $err . ')');
}

$file = $_FILES['file'];
$originalName = basename($file['name']);
$fileSize = $file['size'];
$tmpPath = $file['tmp_name'];

// Validate size
if ($fileSize > $maxFileSize) {
    jsonError('File too large (max 10MB)');
}

// Validate type
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $tmpPath);
finfo_close($finfo);

if ($mimeType !== 'application/pdf' && !str_ends_with(strtolower($originalName), '.pdf')) {
    jsonError('Only PDF files are allowed (detected: ' . $mimeType . ')');
}

// Generate unique names
$uniqueId = uniqid('pdf_', true);
$pdfPath = $uploadDir . $uniqueId . '.pdf';
$safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($originalName, PATHINFO_FILENAME));
$txtFilename = $safeBase . '_' . substr($uniqueId, -8) . '.txt';
$txtPath = $outputDir . $txtFilename;

// Move uploaded file
if (!move_uploaded_file($tmpPath, $pdfPath)) {
    jsonError('Failed to save uploaded file');
}

// Check for Composer autoload
$autoload = __DIR__ . '/vendor/autoload.php';
if (!file_exists($autoload)) {
    unlink($pdfPath);
    jsonError('Missing vendor/autoload.php. Please run: composer install');
}

require_once $autoload;

use PrinsFrank\PdfParser\PdfParser;

function extractWithPdftotext($pdfPath) {
    $cmd = 'pdftotext -enc UTF-8 -nopgbrk ' . escapeshellarg($pdfPath) . ' -';
    $output = [];
    $returnVar = 0;
    exec($cmd, $output, $returnVar);
    if ($returnVar !== 0) {
        return null;
    }
    return implode("\n", $output);
}

try {
    $text = null;
    $method = null;

    // Try pure PHP parser first
    try {
        $parser = new PdfParser();
        $document = $parser->parseFile($pdfPath);
        $text = $document->getText();
        if (!empty(trim($text))) {
            $method = 'php';
        }
    } catch (Throwable $e) {
        // Fall through to pdftotext
        $text = null;
    }

    // Fallback to pdftotext if PHP parser failed or returned empty
    if ($text === null || empty(trim($text))) {
        $pdftotextResult = extractWithPdftotext($pdfPath);
        if ($pdftotextResult !== null && !empty(trim($pdftotextResult))) {
            $text = $pdftotextResult;
            $method = 'pdftotext';
        }
    }

    if ($text === null || empty(trim($text))) {
        unlink($pdfPath);
        jsonError('No text could be extracted (may be a scanned/image-only PDF, or pdftotext is not installed)');
    }

    // Save text file
    if (file_put_contents($txtPath, $text) === false) {
        unlink($pdfPath);
        jsonError('Failed to write output text file');
    }

    // Clean up original PDF
    unlink($pdfPath);

    echo json_encode([
        'success' => true,
        'original_name' => $originalName,
        'download_url' => 'outputs/' . $txtFilename,
        'text_length' => strlen($text),
        'method' => $method
    ]);

} catch (Throwable $e) {
    if (file_exists($pdfPath)) {
        unlink($pdfPath);
    }
    jsonError('Failed to parse PDF: ' . $e->getMessage());
}
