<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$files = $input['files'] ?? [];

if (empty($files)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No files specified']);
    exit;
}

$resourcesDir = __DIR__ . '/../public/resources';
$tempZipPath = sys_get_temp_dir() . '/resources_' . uniqid() . '.zip';

try {
    $zip = new ZipArchive();
    if ($zip->open($tempZipPath, ZipArchive::CREATE) !== TRUE) {
        throw new Exception('Could not create zip file');
    }

    foreach ($files as $filePath) {
        // Security: prevent directory traversal
        $filePath = str_replace(['../', '..\\'], '', $filePath);
        $fullPath = $resourcesDir . $filePath;
        
        if (!file_exists($fullPath) || !is_file($fullPath)) {
            continue;
        }
        
        // Add file to zip with relative path (remove leading slash)
        $zipPath = ltrim($filePath, '/');
        $zip->addFile($fullPath, $zipPath);
    }

    $zip->close();

    if (!file_exists($tempZipPath)) {
        throw new Exception('Zip file was not created');
    }

    // Send the zip file
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="resources.zip"');
    header('Content-Length: ' . filesize($tempZipPath));
    readfile($tempZipPath);

    // Clean up
    unlink($tempZipPath);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    if (file_exists($tempZipPath)) {
        unlink($tempZipPath);
    }
}
